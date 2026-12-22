<?php

namespace App\Http\Controllers;

use App\Models\CounterReading;
use App\Models\Employee;
use App\Models\MachinePartRequirement;
use App\Models\Part;
use App\Models\Partner;
use App\Models\ScheduleEntry;
use App\Models\WorkOrder;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PlannedMaintenanceController extends Controller
{
    /**
     * Tervezett karbantartások áttekintése: elvégzetlen és elvégzett tételek.
     */
    public function index(Request $request): Response
    {
        $status = $request->input('status', 'open');

        $entries = ScheduleEntry::with(['machine', 'frequency', 'performanceTask.performanceCycle', 'employee', 'workOrder'])
            ->when($status === 'open', fn ($q) => $q->where('status', 'planned'))
            ->when($status === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when($request->machine, function ($q) use ($request) {
                $q->whereHas('machine', fn ($q) => $q->where('asset_number', 'like', "%{$request->machine}%")
                    ->orWhere('name', 'like', "%{$request->machine}%"));
            })
            ->orderBy('date', $status === 'completed' ? 'desc' : 'asc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('planned/Index', [
            'entries' => $entries,
            'status' => $status,
            'filters' => $request->only(['machine']),
        ]);
    }

    /**
     * Elvégzés-rögzítő űrlap.
     */
    public function edit(ScheduleEntry $scheduleEntry): Response
    {
        abort_if($scheduleEntry->status === 'completed', 422, 'Ez a tétel már elvégzésre került.');

        $scheduleEntry->load(['machine.latestCounterReading', 'frequency', 'performanceTask.performanceCycle', 'employee']);

        // a géphez és gyakorisághoz/ciklushoz tartozó alkatrész-szükségletek előtöltése
        $requirements = MachinePartRequirement::with('part')
            ->where('machine_id', $scheduleEntry->machine_id)
            ->when($scheduleEntry->frequency_id, fn ($q) => $q
                ->where('requirement_type', 'time')
                ->where('frequency_id', $scheduleEntry->frequency_id))
            ->when($scheduleEntry->performance_task_id, fn ($q) => $q
                ->where('requirement_type', 'performance')
                ->where('performance_cycle_id', $scheduleEntry->performanceTask?->performance_cycle_id))
            ->get();

        $machine = $scheduleEntry->machine;
        $usesHours = $machine->performanceTasks()->whereHas('performanceCycle', fn ($q) => $q->where('unit', 'ora'))->exists();
        $usesPieces = $machine->performanceTasks()->whereHas('performanceCycle', fn ($q) => $q->where('unit', 'db'))->exists();

        return Inertia::render('planned/Complete', [
            'entry' => $scheduleEntry,
            'requirements' => $requirements,
            'parts' => Part::orderBy('item_number')->get(['id', 'item_number', 'name', 'unit', 'stock']),
            'employees' => Employee::where('active', true)->orderBy('name')->get(['id', 'name']),
            'externalMaintainers' => Partner::where('is_external_maintainer', true)->orderBy('name')->get(['id', 'name']),
            'usesHours' => $usesHours,
            'usesPieces' => $usesPieces,
        ]);
    }

    /**
     * Elvégzett tervezett karbantartás rögzítése.
     */
    public function complete(Request $request, ScheduleEntry $scheduleEntry, StockService $stockService)
    {
        abort_if($scheduleEntry->status === 'completed', 422, 'Ez a tétel már elvégzésre került.');

        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'employee_id' => ['nullable', 'exists:employees,id', 'required_without:partner_id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'repair_minutes' => ['required', 'integer', 'min:0', 'max:100000'],
            'hours_counter' => ['nullable', 'numeric', 'min:0'],
            'pieces_counter' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'parts' => ['nullable', 'array'],
            'parts.*.part_id' => ['required', 'exists:parts,id'],
            'parts.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'parts.*.usage_type' => ['required', 'in:used,to_order'],
        ]);

        // teljesítményciklusú munkánál a megfelelő számláló megadása kötelező
        if ($scheduleEntry->performance_task_id) {
            $unit = $scheduleEntry->performanceTask?->performanceCycle?->unit;
            if ($unit === 'ora' && empty($data['hours_counter'])) {
                return back()->withErrors(['hours_counter' => 'Teljesítményciklusú munkánál az üzemóra-állás megadása kötelező.']);
            }
            if ($unit === 'db' && empty($data['pieces_counter'])) {
                return back()->withErrors(['pieces_counter' => 'Teljesítményciklusú munkánál a darabszámláló-állás megadása kötelező.']);
            }
        }

        DB::transaction(function () use ($data, $scheduleEntry, $stockService, $request) {
            $workOrder = WorkOrder::create([
                'type' => 'pm',
                'machine_id' => $scheduleEntry->machine_id,
                'schedule_entry_id' => $scheduleEntry->id,
                'frequency_id' => $scheduleEntry->frequency_id,
                'performance_task_id' => $scheduleEntry->performance_task_id,
                'work_date' => $data['work_date'],
                'employee_id' => $data['employee_id'],
                'partner_id' => $data['partner_id'] ?? null,
                'repair_minutes' => $data['repair_minutes'],
                'maintenance_kind' => 'PM',
                'hours_counter' => $data['hours_counter'] ?? null,
                'pieces_counter' => $data['pieces_counter'] ?? null,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            if (! empty($data['parts'])) {
                $stockService->attachParts($workOrder, $data['parts']);
            }

            // számláló-állás rögzítése leolvasásként is
            if (! empty($data['hours_counter']) || ! empty($data['pieces_counter'])) {
                CounterReading::create([
                    'machine_id' => $scheduleEntry->machine_id,
                    'reading_date' => $data['work_date'],
                    'hours' => $data['hours_counter'] ?? null,
                    'pieces' => $data['pieces_counter'] ?? null,
                    'user_id' => $request->user()->id,
                    'source' => 'work_order',
                ]);
            }

            // teljesítményciklusú teendő frissítése az elvégzés adataival
            if ($scheduleEntry->performance_task_id) {
                $task = $scheduleEntry->performanceTask;
                $unit = $task->performanceCycle->unit;
                $task->update([
                    'last_done_at' => $data['work_date'],
                    'last_done_counter' => $unit === 'ora' ? $data['hours_counter'] : $data['pieces_counter'],
                ]);
            }

            $scheduleEntry->update([
                'status' => 'completed',
                'work_order_id' => $workOrder->id,
            ]);
        });

        return redirect()->route('planned-maintenance.index')->with('success', 'Karbantartás elvégzése rögzítve.');
    }

    /**
     * Véletlenül lezárt tétel visszanyitása: a munkalap törlődik,
     * a felhasznált anyagok visszakerülnek a készletre.
     */
    public function reopen(ScheduleEntry $scheduleEntry)
    {
        abort_if($scheduleEntry->status !== 'completed', 422, 'Ez a tétel nincs lezárva.');

        DB::transaction(function () use ($scheduleEntry) {
            $workOrder = $scheduleEntry->workOrder;
            if ($workOrder) {
                foreach ($workOrder->parts()->where('usage_type', 'used')->get() as $usedPart) {
                    $usedPart->part->increment('stock', (float) $usedPart->quantity);
                }
                $workOrder->parts()->delete();
                $workOrder->delete();
            }

            $scheduleEntry->update(['status' => 'planned', 'work_order_id' => null]);
        });

        return back()->with('success', 'Tétel visszanyitva, a munkalap és anyagfelhasználásai visszavonva.');
    }
}
