<?php

namespace App\Http\Controllers;

use App\Models\CounterReading;
use App\Models\Machine;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CounterReadingController extends Controller
{
    /**
     * Számláló-leolvasási rács: csak a teljesítményciklusú teendővel
     * rendelkező gépek jelennek meg, és csak a releváns számláló-mező aktív.
     */
    public function index(Request $request): Response
    {
        $machines = Machine::where('active', true)
            ->whereHas('performanceTasks')
            ->with(['latestCounterReading', 'performanceTasks.performanceCycle'])
            ->orderBy('asset_number')
            ->get()
            ->map(function ($machine) {
                $units = $machine->performanceTasks
                    ->map(fn ($t) => $t->performanceCycle->unit)
                    ->unique()
                    ->values();

                return [
                    'id' => $machine->id,
                    'asset_number' => $machine->asset_number,
                    'name' => $machine->name,
                    'type' => $machine->type,
                    'cost_center' => $machine->cost_center,
                    'uses_hours' => $units->contains('ora'),
                    'uses_pieces' => $units->contains('db'),
                    'last_hours' => $machine->latestCounterReading?->hours,
                    'last_pieces' => $machine->latestCounterReading?->pieces,
                    'last_reading_date' => $machine->latestCounterReading?->reading_date?->toDateString(),
                ];
            });

        $recentReadings = CounterReading::with('machine')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return Inertia::render('counters/Index', [
            'machines' => $machines,
            'recentReadings' => $recentReadings,
            'today' => Carbon::today()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'readings' => ['required', 'array'],
            'readings.*.machine_id' => ['required', 'exists:machines,id'],
            'readings.*.reading_date' => ['required', 'date'],
            'readings.*.hours' => ['nullable', 'numeric', 'min:0'],
            'readings.*.pieces' => ['nullable', 'numeric', 'min:0'],
        ]);

        $count = 0;
        foreach ($data['readings'] as $reading) {
            if (empty($reading['hours']) && empty($reading['pieces'])) {
                continue;
            }
            CounterReading::create([
                'machine_id' => $reading['machine_id'],
                'reading_date' => $reading['reading_date'],
                'hours' => $reading['hours'] ?? null,
                'pieces' => $reading['pieces'] ?? null,
                'user_id' => $request->user()->id,
                'source' => 'manual',
            ]);
            $count++;
        }

        return back()->with('success', "{$count} számláló-állás rögzítve.");
    }

    /**
     * Nyomtatható leolvasó-űrlap.
     */
    public function printSheet(): Response
    {
        $machines = Machine::where('active', true)
            ->whereHas('performanceTasks')
            ->with(['latestCounterReading', 'performanceTasks.performanceCycle'])
            ->orderBy('asset_number')
            ->get()
            ->map(function ($machine) {
                $units = $machine->performanceTasks
                    ->map(fn ($t) => $t->performanceCycle->unit)
                    ->unique()
                    ->values();

                return [
                    'id' => $machine->id,
                    'asset_number' => $machine->asset_number,
                    'name' => $machine->name,
                    'type' => $machine->type,
                    'cost_center' => $machine->cost_center,
                    'uses_hours' => $units->contains('ora'),
                    'uses_pieces' => $units->contains('db'),
                    'last_hours' => $machine->latestCounterReading?->hours,
                    'last_pieces' => $machine->latestCounterReading?->pieces,
                ];
            });

        return Inertia::render('counters/Print', [
            'machines' => $machines,
            'today' => Carbon::today()->toDateString(),
        ]);
    }
}
