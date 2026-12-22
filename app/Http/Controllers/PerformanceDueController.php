<?php

namespace App\Http\Controllers;

use App\Models\PerformanceTask;
use App\Models\ScheduleEntry;
use App\Services\PerformanceDueService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerformanceDueController extends Controller
{
    /**
     * Esedékes teljesítményciklusú teendők listája.
     */
    public function index(PerformanceDueService $service): Response
    {
        return Inertia::render('performance/Index', [
            'dueList' => $service->dueList(),
            'today' => Carbon::today()->toDateString(),
        ]);
    }

    /**
     * Esedékes teendő közvetlen beütemezése egy konkrét napra.
     */
    public function schedule(Request $request, PerformanceTask $performanceTask)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        ScheduleEntry::create([
            'machine_id' => $performanceTask->machine_id,
            'performance_task_id' => $performanceTask->id,
            'date' => $data['date'],
            'planned_minutes' => $performanceTask->norm_minutes,
            'source' => 'manual',
        ]);

        return back()->with('success', 'A teendő beütemezve a megadott napra.');
    }
}
