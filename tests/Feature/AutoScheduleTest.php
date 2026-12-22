<?php

use App\Models\Frequency;
use App\Models\Machine;
use App\Models\MaintenanceTask;
use App\Models\ScheduleDraft;
use App\Services\AutoScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedFrequencies(): void
{
    Frequency::insert([
        ['code' => 'W', 'name' => 'heti', 'days' => 7, 'level' => 1, 'sort_order' => 1, 'active' => true],
        ['code' => 'M', 'name' => 'havi', 'days' => 30, 'level' => 3, 'sort_order' => 3, 'active' => true],
        ['code' => 'HY', 'name' => 'féléves', 'days' => 180, 'level' => 6, 'sort_order' => 6, 'active' => true],
        ['code' => 'Y', 'name' => 'éves', 'days' => 365, 'level' => 7, 'sort_order' => 7, 'active' => true],
        ['code' => 'E', 'name' => 'eseti', 'days' => null, 'level' => 0, 'sort_order' => 99, 'active' => true],
    ]);
}

function machineWithTasks(array $tasksByFreqCode): Machine
{
    $machine = Machine::create([
        'asset_number' => 'T-' . uniqid(),
        'name' => 'Teszt gép',
        'active' => true,
        'maintenance_planned' => true,
        'planning_offset' => 0,
    ]);

    foreach ($tasksByFreqCode as $code => [$description, $minutes]) {
        MaintenanceTask::create([
            'machine_id' => $machine->id,
            'frequency_id' => Frequency::where('code', $code)->first()->id,
            'description' => $description,
            'norm_minutes' => $minutes,
        ]);
    }

    return $machine;
}

test('az ütemező a sűrűbb gyakoriságot beolvasztja a ritkábba és a percek összeadódnak', function () {
    seedFrequencies();
    $machine = machineWithTasks([
        'W' => ['Heti ellenőrzés', 30],
        'M' => ['Havi karbantartás', 60],
        'Y' => ['Éves nagykarbantartás', 120],
    ]);

    $service = new AutoScheduleService;
    $start = Carbon::parse('2026-01-05'); // hétfő
    $end = Carbon::parse('2026-12-31');
    $result = $service->generate($start, $end);

    expect($result['machines'])->toBe(1);
    expect($result['created'])->toBeGreaterThan(0);

    $drafts = ScheduleDraft::where('machine_id', $machine->id)->get();

    // Egy héten csak egy tétel lehet gépenként
    $weekKeys = $drafts->map(fn ($d) => $d->year . '-' . $d->week);
    expect($weekKeys->unique()->count())->toBe($weekKeys->count());

    // Az éves tétel hetében a percek összeadódnak: 120 + 60 + 30 = 210
    $yearly = $drafts->firstWhere('frequency_id', Frequency::where('code', 'Y')->first()->id);
    expect($yearly)->not->toBeNull();
    expect($yearly->planned_minutes)->toBe(210);

    // Nincs külön éves heti W vagy M tétel ugyanazon a héten
    $sameWeekCount = $drafts->filter(fn ($d) => $d->year === $yearly->year && $d->week === $yearly->week)->count();
    expect($sameWeekCount)->toBe(1);
});

test('a gépek offsetje eltérő hetekre osztja a karbantartásokat', function () {
    seedFrequencies();
    $m1 = machineWithTasks(['M' => ['Havi', 60]]);
    $m2 = machineWithTasks(['M' => ['Havi', 60]]);
    $m2->update(['planning_offset' => 2]);

    $service = new AutoScheduleService;
    $service->generate(Carbon::parse('2026-01-05'), Carbon::parse('2026-12-31'));

    $weeks1 = ScheduleDraft::where('machine_id', $m1->id)->pluck('week')->sort()->values();
    $weeks2 = ScheduleDraft::where('machine_id', $m2->id)->pluck('week')->sort()->values();

    expect($weeks1)->not->toEqual($weeks2);
});

test('inaktív vagy nem tervezendő gép nem kerül ütemezésre', function () {
    seedFrequencies();
    $machine = machineWithTasks(['M' => ['Havi', 60]]);
    $machine->update(['maintenance_planned' => false]);

    $service = new AutoScheduleService;
    $result = $service->generate(Carbon::parse('2026-01-05'), Carbon::parse('2026-12-31'));

    expect($result['machines'])->toBe(0);
    expect(ScheduleDraft::count())->toBe(0);
});

test('a heti gyakoriság minden hétre kerül, kivéve ahol ritkább van', function () {
    seedFrequencies();
    $machine = machineWithTasks([
        'W' => ['Heti', 30],
        'Y' => ['Éves', 100],
    ]);

    $service = new AutoScheduleService;
    $service->generate(Carbon::parse('2026-01-05'), Carbon::parse('2026-06-28'));

    $weekCount = count($service->weeksBetween(Carbon::parse('2026-01-05'), Carbon::parse('2026-06-28')));
    // minden hétre jut egy tétel (W vagy Y), de egy héten csak egy
    $drafts = ScheduleDraft::where('machine_id', $machine->id)->get();
    expect($drafts->count())->toBe($weekCount);
});
