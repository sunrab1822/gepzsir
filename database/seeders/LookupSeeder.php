<?php

namespace Database\Seeders;

use App\Models\ActionType;
use App\Models\ErrorGroup;
use App\Models\ErrorType;
use App\Models\Frequency;
use App\Models\PerformanceCycle;
use App\Models\Specialization;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    /**
     * Alap kódlisták (törzsadatok) feltöltése.
     * A gyakoriság-hierarchia: minél nagyobb a level, annál ritkább a gyakoriság.
     * A ritkább gyakoriságú karbantartás magában foglalja a sűrűbbeket.
     */
    public function run(): void
    {
        $frequencies = [
            ['code' => 'W', 'name' => 'Heti', 'days' => 7, 'level' => 1, 'sort_order' => 1],
            ['code' => 'BW', 'name' => 'Kétheti', 'days' => 14, 'level' => 2, 'sort_order' => 2],
            ['code' => 'M', 'name' => 'Havi', 'days' => 30, 'level' => 3, 'sort_order' => 3],
            ['code' => 'BM', 'name' => 'Kéthavi', 'days' => 60, 'level' => 4, 'sort_order' => 4],
            ['code' => 'QY', 'name' => 'Negyedéves', 'days' => 90, 'level' => 5, 'sort_order' => 5],
            ['code' => 'HY', 'name' => 'Féléves', 'days' => 180, 'level' => 6, 'sort_order' => 6],
            ['code' => 'Y', 'name' => 'Éves', 'days' => 365, 'level' => 7, 'sort_order' => 7],
            ['code' => 'E', 'name' => 'Eseti', 'days' => null, 'level' => 0, 'sort_order' => 8],
        ];
        foreach ($frequencies as $frequency) {
            Frequency::updateOrCreate(['code' => $frequency['code']], $frequency);
        }

        $specializations = [
            'Mechanikai',
            'Elektromos',
            'Pneumatikus',
            'Hidraulikus',
            'Mérőrendszer',
            'Szoftver',
            'Egyéb',
        ];
        foreach ($specializations as $i => $name) {
            Specialization::updateOrCreate(['name' => $name], ['sort_order' => $i + 1]);
        }

        $actionTypes = [
            'Csere',
            'Javítás',
            'Beállítás',
            'Megelőzés',
            'Mérés',
            'Kimérés',
            'Kalibrálás',
            'Takarítás',
            'Kenés, olajozás',
            'Pótlás',
            'Átállás',
            'Újraindítás',
            'Szoftverfrissítés',
            'Feljavítás',
            'Egyéb',
        ];
        foreach ($actionTypes as $i => $name) {
            ActionType::updateOrCreate(['name' => $name], ['sort_order' => $i + 1]);
        }

        $errorGroups = [
            ['code' => 'ESZ', 'name' => 'Eszterga', 'errors' => [
                'Rövidzár hiba', 'Mérőrendszer hiba', 'Vezérlés hiba', 'Hajtászavar',
                'Burkolat, forgácslehúzó, tömítés hiba', 'Főorsó hiba', 'Szerszámcsere hiba',
                'Hidraulika szivárgás', 'Kenőrendszer hiba', 'Villamos hiba',
            ]],
            ['code' => 'MAR', 'name' => 'Marógép', 'errors' => [
                'Orsó hiba', 'Vezérlés hiba', 'Mérőrendszer hiba', 'Szervomotor hiba',
                'Asztal meghajtás hiba', 'Hűtőrendszer hiba', 'Villamos hiba',
            ]],
            ['code' => 'PR', 'name' => 'Prés', 'errors' => [
                'Hidraulika hiba', 'Kojtfa hiba', 'Vezérlés hiba', 'Szerszámsérülés',
                'Biztonsági berendezés hiba', 'Pneumatika hiba',
            ]],
            ['code' => 'CNC', 'name' => 'CNC megmunkálóközpont', 'errors' => [
                'Szerszámcserélő hiba', 'Orsó hiba', 'Vezérlő hiba', 'Tengelyhiba',
                'Hűtőkenés hiba', 'Pozicionálási hiba', 'Programhiba',
            ]],
            ['code' => 'HEG', 'name' => 'Hegesztőgép', 'errors' => [
                'Hegesztőpisztoly hiba', 'Huzaladagoló hiba', 'Vezérlés hiba',
                'Hűtővíz rendszer hiba', 'Áramforrás hiba',
            ]],
            ['code' => 'SZL', 'name' => 'Szállító/anyagmozgató', 'errors' => [
                'Szalag hiba', 'Görgő hiba', 'Hajtásmotor hiba', 'Szenzor hiba',
                'Vezérlés hiba', 'Pneumatika hiba',
            ]],
            ['code' => 'KOM', 'name' => 'Kompresszor', 'errors' => [
                'Szűrő eltömődés', 'Szivattyú hiba', 'Nyomáskapcsoló hiba',
                'Olajszint probléma', 'Szivárgás', 'Motor hiba',
            ]],
            ['code' => 'EGY', 'name' => 'Egyéb gép', 'errors' => [
                'Villamos hiba', 'Mechanikai hiba', 'Vezérlés hiba', 'Szenzor hiba', 'Egyéb hiba',
            ]],
        ];
        foreach ($errorGroups as $group) {
            $errorGroup = ErrorGroup::updateOrCreate(['code' => $group['code']], ['name' => $group['name']]);
            foreach ($group['errors'] as $i => $errorName) {
                ErrorType::updateOrCreate(
                    ['error_group_id' => $errorGroup->id, 'name' => $errorName],
                    ['code' => $group['code'] . 'F' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)]
                );
            }
        }

        $cycles = [
            ['value' => 250, 'unit' => 'ora'],
            ['value' => 500, 'unit' => 'ora'],
            ['value' => 1000, 'unit' => 'ora'],
            ['value' => 2000, 'unit' => 'ora'],
            ['value' => 4000, 'unit' => 'ora'],
            ['value' => 10000, 'unit' => 'db'],
            ['value' => 50000, 'unit' => 'db'],
            ['value' => 100000, 'unit' => 'db'],
            ['value' => 500000, 'unit' => 'db'],
        ];
        foreach ($cycles as $cycle) {
            PerformanceCycle::updateOrCreate(['value' => $cycle['value'], 'unit' => $cycle['unit']], $cycle);
        }
    }
}
