<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface MachineRow {
    id: number;
    asset_number: string;
    name: string;
    type: string | null;
    cost_center: string | null;
    uses_hours: boolean;
    uses_pieces: boolean;
    last_hours: string | null;
    last_pieces: string | null;
    last_reading_date: string | null;
}

interface Reading {
    id: number;
    reading_date: string;
    hours: string | null;
    pieces: string | null;
    source: string;
    machine: { asset_number: string; name: string } | null;
}

const props = defineProps<{
    machines: MachineRow[];
    recentReadings: Reading[];
    today: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Számláló-leolvasás', href: '/counter-readings' }];

const readingDate = ref(props.today);

// gép soronkénti állásbeviteli mezők
const inputs = ref<Record<number, { hours: string; pieces: string }>>({});
for (const m of props.machines) {
    inputs.value[m.id] = { hours: '', pieces: '' };
}

const form = useForm({
    readings: [] as { machine_id: number; reading_date: string; hours: number | null; pieces: number | null }[],
});

const filledCount = computed(() => Object.values(inputs.value).filter((i) => i.hours || i.pieces).length);

function submit() {
    form.readings = Object.entries(inputs.value)
        .filter(([, v]) => v.hours || v.pieces)
        .map(([machineId, v]) => ({
            machine_id: parseInt(machineId),
            reading_date: readingDate.value,
            hours: v.hours ? parseFloat(v.hours) : null,
            pieces: v.pieces ? parseFloat(v.pieces) : null,
        }));

    if (!form.readings.length) {
        alert('Nincs kitöltött számláló-állás!');
        return;
    }

    form.post('/counter-readings', {
        preserveScroll: true,
        onSuccess: () => {
            for (const key of Object.keys(inputs.value)) {
                inputs.value[parseInt(key)] = { hours: '', pieces: '' };
            }
        },
    });
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('hu-HU');
}
</script>

<template>
    <Head title="Számláló-leolvasás" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Számláló-leolvasás</h1>
                <Button variant="outline" as-child>
                    <Link href="/counter-readings/print">
                        <Printer class="mr-2 h-4 w-4" />
                        Leolvasó-űrlap nyomtatása
                    </Link>
                </Button>
            </div>

            <p class="text-sm text-muted-foreground">
                A teljesítményciklusú karbantartással rendelkező gépek számláló-állásai rögzíthetők itt egyszerre. Csak a gépre jellemző számlálómező aktív.
            </p>

            <form @submit.prevent="submit">
                <div class="mb-3 flex flex-wrap items-end gap-3">
                    <div>
                        <label class="text-sm font-medium">Leolvasás dátuma</label>
                        <Input v-model="readingDate" type="date" class="mt-1 w-44" />
                    </div>
                    <Button type="submit" :disabled="form.processing || !filledCount">
                        {{ filledCount }} gép leolvasásának rögzítése
                    </Button>
                </div>

                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">Leltári szám</th>
                                <th class="px-4 py-3 font-medium">Gép</th>
                                <th class="px-4 py-3 font-medium">Típus</th>
                                <th class="px-4 py-3 font-medium text-right">Előző üzemóra</th>
                                <th class="px-4 py-3 font-medium text-right">Előző darabszám</th>
                                <th class="px-4 py-3 font-medium">Utolsó leolvasás</th>
                                <th class="px-4 py-3 font-medium w-36">Üzemóra-állás</th>
                                <th class="px-4 py-3 font-medium w-36">Darabszám-állás</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="machine in machines" :key="machine.id" class="hover:bg-muted/30">
                                <td class="px-4 py-2 font-mono font-medium">{{ machine.asset_number }}</td>
                                <td class="px-4 py-2">{{ machine.name }}</td>
                                <td class="px-4 py-2">{{ machine.type }}</td>
                                <td class="px-4 py-2 text-right text-muted-foreground">{{ machine.last_hours ?? '–' }}</td>
                                <td class="px-4 py-2 text-right text-muted-foreground">{{ machine.last_pieces ?? '–' }}</td>
                                <td class="px-4 py-2 text-muted-foreground">{{ machine.last_reading_date ? formatDate(machine.last_reading_date) : '–' }}</td>
                                <td class="px-4 py-2">
                                    <Input
                                        v-if="machine.uses_hours"
                                        v-model="inputs[machine.id].hours"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="h-8"
                                        :placeholder="machine.last_hours ? `>${machine.last_hours}` : ''"
                                    />
                                    <span v-else class="text-muted-foreground">–</span>
                                </td>
                                <td class="px-4 py-2">
                                    <Input
                                        v-if="machine.uses_pieces"
                                        v-model="inputs[machine.id].pieces"
                                        type="number"
                                        min="0"
                                        class="h-8"
                                        :placeholder="machine.last_pieces ? `>${machine.last_pieces}` : ''"
                                    />
                                    <span v-else class="text-muted-foreground">–</span>
                                </td>
                            </tr>
                            <tr v-if="!machines.length">
                                <td colspan="8" class="px-4 py-8 text-center text-muted-foreground">
                                    Nincs teljesítményciklusú teendővel rendelkező gép. A gépek adatlapján, a „Teljesítményciklikus teendők” fülön rögzíthetők.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </form>

            <div class="rounded-lg border">
                <h2 class="border-b px-4 py-3 font-semibold">Legutóbbi leolvasások</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-2 font-medium">Dátum</th>
                                <th class="px-4 py-2 font-medium">Gép</th>
                                <th class="px-4 py-2 font-medium text-right">Üzemóra</th>
                                <th class="px-4 py-2 font-medium text-right">Darabszám</th>
                                <th class="px-4 py-2 font-medium">Forrás</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="reading in recentReadings" :key="reading.id">
                                <td class="px-4 py-2">{{ formatDate(reading.reading_date) }}</td>
                                <td class="px-4 py-2"><span class="font-mono">{{ reading.machine?.asset_number }}</span> {{ reading.machine?.name }}</td>
                                <td class="px-4 py-2 text-right">{{ reading.hours ?? '–' }}</td>
                                <td class="px-4 py-2 text-right">{{ reading.pieces ?? '–' }}</td>
                                <td class="px-4 py-2 text-muted-foreground">{{ reading.source === 'work_order' ? 'munkalap' : 'kézi leolvasás' }}</td>
                            </tr>
                            <tr v-if="!recentReadings.length">
                                <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">Még nincs leolvasás.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
