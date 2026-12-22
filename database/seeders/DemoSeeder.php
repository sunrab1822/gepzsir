<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Frequency;
use App\Models\Machine;
use App\Models\MaintenanceTask;
use App\Models\MachinePartRequirement;
use App\Models\Part;
use App\Models\Partner;
use App\Models\PerformanceCycle;
use App\Models\PerformanceTask;
use App\Models\Specialization;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Demo/minta adatok fejlesztéshez: gépek teendőkkel, alkalmazottak,
     * beszállító, alkatrészek.
     */
    public function run(): void
    {
        $mech = Specialization::where('name', 'Mechanikai')->first();
        $elec = Specialization::where('name', 'Elektromos')->first();

        $w = Frequency::where('code', 'W')->first();
        $m = Frequency::where('code', 'M')->first();
        $hy = Frequency::where('code', 'HY')->first();
        $y = Frequency::where('code', 'Y')->first();

        // Partnerek
        $supplier = Partner::firstOrCreate(['name' => 'Demo Beszállító Kft.'], [
            'city' => 'Budapest', 'address' => 'Ipari u. 12.', 'zip' => '1102',
            'contact_person' => 'Nagy Péter', 'phone' => '+36 1 555 1234',
            'email' => 'ertekesites@demo-beszallito.hu', 'is_supplier' => true,
        ]);
        Partner::firstOrCreate(['name' => 'Szerviz Team Bt.'], [
            'city' => 'Győr', 'is_supplier' => false, 'is_external_maintainer' => true,
            'contact_person' => 'Kiss József', 'phone' => '+36 96 444 789',
        ]);

        // Alkalmazottak
        Employee::firstOrCreate(['name' => 'Karbantartó Béla'], [
            'position' => 'Karbantartó', 'specialization_id' => $mech?->id,
            'group_name' => 'Karbantartás', 'hired_at' => '2019-03-01',
        ]);
        Employee::firstOrCreate(['name' => 'Szabó István'], [
            'position' => 'Karbantartó', 'specialization_id' => $elec?->id,
            'group_name' => 'Karbantartás', 'hired_at' => '2021-06-15',
        ]);
        Employee::firstOrCreate(['name' => 'Varga Ferenc'], [
            'position' => 'Karbantartás vezető', 'is_lead' => true,
            'group_name' => 'Karbantartás', 'hired_at' => '2015-01-05',
        ]);

        // Gépek
        $lathe = Machine::firstOrCreate(['asset_number' => 'G-0001'], [
            'name' => 'CNC eszterga', 'type' => 'ESZ-450', 'manufacturer' => 'Eszterga Kft.',
            'serial_number' => 'ESZ450-2019-113', 'production_year' => '2019',
            'plant' => '1. sz. üzem', 'plant_unit' => 'Forgácsoló', 'cost_center' => 'K-110',
            'maintenance_planned' => true, 'planning_offset' => 0,
        ]);
        $press = Machine::firstOrCreate(['asset_number' => 'G-0002'], [
            'name' => 'Hidraulikus prés', 'type' => 'HPR-200', 'manufacturer' => 'Prémium Prés Kft.',
            'serial_number' => 'HPR200-2020-077', 'production_year' => '2020',
            'plant' => '1. sz. üzem', 'plant_unit' => 'Képlékeny alakító', 'cost_center' => 'K-120',
            'maintenance_planned' => true, 'planning_offset' => 1,
        ]);
        $compressor = Machine::firstOrCreate(['asset_number' => 'G-0003'], [
            'name' => 'Csavaros kompresszor', 'type' => 'CMP-75', 'manufacturer' => 'Levegőtechnika Bt.',
            'serial_number' => 'CMP75-2018-301', 'production_year' => '2018',
            'plant' => '1. sz. üzem', 'plant_unit' => 'Energetika', 'cost_center' => 'K-130',
            'maintenance_planned' => true, 'planning_offset' => 2,
        ]);

        // Időciklikus teendők az esztergához
        $tasks = [
            [$lathe, $w, 'Forgácslehúzó és burkolat ellenőrzése, tisztítása', 30, $mech],
            [$lathe, $w, 'Kenőolaj-szint ellenőrzése, utántöltés', 15, $mech],
            [$lathe, $m, 'Szíjfeszesség ellenőrzése és beállítása', 40, $mech],
            [$lathe, $m, 'Elektromos szekrény portalanítása, sorkapcsok áthúzása', 45, $elec],
            [$lathe, $hy, 'Főorsó csapágyazás ellenőrzése, rezgésmérés', 60, $mech],
            [$lathe, $y, 'Geometriai pontosság felülvizsgálata, kimérés', 120, $mech],
            [$press, $w, 'Hidraulika olajszint és szivárgás ellenőrzése', 20, $mech],
            [$press, $m, 'Biztonsági berendezések (fényfüggöny) tesztelése', 30, $elec],
            [$press, $hy, 'Hidraulika szűrő csere', 50, $mech],
            [$compressor, $w, 'Kondenzvíz leeresztés, szivárgás-ellenőrzés', 10, $mech],
            [$compressor, $m, 'Levegőszűrő ellenőrzése, tisztítása', 25, $mech],
            [$compressor, $hy, 'Olajszűrő és olaj csere', 60, $mech],
        ];
        foreach ($tasks as [$machine, $freq, $desc, $minutes, $spec]) {
            MaintenanceTask::firstOrCreate(
                ['machine_id' => $machine->id, 'frequency_id' => $freq->id, 'description' => $desc],
                ['norm_minutes' => $minutes, 'specialization_id' => $spec?->id]
            );
        }

        // Teljesítményciklikus teendők
        $cycle1000 = PerformanceCycle::where('value', 1000)->where('unit', 'ora')->first();
        $cycle50000 = PerformanceCycle::where('value', 50000)->where('unit', 'db')->first();
        if ($cycle1000) {
            PerformanceTask::firstOrCreate(
                ['machine_id' => $lathe->id, 'performance_cycle_id' => $cycle1000->id, 'description' => 'Orsókenés teljes átvizsgálása'],
                ['norm_minutes' => 90, 'specialization_id' => $mech?->id, 'alternative_frequency_id' => $hy?->id]
            );
        }
        if ($cycle50000) {
            PerformanceTask::firstOrCreate(
                ['machine_id' => $press->id, 'performance_cycle_id' => $cycle50000->id, 'description' => 'Kojtfa és vezetékek felülvizsgálata'],
                ['norm_minutes' => 70, 'specialization_id' => $mech?->id]
            );
        }

        // Alkatrészek
        $parts = [
            ['item_number' => 'SZ-0001', 'name' => 'Ékszíj 13x1450', 'unit' => 'db', 'unit_price' => 1442, 'currency' => 'HUF', 'stock' => 8, 'reorder_level' => 3, 'stock_controlled' => true, 'storage_location' => 'A-01-01'],
            ['item_number' => 'SZ-0002', 'name' => 'Hidraulika szűrőbetét HF-6177', 'unit' => 'db', 'unit_price' => 8900, 'currency' => 'HUF', 'stock' => 1, 'reorder_level' => 2, 'stock_controlled' => true, 'storage_location' => 'A-01-02'],
            ['item_number' => 'SZ-0003', 'name' => 'Levegőszűrő betét C-14200', 'unit' => 'db', 'unit_price' => 6200, 'currency' => 'HUF', 'stock' => 5, 'reorder_level' => 2, 'stock_controlled' => true, 'storage_location' => 'A-02-01'],
            ['item_number' => 'SZ-0004', 'name' => 'Kompresszorolaj 5L Roto-46', 'unit' => 'db', 'unit_price' => 18500, 'currency' => 'HUF', 'stock' => 3, 'reorder_level' => 1, 'stock_controlled' => true, 'storage_location' => 'B-01-01'],
            ['item_number' => 'SZ-0005', 'name' => 'Kenőzsír EP2 400g patron', 'unit' => 'db', 'unit_price' => 2100, 'currency' => 'HUF', 'stock' => 20, 'reorder_level' => 6, 'stock_controlled' => true, 'storage_location' => 'B-01-02'],
        ];
        $partModels = [];
        foreach ($parts as $partData) {
            $partModels[$partData['item_number']] = Part::firstOrCreate(
                ['item_number' => $partData['item_number']],
                array_merge($partData, ['partner_id' => $supplier->id])
            );
        }

        // Alkatrész-szükségletek
        MachinePartRequirement::firstOrCreate(
            ['machine_id' => $lathe->id, 'part_id' => $partModels['SZ-0001']->id, 'requirement_type' => 'time', 'frequency_id' => $m->id],
            ['quantity' => 1]
        );
        MachinePartRequirement::firstOrCreate(
            ['machine_id' => $press->id, 'part_id' => $partModels['SZ-0002']->id, 'requirement_type' => 'time', 'frequency_id' => $hy->id],
            ['quantity' => 1]
        );
        MachinePartRequirement::firstOrCreate(
            ['machine_id' => $compressor->id, 'part_id' => $partModels['SZ-0004']->id, 'requirement_type' => 'time', 'frequency_id' => $hy->id],
            ['quantity' => 1]
        );

        $this->seedHistory([$lathe, $press, $compressor], $partModels);
    }

    /**
     * Múltbeli munkalapok az elmúlt 12 hónapra, hogy a vezérlőpulton
     * és a kiértékeléseken legyen értelmezhető adat.
     *
     * @param  Machine[]  $machines
     */
    private function seedHistory(array $machines, array $partModels): void
    {
        if (\App\Models\WorkOrder::count() > 0) {
            return;
        }

        $user = \App\Models\User::first();
        $employees = Employee::all();
        $errorTypes = \App\Models\ErrorType::where('active', true)->get();
        $actionTypes = \App\Models\ActionType::where('active', true)->get();
        $parts = collect($partModels)->values();

        if (! $user || $employees->isEmpty()) {
            return;
        }

        // Soron kívüli javítások: gépenként havi 0-2 db, véletlenszerűen
        foreach ($machines as $machine) {
            for ($month = 0; $month < 12; $month++) {
                $count = random_int(0, 2);
                for ($i = 0; $i < $count; $i++) {
                    $date = now()->subMonths($month)->subDays(random_int(0, 20));
                    $workOrder = \App\Models\WorkOrder::create([
                        'type' => 'unplanned',
                        'machine_id' => $machine->id,
                        'work_date' => $date->toDateString(),
                        'employee_id' => $employees->random()->id,
                        'repair_minutes' => random_int(20, 240),
                        'downtime_minutes' => random_int(0, 180),
                        'maintenance_kind' => 'Javítás',
                        'error_type_id' => $errorTypes->isNotEmpty() ? $errorTypes->random()->id : null,
                        'action_type_id' => $actionTypes->isNotEmpty() ? $actionTypes->random()->id : null,
                        'description' => 'Demo meghibásodás javítása',
                        'user_id' => $user->id,
                    ]);

                    if (random_int(0, 1)) {
                        $part = $parts->random();
                        $workOrder->parts()->create([
                            'part_id' => $part->id,
                            'quantity' => random_int(1, 2),
                            'usage_type' => 'used',
                            'ordered' => false,
                            'received' => false,
                        ]);
                    }
                }

                // Tervezett (PM) karbantartás havonta 1 db
                $pmDate = now()->subMonths($month)->subDays(random_int(0, 25));
                $pmOrder = \App\Models\WorkOrder::create([
                    'type' => 'pm',
                    'machine_id' => $machine->id,
                    'work_date' => $pmDate->toDateString(),
                    'employee_id' => $employees->random()->id,
                    'repair_minutes' => random_int(30, 120),
                    'downtime_minutes' => 0,
                    'maintenance_kind' => 'PM',
                    'frequency_id' => Frequency::where('code', 'M')->first()?->id,
                    'description' => 'Havi megelőző karbantartás',
                    'user_id' => $user->id,
                ]);
                if (random_int(0, 1)) {
                    $pmOrder->parts()->create([
                        'part_id' => $parts->random()->id,
                        'quantity' => 1,
                        'usage_type' => 'used',
                        'ordered' => false,
                        'received' => false,
                    ]);
                }
            }

            // Számláló-leolvasások a teljesítményfüggő gépekhez: havi léptékben
            $hasPerf = $machine->performanceTasks()->exists();
            if ($hasPerf) {
                $baseHours = random_int(2000, 6000);
                foreach (range(12, 0) as $month) {
                    $baseHours += random_int(60, 180);
                    \App\Models\CounterReading::create([
                        'machine_id' => $machine->id,
                        'reading_date' => now()->subMonths($month)->endOfMonth()->toDateString(),
                        'hours' => $baseHours,
                        'user_id' => $user->id,
                        'source' => 'manual',
                    ]);
                }
            }
        }
    }
}
