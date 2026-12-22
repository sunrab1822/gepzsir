<?php

namespace App\Services;

use App\Models\Frequency;
use App\Models\Machine;
use App\Models\ScheduleDraft;
use Carbon\Carbon;

/**
 * Automatikus ütemezés: a gépek időciklikus teendőit heti bontásban osztja szét
 * a megadott időszakra.
 *
 * Szabályok (a GépMester logikája alapján):
 * - A ritkább gyakoriságú karbantartás magában foglalja a sűrűbbeket,
 *   ezért egy gépre egy héten csak egy (a legritkább) gyakoriság kerülhet.
 * - A feltöltés a legritkább (éves) gyakorisággal kezdődik.
 * - A gépek planning_offset értéke a terhelés egyenletes elosztását szolgálja:
 *   az ismétlődések kezdőhetét tolja el gépenként.
 */
class AutoScheduleService
{
    /**
     * @return array{created: int, machines: int}
     */
    public function generate(Carbon $startDate, Carbon $endDate): array
    {
        // A tervezett időszak heteinek listája (ISO év-hét párok, hétfői kezdéssel)
        $weeks = $this->weeksBetween($startDate, $endDate);
        $weekCount = count($weeks);

        if ($weekCount === 0) {
            return ['created' => 0, 'machines' => 0];
        }

        $frequencies = Frequency::where('active', true)
            ->whereNotNull('days')
            ->orderByDesc('level')
            ->get();

        $machines = Machine::where('active', true)
            ->where('maintenance_planned', true)
            ->with('maintenanceTasks')
            ->get();

        $created = 0;
        $usedMachines = 0;

        foreach ($machines as $machine) {
            // A gép gyakoriságai a teendői alapján, legritkábbtól a legsűrűbbig
            $machineFrequencies = $frequencies->filter(
                fn ($frequency) => $machine->maintenanceTasks->where('frequency_id', $frequency->id)->isNotEmpty()
            );

            if ($machineFrequencies->isEmpty()) {
                continue;
            }

            $usedMachines++;

            // hétindex => true: már foglalt hét ennél a gépnél
            $occupiedWeeks = [];

            foreach ($machineFrequencies as $frequency) {
                $occurrences = $this->occurrencesForPeriod($frequency, $startDate, $endDate);
                $totalMinutes = (int) $machine->maintenanceTasks
                    ->where('frequency_id', $frequency->id)
                    ->sum('norm_minutes');

                foreach ($occurrences as $occurrenceIndex) {
                    // Gépenkénti offsettel eltoljuk az ismétlődések kezdőpontját
                    $weekIndex = ($occurrenceIndex + (int) $machine->planning_offset) % $weekCount;

                    // Ha a hét foglalt egy ritkább gyakoriság miatt, az aktuális
                    // sűrűbb gyakoriság beleolvad abba (a ritkább karbantartás
                    // tartalmazza a sűrűbb teendőket is), ezért külön tétel nem kell –
                    // viszont a teendők normaideje hozzáadódik a ritkább tételhez.
                    if (isset($occupiedWeeks[$weekIndex])) {
                        ScheduleDraft::where('id', $occupiedWeeks[$weekIndex])
                            ->increment('planned_minutes', $totalMinutes);
                        continue;
                    }

                    $week = $weeks[$weekIndex];

                    $draft = ScheduleDraft::create([
                        'machine_id' => $machine->id,
                        'frequency_id' => $frequency->id,
                        'year' => $week['year'],
                        'week' => $week['week'],
                        'planned_minutes' => $totalMinutes,
                        'status' => 'draft',
                    ]);
                    $occupiedWeeks[$weekIndex] = $draft->id;
                    $created++;
                }
            }
        }

        return ['created' => $created, 'machines' => $usedMachines];
    }

    /**
     * ISO hetek listája az időszakra, hétfői kezdőnapokkal.
     *
     * @return array<int, array{year: int, week: int, monday: Carbon}>
     */
    public function weeksBetween(Carbon $startDate, Carbon $endDate): array
    {
        $monday = $startDate->copy()->startOfWeek(Carbon::MONDAY);
        $end = $endDate->copy()->endOfWeek(Carbon::SUNDAY);
        $weeks = [];

        while ($monday->lte($end)) {
            $weeks[] = [
                'year' => (int) $monday->isoWeekYear,
                'week' => (int) $monday->isoWeek,
                'monday' => $monday->copy(),
            ];
            $monday->addWeek();
        }

        return $weeks;
    }

    /**
     * Hány alkalommal esedékes a gyakoriság az időszakban, és milyen hétindexekre
     * essenek egyenletesen szétosztva.
     *
     * @return int[] hétindexek (0-alapú)
     */
    private function occurrencesForPeriod(Frequency $frequency, Carbon $startDate, Carbon $endDate): array
    {
        $periodDays = $startDate->diffInDays($endDate) + 1;
        $count = max(1, (int) round($periodDays / $frequency->days));

        // Heti gyakoriságnál korlátozzuk a hetek számára
        $weeks = $this->weeksBetween($startDate, $endDate);
        $count = min($count, count($weeks));

        if ($count === 1) {
            return [0];
        }

        // Egyenletes elosztás: i-edik alkalom a round(i * weeks/count) hétre esik
        $indexes = [];
        $weekCount = count($weeks);
        for ($i = 0; $i < $count; $i++) {
            $index = (int) floor($i * $weekCount / $count);
            if (! in_array($index, $indexes, true)) {
                $indexes[] = $index;
            }
        }

        return $indexes;
    }

}
