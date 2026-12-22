<?php

use App\Models\CounterReading;
use App\Models\Frequency;
use App\Models\Machine;
use App\Models\PerformanceCycle;
use App\Models\PerformanceTask;
use App\Services\PerformanceDueService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function perfSetup(): array
{
    $machine = Machine::create([
        'asset_number' => 'T-' . uniqid(),
        'name' => 'CNC gép',
        'active' => true,
        'maintenance_planned' => true,
        'performance_alert_percent' => 80,
    ]);
    $cycle = PerformanceCycle::create(['value' => 1000, 'unit' => 'ora', 'active' => true]);
    $altFreq = Frequency::create(['code' => 'HY', 'name' => 'féléves', 'days' => 180, 'level' => 6, 'sort_order' => 6, 'active' => true]);
    $task = PerformanceTask::create([
        'machine_id' => $machine->id,
        'performance_cycle_id' => $cycle->id,
        'description' => 'Orsó átvizsgálás',
        'norm_minutes' => 120,
        'alternative_frequency_id' => $altFreq->id,
    ]);

    return [$machine, $cycle, $task];
}

test('a ciklus elérte az előjelzési szintet → esedékes', function () {
    [$machine, , $task] = perfSetup();
    $task->update(['last_done_counter' => 0, 'last_done_at' => now()->subMonths(2)]);

    CounterReading::create([
        'machine_id' => $machine->id,
        'reading_date' => now()->toDateString(),
        'hours' => 900, // 90% az 1000 órás ciklusból, a küszöb 80%
    ]);

    $list = (new PerformanceDueService)->dueList();
    $row = $list->firstWhere('task.id', $task->id);

    expect($row)->not->toBeNull();
    expect($row['progress_percent'])->toBe(90.0);
    expect($row['due_by_counter'])->toBeTrue();
    expect($row['is_due'])->toBeTrue();
});

test('a ciklus az előjelzési szint alatt → nem esedékes számláló alapján', function () {
    [$machine, , $task] = perfSetup();
    $task->update(['last_done_counter' => 0, 'last_done_at' => now()->subMonths(1)]);

    CounterReading::create([
        'machine_id' => $machine->id,
        'reading_date' => now()->toDateString(),
        'hours' => 500,
    ]);

    $list = (new PerformanceDueService)->dueList();
    $row = $list->firstWhere('task.id', $task->id);

    if ($row) {
        expect($row['due_by_counter'])->toBeFalse();
    } else {
        // nincs is a listában, mert friss a leolvasás és nem esedékes
        expect($row)->toBeNull();
    }
});

test('az alternatív időciklus lejárta esedékessé teszi a teendőt', function () {
    [$machine, , $task] = perfSetup();
    // utoljára 200 napja végezték el, az alternatív féléves (180 nap) már lejárt
    $task->update(['last_done_counter' => 0, 'last_done_at' => now()->subDays(200)]);

    CounterReading::create([
        'machine_id' => $machine->id,
        'reading_date' => now()->toDateString(),
        'hours' => 100, // számláló alapján nem esedékes
    ]);

    $list = (new PerformanceDueService)->dueList();
    $row = $list->firstWhere('task.id', $task->id);

    expect($row)->not->toBeNull();
    expect($row['due_by_time'])->toBeTrue();
    expect($row['is_due'])->toBeTrue();
});

test('a sosem elvégzett teendő alternatív időciklussal esedékes', function () {
    [, , $task] = perfSetup();

    $list = (new PerformanceDueService)->dueList();
    $row = $list->firstWhere('task.id', $task->id);

    expect($row)->not->toBeNull();
    expect($row['never_done'])->toBeTrue();
});
