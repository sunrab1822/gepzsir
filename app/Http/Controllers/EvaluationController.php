<?php

namespace App\Http\Controllers;

use App\Models\ErrorType;
use App\Models\Machine;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class EvaluationController extends Controller
{
    /**
     * Kiértékelések: állásidők, meghibásodások, költségek, hibatípus-pareto,
     * anyagfelhasználás, rendelési igények — időszakra szűrve, EUR→HUF átszámítással.
     */
    public function index(Request $request): Response
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now();
        $eurRate = (float) $request->input('eur_rate', 400);

        $baseQuery = WorkOrder::whereBetween('work_date', [$startDate, $endDate]);

        // Állásidő gépenként (csak eseti javítások)
        $downtimeByMachine = (clone $baseQuery)
            ->select('machine_id', DB::raw('SUM(downtime_minutes) as downtime'), DB::raw('COUNT(*) as failures'))
            ->where('type', 'unplanned')
            ->groupBy('machine_id')
            ->with('machine:id,asset_number,name')
            ->get()
            ->map(fn ($row) => [
                'machine' => $row->machine?->asset_number . ' – ' . $row->machine?->name,
                'downtime' => (int) $row->downtime,
                'failures' => (int) $row->failures,
            ])
            ->sortByDesc('downtime')
            ->values();

        // Anyagköltség gépenként (HUF-ra átszámítva)
        $partCosts = WorkOrderPart::query()
            ->where('usage_type', 'used')
            ->whereHas('workOrder', fn ($q) => $q->whereBetween('work_date', [$startDate, $endDate]))
            ->with(['part:id,item_number,name,unit_price,currency', 'workOrder:id,machine_id,type,maintenance_kind'])
            ->get();

        $convert = fn ($price, $currency) => $currency === 'EUR' ? $price * $eurRate : $price;

        $costByMachine = $partCosts->groupBy('workOrder.machine_id')->map(function ($rows, $machineId) use ($convert) {
            $machine = Machine::find($machineId);
            $pmCost = $rows->where('workOrder.maintenance_kind', 'PM')
                ->sum(fn ($r) => $convert((float) $r->part->unit_price * (float) $r->quantity, $r->part->currency));
            $repairCost = $rows->where('workOrder.maintenance_kind', '!=', 'PM')
                ->sum(fn ($r) => $convert((float) $r->part->unit_price * (float) $r->quantity, $r->part->currency));

            return [
                'machine' => $machine?->asset_number . ' – ' . $machine?->name,
                'pm_cost' => round($pmCost),
                'repair_cost' => round($repairCost),
                'total_cost' => round($pmCost + $repairCost),
            ];
        })->sortByDesc('total_cost')->values();

        // Hibatípus-pareto
        $errorPareto = (clone $baseQuery)
            ->select('error_type_id', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(downtime_minutes) as downtime'))
            ->whereNotNull('error_type_id')
            ->groupBy('error_type_id')
            ->with('errorType:id,code,name')
            ->get()
            ->map(fn ($row) => [
                'error' => $row->errorType?->code . ' – ' . $row->errorType?->name,
                'count' => (int) $row->cnt,
                'downtime' => (int) $row->downtime,
            ])
            ->sortByDesc('count')
            ->values();

        // Anyagfelhasználás munkalaponként
        $usageByWorkOrder = $partCosts->groupBy('work_order_id')->map(function ($rows, $workOrderId) use ($convert) {
            $workOrder = WorkOrder::with('machine')->find($workOrderId);
            $total = $rows->sum(fn ($r) => $convert((float) $r->part->unit_price * (float) $r->quantity, $r->part->currency));

            return [
                'id' => (int) $workOrderId,
                'machine' => $workOrder?->machine?->asset_number . ' – ' . $workOrder?->machine?->name,
                'work_date' => $workOrder?->work_date?->toDateString(),
                'kind' => $workOrder?->maintenance_kind,
                'total' => round($total),
                'items' => $rows->map(fn ($r) => [
                    'part' => $r->part->item_number . ' – ' . $r->part->name,
                    'quantity' => (float) $r->quantity,
                    'unit' => $r->part->unit ?? 'db',
                ])->values(),
            ];
        })->sortByDesc('work_date')->values();

        // Rendelési igények (munkalapokról)
        $orderRequests = WorkOrderPart::with(['part.partner', 'workOrder.machine'])
            ->where('usage_type', 'to_order')
            ->where('received', false)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'part' => $row->part?->item_number . ' – ' . $row->part?->name,
                'supplier' => $row->part?->partner?->name,
                'quantity' => (float) $row->quantity,
                'machine' => $row->workOrder?->machine?->asset_number,
                'ordered' => $row->ordered,
                'created_at' => $row->created_at?->toDateString(),
            ]);

        // Teljesítményciklus-időátlagok: milyen időközönként kellett elvégezni
        $performanceIntervals = WorkOrder::whereNotNull('performance_task_id')
            ->whereBetween('work_date', [$startDate, $endDate])
            ->with('performanceTask.performanceCycle')
            ->get()
            ->groupBy('performance_task_id')
            ->map(function ($rows) {
                $task = $rows->first()->performanceTask;
                $dates = $rows->pluck('work_date')->sort();
                $intervals = [];
                $previous = null;
                foreach ($dates as $date) {
                    if ($previous) {
                        $intervals[] = $previous->diffInDays($date);
                    }
                    $previous = $date;
                }

                return [
                    'task' => $task?->description,
                    'cycle' => $task?->performanceCycle ? number_format($task->performanceCycle->value, 0, ',', ' ') . ' ' . $task->performanceCycle->unit : '',
                    'completions' => $rows->count(),
                    'avg_interval_days' => count($intervals) ? round(array_sum($intervals) / count($intervals), 1) : null,
                ];
            })->values();

        // Összesítő számok
        $summary = [
            'total_downtime' => (int) (clone $baseQuery)->sum('downtime_minutes'),
            'failure_count' => (clone $baseQuery)->where('type', 'unplanned')->count(),
            'pm_count' => (clone $baseQuery)->where('type', 'pm')->count(),
            'total_material_cost' => round($partCosts->sum(fn ($r) => $convert((float) $r->part->unit_price * (float) $r->quantity, $r->part->currency))),
            'repair_minutes' => (int) (clone $baseQuery)->sum('repair_minutes'),
        ];

        return Inertia::render('evaluations/Index', [
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'eurRate' => $eurRate,
            'summary' => $summary,
            'downtimeByMachine' => $downtimeByMachine,
            'costByMachine' => $costByMachine,
            'errorPareto' => $errorPareto,
            'usageByWorkOrder' => $usageByWorkOrder,
            'orderRequests' => $orderRequests,
            'performanceIntervals' => $performanceIntervals,
        ]);
    }
}
