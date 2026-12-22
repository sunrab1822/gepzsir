<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { computed } from 'vue';

interface Task {
    id: number;
    description: string;
    norm_minutes: number;
    frequency: { code: string; name: string };
    specialization: { name: string } | null;
}

interface PerformanceTask {
    id: number;
    description: string;
    norm_minutes: number;
    performance_cycle: { value: number; unit: string };
    specialization: { name: string } | null;
}

interface PartRequirement {
    id: number;
    quantity: string;
    requirement_type: string;
    part: { item_number: string; name: string; unit: string };
    frequency: { code: string; name: string } | null;
    performance_cycle: { value: number; unit: string } | null;
}

const props = defineProps<{
    machine: {
        id: number;
        asset_number: string;
        name: string;
        type: string | null;
        manufacturer: string | null;
        serial_number: string | null;
        plant: string | null;
        plant_unit: string | null;
        cost_center: string | null;
        maintenance_tasks: Task[];
        performance_tasks: PerformanceTask[];
        part_requirements: PartRequirement[];
    };
}>();

const freqOrder = ['W', 'BW', 'M', 'BM', 'QY', 'HY', 'Y'];

const groupedTasks = computed(() => {
    const groups: Record<string, { name: string; tasks: Task[]; total: number }> = {};
    for (const task of props.machine.maintenance_tasks) {
        const code = task.frequency.code;
        if (!groups[code]) {
            groups[code] = { name: task.frequency.name, tasks: [], total: 0 };
        }
        groups[code].tasks.push(task);
        groups[code].total += task.norm_minutes;
    }
    return freqOrder.filter((code) => groups[code]).map((code) => ({ code, ...groups[code] }));
});

function cycleLabel(cycle: { value: number; unit: string }): string {
    return `${new Intl.NumberFormat('hu-HU').format(cycle.value)} ${cycle.unit}`;
}

function printPage() {
    window.print();
}
</script>

<template>
    <Head :title="`Munkalap – ${machine.asset_number}`" />

    <div class="min-h-screen bg-white text-black">
        <div class="mx-auto max-w-4xl p-6 print:p-0">
            <div class="mb-6 flex items-center justify-between print:hidden">
                <Button variant="outline" as-child>
                    <Link :href="`/machines/${machine.id}/edit`">← Vissza a géphez</Link>
                </Button>
                <Button @click="printPage">
                    <Printer class="mr-2 h-4 w-4" />
                    Nyomtatás
                </Button>
            </div>

            <header class="mb-6 border-b-2 border-black pb-4">
                <h1 class="text-2xl font-bold">Karbantartási munkalap</h1>
                <div class="mt-3 grid grid-cols-2 gap-x-8 gap-y-1 text-sm md:grid-cols-3">
                    <div><strong>Leltári szám:</strong> {{ machine.asset_number }}</div>
                    <div><strong>Megnevezés:</strong> {{ machine.name }}</div>
                    <div><strong>Típus:</strong> {{ machine.type ?? '–' }}</div>
                    <div><strong>Gyártó:</strong> {{ machine.manufacturer ?? '–' }}</div>
                    <div><strong>Gyártási szám:</strong> {{ machine.serial_number ?? '–' }}</div>
                    <div><strong>Üzem / egység:</strong> {{ machine.plant ?? '–' }} / {{ machine.plant_unit ?? '–' }}</div>
                </div>
            </header>

            <section v-for="group in groupedTasks" :key="group.code" class="mb-6">
                <h2 class="mb-2 text-lg font-semibold">
                    {{ group.code }} – {{ group.name }} karbantartás
                    <span class="text-sm font-normal">(összesen: {{ group.total }} perc)</span>
                </h2>
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-black text-left">
                            <th class="w-8 py-1"></th>
                            <th class="py-1">Teendő</th>
                            <th class="w-24 py-1">Normaidő</th>
                            <th class="w-32 py-1">Szakirány</th>
                            <th class="w-28 py-1">Elvégezte</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="task in group.tasks" :key="task.id" class="border-b border-gray-300">
                            <td class="py-1.5"><span class="inline-block h-4 w-4 border border-black align-middle"></span></td>
                            <td class="py-1.5">{{ task.description }}</td>
                            <td class="py-1.5">{{ task.norm_minutes }} perc</td>
                            <td class="py-1.5">{{ task.specialization?.name ?? '–' }}</td>
                            <td class="py-1.5"></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-if="machine.performance_tasks.length" class="mb-6">
                <h2 class="mb-2 text-lg font-semibold">Teljesítményciklikus teendők</h2>
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-black text-left">
                            <th class="w-8 py-1"></th>
                            <th class="py-1">Teendő</th>
                            <th class="w-28 py-1">Ciklus</th>
                            <th class="w-24 py-1">Normaidő</th>
                            <th class="w-28 py-1">Elvégezte</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="task in machine.performance_tasks" :key="task.id" class="border-b border-gray-300">
                            <td class="py-1.5"><span class="inline-block h-4 w-4 border border-black align-middle"></span></td>
                            <td class="py-1.5">{{ task.description }}</td>
                            <td class="py-1.5">{{ cycleLabel(task.performance_cycle) }}</td>
                            <td class="py-1.5">{{ task.norm_minutes }} perc</td>
                            <td class="py-1.5"></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-if="machine.part_requirements.length" class="mb-6">
                <h2 class="mb-2 text-lg font-semibold">Szükséges anyagok, alkatrészek</h2>
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-black text-left">
                            <th class="w-8 py-1"></th>
                            <th class="py-1">Cikkszám</th>
                            <th class="py-1">Megnevezés</th>
                            <th class="w-32 py-1">Gyakoriság / ciklus</th>
                            <th class="w-24 py-1 text-right">Mennyiség</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="req in machine.part_requirements" :key="req.id" class="border-b border-gray-300">
                            <td class="py-1.5"><span class="inline-block h-4 w-4 border border-black align-middle"></span></td>
                            <td class="py-1.5 font-mono">{{ req.part.item_number }}</td>
                            <td class="py-1.5">{{ req.part.name }}</td>
                            <td class="py-1.5">
                                {{ req.requirement_type === 'time' ? req.frequency?.name : cycleLabel(req.performance_cycle!) }}
                            </td>
                            <td class="py-1.5 text-right">{{ parseFloat(req.quantity) }} {{ req.part.unit }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <footer class="mt-8 grid grid-cols-2 gap-8 border-t border-black pt-4 text-sm">
                <div>
                    <p>Elvégzés dátuma: ____________________</p>
                    <p class="mt-3">Karbantartó: ____________________</p>
                </div>
                <div>
                    <p>Tényleges időráfordítás (perc): ____________</p>
                    <p class="mt-3">Üzemóra-állás: ____________ Darabszám: ____________</p>
                </div>
            </footer>
        </div>
    </div>
</template>

<style>
@media print {
    @page {
        margin: 1.5cm;
    }
}
</style>
