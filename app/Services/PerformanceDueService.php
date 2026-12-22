<?php

namespace App\Services;

use App\Models\CounterReading;
use App\Models\PerformanceTask;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Teljesítményciklikus teendők esedékességének számítása.
 *
 * Egy teendő esedékes, ha:
 * - a leolvasott számláló és az utolsó elvégzéskori állás különbsége eléri a
 *   ciklus performance_alert_percent%-át, vagy
 * - az utolsó elvégzés óta eltelt idő eléri az alternatív időciklust, vagy
 * - a gép számlálója több mint 30 napja nem lett leolvasva (jelzés).
 */
class PerformanceDueService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function dueList(): Collection
    {
        $tasks = PerformanceTask::with([
            'machine.latestCounterReading',
            'performanceCycle',
            'alternativeFrequency',
        ])->whereHas('machine', fn ($q) => $q->where('active', true)->where('maintenance_planned', true))
            ->get();

        return $tasks->map(function (PerformanceTask $task) {
            $machine = $task->machine;
            $reading = $machine->latestCounterReading;
            $cycle = $task->performanceCycle;

            $currentCounter = $reading ? ($cycle->unit === 'ora' ? $reading->hours : $reading->pieces) : null;
            $progress = null;
            $dueByCounter = false;
            $dueByTime = false;

            if ($currentCounter !== null && $task->last_done_counter !== null && $currentCounter > $task->last_done_counter) {
                $progress = ($currentCounter - $task->last_done_counter) / $cycle->value * 100;
                $dueByCounter = $progress >= $machine->performance_alert_percent;
            }

            if ($task->alternativeFrequency && $task->last_done_at) {
                $deadline = $task->last_done_at->copy()->addDays($task->alternativeFrequency->days);
                $dueByTime = $deadline->lte(Carbon::today());
            } elseif ($task->alternativeFrequency && ! $task->last_done_at) {
                // Még sosem végezték el, de van alternatív időciklus: esedékesnek tekintjük
                $dueByTime = true;
            }

            $lastReadingDate = $reading?->reading_date;
            $readingStale = ! $lastReadingDate || $lastReadingDate->lt(Carbon::today()->subDays(30));

            return [
                'task' => $task,
                'machine' => $machine,
                'current_counter' => $currentCounter,
                'progress_percent' => $progress !== null ? round($progress, 1) : null,
                'due_by_counter' => $dueByCounter,
                'due_by_time' => $dueByTime,
                'reading_stale' => $readingStale,
                'last_reading_date' => $lastReadingDate,
                'is_due' => $dueByCounter || $dueByTime,
                'never_done' => $task->last_done_at === null,
            ];
        })->filter(fn ($row) => $row['is_due'] || $row['reading_stale'] || $row['never_done'])
            ->sortByDesc('progress_percent')
            ->values();
    }
}
