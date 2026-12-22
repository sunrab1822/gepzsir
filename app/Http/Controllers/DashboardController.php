<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\Part;
use App\Models\ScheduleEntry;
use App\Models\WorkOrder;
use App\Services\PerformanceDueService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Vezérlőpult: KPI-k, esedékes és lejárt munkák, statisztikák.
     */
    public function index(PerformanceDueService $dueService): Response
    {
        $today = Carbon::today();

        $overdueEntries = ScheduleEntry::with(['machine', 'frequency', 'performanceTask'])
            ->where('status', 'planned')
            ->whereDate('date', '<', $today)
            ->orderBy('date')
            ->limit(10)
            ->get();

        $upcomingEntries = ScheduleEntry::with(['machine', 'frequency', 'performanceTask', 'employee'])
            ->where('status', 'planned')
            ->whereBetween('date', [$today, $today->copy()->addDays(7)])
            ->orderBy('date')
            ->limit(10)
            ->get();

        // elmúlt 12 hónap hibaszám- és állásidő-statisztikája havi bontásban
        // (adatbázis-független csoportosítás: a havi bontás PHP-ban készül)
        $monthlyStats = WorkOrder::where('work_date', '>=', $today->copy()->subMonths(11)->startOfMonth())
            ->get(['work_date', 'type', 'downtime_minutes'])
            ->groupBy(fn ($order) => $order->work_date->format('Y-m'))
            ->map(fn ($rows, $month) => [
                'month' => $month,
                'failures' => $rows->where('type', 'unplanned')->count(),
                'downtime' => (int) $rows->sum('downtime_minutes'),
                'pm_count' => $rows->where('type', 'pm')->count(),
            ])
            ->sortKeys()
            ->values();

        $dueList = $dueService->dueList();

        $reorderCount = Part::where('stock_controlled', true)
            ->whereColumn('stock', '<', 'reorder_level')
            ->where('on_order_qty', '<=', 0)
            ->count();

        return Inertia::render('Dashboard', [
            'kpis' => [
                'machine_count' => Machine::where('active', true)->count(),
                'overdue_count' => ScheduleEntry::where('status', 'planned')->whereDate('date', '<', $today)->count(),
                'today_count' => ScheduleEntry::where('status', 'planned')->whereDate('date', $today)->count(),
                'week_count' => ScheduleEntry::where('status', 'planned')->whereBetween('date', [$today, $today->copy()->addDays(7)])->count(),
                'performance_due_count' => $dueList->where('is_due', true)->count(),
                'reorder_count' => $reorderCount,
                'month_failures' => WorkOrder::where('type', 'unplanned')->where('work_date', '>=', $today->copy()->startOfMonth())->count(),
                'month_downtime' => (int) WorkOrder::where('work_date', '>=', $today->copy()->startOfMonth())->sum('downtime_minutes'),
            ],
            'overdueEntries' => $overdueEntries,
            'upcomingEntries' => $upcomingEntries,
            'monthlyStats' => $monthlyStats,
            'performanceDue' => $dueList->take(5),
        ]);
    }
}
