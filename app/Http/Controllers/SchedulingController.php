<?php

namespace App\Http\Controllers;

use App\Models\DailyCapacity;
use App\Models\Employee;
use App\Models\Frequency;
use App\Models\Machine;
use App\Models\PerformanceTask;
use App\Models\ScheduleDraft;
use App\Models\ScheduleEntry;
use App\Services\AutoScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchedulingController extends Controller
{
    /**
     * Napi ütemezési nézet: a kiválasztott nap tételei, kapacitás-terhelés.
     */
    public function index(Request $request): Response
    {
        $date = $request->date ? Carbon::parse($request->date) : Carbon::today();

        $entries = ScheduleEntry::with(['machine', 'frequency', 'performanceTask.performanceCycle', 'employee'])
            ->whereDate('date', $date)
            ->where('status', 'planned')
            ->orderBy('machine_id')
            ->get();

        $capacity = DailyCapacity::whereDate('date', $date)->first();
        $plannedMinutes = $entries->sum('planned_minutes');

        $machines = Machine::where('active', true)
            ->where('maintenance_planned', true)
            ->with('maintenanceTasks')
            ->orderBy('asset_number')
            ->get()
            ->map(function ($machine) {
                // gépenként a gyakoriságonkénti összesített normaidő
                $byFrequency = $machine->maintenanceTasks
                    ->groupBy('frequency_id')
                    ->map(fn ($tasks) => $tasks->sum('norm_minutes'));

                return [
                    'id' => $machine->id,
                    'asset_number' => $machine->asset_number,
                    'name' => $machine->name,
                    'frequency_minutes' => $byFrequency,
                ];
            });

        return Inertia::render('scheduling/Index', [
            'date' => $date->toDateString(),
            'entries' => $entries,
            'capacity' => $capacity?->minutes ?? 0,
            'plannedMinutes' => $plannedMinutes,
            'machines' => $machines,
            'frequencies' => Frequency::where('active', true)->whereNotNull('days')->orderBy('sort_order')->get(),
            'employees' => Employee::where('active', true)->orderBy('name')->get(['id', 'name', 'position']),
        ]);
    }

    public function storeEntry(Request $request)
    {
        $data = $request->validate([
            'machine_id' => ['required', 'exists:machines,id'],
            'frequency_id' => ['required', 'exists:frequencies,id'],
            'date' => ['required', 'date'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $machine = Machine::with('maintenanceTasks')->findOrFail($data['machine_id']);
        $minutes = (int) $machine->maintenanceTasks
            ->where('frequency_id', $data['frequency_id'])
            ->sum('norm_minutes');

        if ($minutes === 0) {
            return back()->with('error', 'A géphez nincs ilyen gyakoriságú teendő rögzítve.');
        }

        ScheduleEntry::create([
            ...$data,
            'planned_minutes' => $minutes,
            'source' => 'manual',
        ]);

        return back()->with('success', 'Tétel beütemezve.');
    }

    public function updateEntry(Request $request, ScheduleEntry $scheduleEntry)
    {
        $data = $request->validate([
            'date' => ['sometimes', 'date'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);
        $scheduleEntry->update($data);

        return back()->with('success', 'Tétel módosítva.');
    }

    public function destroyEntry(ScheduleEntry $scheduleEntry)
    {
        abort_if($scheduleEntry->status === 'completed', 422, 'Elvégzett tétel nem törölhető.');
        $scheduleEntry->delete();

        return back()->with('success', 'Tétel törölve.');
    }

    public function storeCapacity(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'minutes' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        DailyCapacity::updateOrCreate(['date' => $data['date']], ['minutes' => $data['minutes']]);

        return back()->with('success', 'Napi kapacitás mentve.');
    }

    /**
     * Automatikus ütemezés indítása a megadott időszakra.
     */
    public function autoGenerate(Request $request, AutoScheduleService $service)
    {
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $result = $service->generate(Carbon::parse($data['start_date']), Carbon::parse($data['end_date']));

        return back()->with('success', "Automatikus ütemezés kész: {$result['created']} tétel {$result['machines']} gépre. A tételek a heti szétosztásban bonthatók napokra.");
    }

    /**
     * Heti szétosztás nézet: a draft-tételek napokra bontása.
     */
    public function weekly(Request $request): Response
    {
        $year = (int) ($request->year ?: Carbon::now()->isoWeekYear);
        $week = (int) ($request->week ?: Carbon::now()->isoWeek);

        $monday = Carbon::now()->setISODate($year, $week)->startOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $monday->copy()->addDays($i)->toDateString());

        $drafts = ScheduleDraft::with(['machine', 'frequency'])
            ->where('year', $year)
            ->where('week', $week)
            ->whereIn('status', ['draft', 'dated'])
            ->orderBy('machine_id')
            ->get();

        // adott hét napjainak terhelése a végleges ütemezésből
        $loads = ScheduleEntry::whereBetween('date', [$days[0], $days[6]])
            ->where('status', 'planned')
            ->selectRaw('date, SUM(planned_minutes) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        // milyen évek/hetek állnak rendelkezésre a draftokban
        $availableWeeks = ScheduleDraft::whereIn('status', ['draft', 'dated'])
            ->selectRaw('year, week, COUNT(*) as cnt')
            ->groupBy('year', 'week')
            ->orderBy('year')
            ->orderBy('week')
            ->get();

        return Inertia::render('scheduling/Weekly', [
            'year' => $year,
            'week' => $week,
            'days' => $days,
            'drafts' => $drafts,
            'loads' => $loads,
            'availableWeeks' => $availableWeeks,
        ]);
    }

    public function updateDraft(Request $request, ScheduleDraft $scheduleDraft)
    {
        $data = $request->validate([
            'assigned_date' => ['nullable', 'date'],
        ]);

        $scheduleDraft->update([
            'assigned_date' => $data['assigned_date'],
            'status' => $data['assigned_date'] ? 'dated' : 'draft',
        ]);

        return back()->with('success', 'Tétel bedátumozva.');
    }

    public function destroyDraft(ScheduleDraft $scheduleDraft)
    {
        $scheduleDraft->delete();

        return back()->with('success', 'Tervezet-tétel törölve.');
    }

    /**
     * A bedátumozott draft-tételek áttöltése a végleges ütemezésbe.
     */
    public function transferDrafts(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer'],
            'week' => ['required', 'integer'],
        ]);

        $drafts = ScheduleDraft::where('year', $data['year'])
            ->where('week', $data['week'])
            ->where('status', 'dated')
            ->whereNotNull('assigned_date')
            ->get();

        $count = 0;
        foreach ($drafts as $draft) {
            ScheduleEntry::create([
                'machine_id' => $draft->machine_id,
                'frequency_id' => $draft->frequency_id,
                'date' => $draft->assigned_date,
                'planned_minutes' => $draft->planned_minutes,
                'source' => 'auto',
                'schedule_draft_id' => $draft->id,
            ]);
            $draft->update(['status' => 'transferred']);
            $count++;
        }

        return back()->with('success', "{$count} tétel áttöltve az ütemezésbe.");
    }
}
