<?php

namespace App\Http\Controllers;

use App\Models\ActionType;
use App\Models\CounterReading;
use App\Models\Employee;
use App\Models\ErrorType;
use App\Models\Machine;
use App\Models\Part;
use App\Models\Partner;
use App\Models\WorkOrder;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UnplannedWorkOrderController extends Controller
{
    /**
     * Eseti javítások listája (az összes munkalap léptethető áttekintése).
     */
    public function index(Request $request): Response
    {
        $workOrders = WorkOrder::with(['machine', 'employee', 'errorType', 'actionType'])
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->machine, function ($q) use ($request) {
                $q->whereHas('machine', fn ($q) => $q->where('asset_number', 'like', "%{$request->machine}%")
                    ->orWhere('name', 'like', "%{$request->machine}%"));
            })
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('unplanned/Index', [
            'workOrders' => $workOrders,
            'filters' => $request->only(['type', 'machine']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('unplanned/Form', [
            'machines' => Machine::where('active', true)->orderBy('asset_number')->get(['id', 'asset_number', 'name', 'error_group_id']),
            'employees' => Employee::where('active', true)->orderBy('name')->get(['id', 'name']),
            'externalMaintainers' => Partner::where('is_external_maintainer', true)->orderBy('name')->get(['id', 'name']),
            'actionTypes' => ActionType::where('active', true)->orderBy('sort_order')->get(['id', 'name']),
            'errorTypes' => ErrorType::where('active', true)->orderBy('code')->get(['id', 'error_group_id', 'code', 'name']),
            'parts' => Part::orderBy('item_number')->get(['id', 'item_number', 'name', 'unit', 'stock']),
        ]);
    }

    /**
     * Eseti (soron kívüli) javítás rögzítése.
     */
    public function store(Request $request, StockService $stockService)
    {
        $data = $request->validate([
            'machine_id' => ['required', 'exists:machines,id'],
            'work_date' => ['required', 'date'],
            'employee_id' => ['nullable', 'exists:employees,id', 'required_without:partner_id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'repair_minutes' => ['required', 'integer', 'min:0', 'max:100000'],
            'downtime_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'error_type_id' => ['nullable', 'exists:error_types,id'],
            'action_type_id' => ['nullable', 'exists:action_types,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'hours_counter' => ['nullable', 'numeric', 'min:0'],
            'pieces_counter' => ['nullable', 'numeric', 'min:0'],
            'parts' => ['nullable', 'array'],
            'parts.*.part_id' => ['required', 'exists:parts,id'],
            'parts.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'parts.*.usage_type' => ['required', 'in:used,to_order'],
        ]);

        DB::transaction(function () use ($data, $stockService, $request) {
            $workOrder = WorkOrder::create([
                'type' => 'unplanned',
                'machine_id' => $data['machine_id'],
                'work_date' => $data['work_date'],
                'employee_id' => $data['employee_id'],
                'partner_id' => $data['partner_id'] ?? null,
                'repair_minutes' => $data['repair_minutes'],
                'downtime_minutes' => $data['downtime_minutes'] ?? 0,
                'maintenance_kind' => 'Javítás',
                'error_type_id' => $data['error_type_id'] ?? null,
                'action_type_id' => $data['action_type_id'] ?? null,
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'hours_counter' => $data['hours_counter'] ?? null,
                'pieces_counter' => $data['pieces_counter'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            if (! empty($data['parts'])) {
                $stockService->attachParts($workOrder, $data['parts']);
            }

            if (! empty($data['hours_counter']) || ! empty($data['pieces_counter'])) {
                CounterReading::create([
                    'machine_id' => $data['machine_id'],
                    'reading_date' => $data['work_date'],
                    'hours' => $data['hours_counter'] ?? null,
                    'pieces' => $data['pieces_counter'] ?? null,
                    'user_id' => $request->user()->id,
                    'source' => 'work_order',
                ]);
            }
        });

        return redirect()->route('unplanned-work-orders.index')->with('success', 'Eseti javítás rögzítve.');
    }

    public function show(WorkOrder $unplannedWorkOrder): Response
    {
        $unplannedWorkOrder->load(['machine', 'employee', 'partner', 'errorType', 'actionType', 'frequency', 'performanceTask.performanceCycle', 'parts.part', 'user']);

        return Inertia::render('unplanned/Show', [
            'workOrder' => $unplannedWorkOrder,
        ]);
    }

    public function destroy(WorkOrder $unplannedWorkOrder)
    {
        DB::transaction(function () use ($unplannedWorkOrder) {
            foreach ($unplannedWorkOrder->parts()->where('usage_type', 'used')->get() as $usedPart) {
                $usedPart->part->increment('stock', (float) $usedPart->quantity);
            }
            $unplannedWorkOrder->parts()->delete();
            $unplannedWorkOrder->delete();
        });

        return redirect()->route('unplanned-work-orders.index')->with('success', 'Munkalap törölve, a felhasznált anyagok visszakerültek a készletre.');
    }
}
