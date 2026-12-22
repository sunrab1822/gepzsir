<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bar, Doughnut } from 'vue-chartjs';
import { ArcElement, BarElement, CategoryScale, Chart as ChartJS, Legend, LinearScale, Tooltip } from 'chart.js';
import { computed, ref } from 'vue';

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend);

const props = defineProps<{
    startDate: string;
    endDate: string;
    eurRate: number;
    summary: {
        total_downtime: number;
        failure_count: number;
        pm_count: number;
        total_material_cost: number;
        repair_minutes: number;
    };
    downtimeByMachine: { machine: string; downtime: number; failures: number }[];
    costByMachine: { machine: string; pm_cost: number; repair_cost: number; total_cost: number }[];
    errorPareto: { error: string; count: number; downtime: number }[];
    usageByWorkOrder: {
        id: number;
        machine: string;
        work_date: string | null;
        kind: string | null;
        total: number;
        items: { part: string; quantity: number; unit: string }[];
    }[];
    orderRequests: { id: number; part: string; supplier: string | null; quantity: number; machine: string | null; ordered: boolean; created_at: string | null }[];
    performanceIntervals: { task: string; cycle: string; completions: number; avg_interval_days: number | null }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Kiértékelések', href: '/evaluations' }];

const startDate = ref(props.startDate);
const endDate = ref(props.endDate);
const eurRate = ref(props.eurRate);

function applyFilter() {
    router.get('/evaluations', { start_date: startDate.value, end_date: endDate.value, eur_rate: eurRate.value }, { preserveState: true, replace: true });
}

function formatNumber(value: number): string {
    return new Intl.NumberFormat('hu-HU').format(value);
}

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('hu-HU', { style: 'currency', currency: 'HUF', maximumFractionDigits: 0 }).format(value);
}

function formatHours(minutes: number): string {
    return `${(minutes / 60).toLocaleString('hu-HU', { maximumFractionDigits: 1 })} óra`;
}

const chartColors = ['#3b82f6', '#ef4444', '#f59e0b', '#10b981', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316', '#84cc16', '#6366f1'];

const downtimeChartData = computed(() => ({
    labels: props.downtimeByMachine.slice(0, 10).map((d) => d.machine),
    datasets: [{
        label: 'Állásidő (perc)',
        data: props.downtimeByMachine.slice(0, 10).map((d) => d.downtime),
        backgroundColor: '#ef4444',
    }],
}));

const costChartData = computed(() => ({
    labels: props.costByMachine.slice(0, 10).map((d) => d.machine),
    datasets: [
        { label: 'Tervezett karbantartás (PM)', data: props.costByMachine.slice(0, 10).map((d) => d.pm_cost), backgroundColor: '#3b82f6' },
        { label: 'Javítás', data: props.costByMachine.slice(0, 10).map((d) => d.repair_cost), backgroundColor: '#f59e0b' },
    ],
}));

const paretoChartData = computed(() => ({
    labels: props.errorPareto.slice(0, 8).map((d) => d.error),
    datasets: [{
        label: 'Előfordulás',
        data: props.errorPareto.slice(0, 8).map((d) => d.count),
        backgroundColor: chartColors,
    }],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { x: { ticks: { maxRotation: 45, font: { size: 10 } } } },
};

const stackedOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' as const } },
    scales: { x: { stacked: true, ticks: { maxRotation: 45, font: { size: 10 } } }, y: { stacked: true } },
};
</script>

<template>
    <Head title="Kiértékelések" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">Kiértékelések</h1>

            <!-- Időszak-szűrő -->
            <form class="flex flex-wrap items-end gap-3 rounded-lg border p-4" @submit.prevent="applyFilter">
                <div>
                    <Label>Időszak kezdete</Label>
                    <Input v-model="startDate" type="date" class="mt-1" />
                </div>
                <div>
                    <Label>Időszak vége</Label>
                    <Input v-model="endDate" type="date" class="mt-1" />
                </div>
                <div>
                    <Label>EUR árfolyam (HUF)</Label>
                    <Input v-model.number="eurRate" type="number" min="1" class="mt-1 w-28" />
                </div>
                <Button type="submit">Kiértékelés</Button>
            </form>

            <!-- Összesítő kártyák -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <div class="rounded-lg border p-4">
                    <p class="text-sm text-muted-foreground">Összes állásidő</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ formatHours(summary.total_downtime) }}</p>
                </div>
                <div class="rounded-lg border p-4">
                    <p class="text-sm text-muted-foreground">Meghibásodások</p>
                    <p class="text-2xl font-bold">{{ summary.failure_count }} db</p>
                </div>
                <div class="rounded-lg border p-4">
                    <p class="text-sm text-muted-foreground">Tervezett karbantartás</p>
                    <p class="text-2xl font-bold">{{ summary.pm_count }} db</p>
                </div>
                <div class="rounded-lg border p-4">
                    <p class="text-sm text-muted-foreground">Javítási munkaidő</p>
                    <p class="text-2xl font-bold">{{ formatHours(summary.repair_minutes) }}</p>
                </div>
                <div class="rounded-lg border p-4">
                    <p class="text-sm text-muted-foreground">Anyagköltség</p>
                    <p class="text-2xl font-bold">{{ formatCurrency(summary.total_material_cost) }}</p>
                </div>
            </div>

            <!-- Diagramok -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Állásidő gépenként (perc)</h2>
                    <div class="h-72">
                        <Bar v-if="downtimeByMachine.length" :data="downtimeChartData" :options="chartOptions" />
                        <p v-else class="py-8 text-center text-sm text-muted-foreground">Nincs adat az időszakra.</p>
                    </div>
                </div>
                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Anyagköltség gépenként (HUF, EUR átszámítva)</h2>
                    <div class="h-72">
                        <Bar v-if="costByMachine.length" :data="costChartData" :options="stackedOptions" />
                        <p v-else class="py-8 text-center text-sm text-muted-foreground">Nincs adat az időszakra.</p>
                    </div>
                </div>
                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Hibatípus-pareto (előfordulás)</h2>
                    <div class="h-72">
                        <Doughnut v-if="errorPareto.length" :data="paretoChartData" :options="{ responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }" />
                        <p v-else class="py-8 text-center text-sm text-muted-foreground">Nincs adat az időszakra.</p>
                    </div>
                </div>
                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Meghibásodási szám gépenként</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b text-left">
                                <tr>
                                    <th class="py-2 font-medium">Gép</th>
                                    <th class="py-2 font-medium text-right">Meghibásodás</th>
                                    <th class="py-2 font-medium text-right">Állásidő</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="row in downtimeByMachine" :key="row.machine">
                                    <td class="py-2">{{ row.machine }}</td>
                                    <td class="py-2 text-right">{{ row.failures }} db</td>
                                    <td class="py-2 text-right">{{ formatHours(row.downtime) }}</td>
                                </tr>
                                <tr v-if="!downtimeByMachine.length">
                                    <td colspan="3" class="py-6 text-center text-muted-foreground">Nincs adat.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Anyagfelhasználás munkalaponként -->
            <div class="rounded-lg border">
                <h2 class="border-b px-4 py-3 font-semibold">Anyagfelhasználás munkalaponként</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-2 font-medium">Dátum</th>
                                <th class="px-4 py-2 font-medium">Munkalap</th>
                                <th class="px-4 py-2 font-medium">Gép</th>
                                <th class="px-4 py-2 font-medium">Jelleg</th>
                                <th class="px-4 py-2 font-medium">Anyagok</th>
                                <th class="px-4 py-2 font-medium text-right">Érték (HUF)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="row in usageByWorkOrder" :key="row.id">
                                <td class="px-4 py-2">{{ row.work_date ? new Date(row.work_date).toLocaleDateString('hu-HU') : '–' }}</td>
                                <td class="px-4 py-2">
                                    <Link :href="`/unplanned-work-orders/${row.id}`" class="text-primary hover:underline">#{{ row.id }}</Link>
                                </td>
                                <td class="px-4 py-2">{{ row.machine }}</td>
                                <td class="px-4 py-2">{{ row.kind }}</td>
                                <td class="px-4 py-2">
                                    <div v-for="(item, i) in row.items" :key="i" class="text-xs">{{ item.part }} ({{ item.quantity }} {{ item.unit }})</div>
                                </td>
                                <td class="px-4 py-2 text-right">{{ formatCurrency(row.total) }}</td>
                            </tr>
                            <tr v-if="!usageByWorkOrder.length">
                                <td colspan="6" class="px-4 py-6 text-center text-muted-foreground">Nincs anyagfelhasználás az időszakban.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Rendelési igények -->
                <div class="rounded-lg border">
                    <h2 class="border-b px-4 py-3 font-semibold">Nyitott rendelési igények (munkalapokról)</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Alkatrész</th>
                                    <th class="px-4 py-2 font-medium">Beszállító</th>
                                    <th class="px-4 py-2 font-medium text-right">Mennyiség</th>
                                    <th class="px-4 py-2 font-medium">Gép</th>
                                    <th class="px-4 py-2 font-medium">Állapot</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="row in orderRequests" :key="row.id">
                                    <td class="px-4 py-2">{{ row.part }}</td>
                                    <td class="px-4 py-2">{{ row.supplier ?? '–' }}</td>
                                    <td class="px-4 py-2 text-right">{{ row.quantity }}</td>
                                    <td class="px-4 py-2 font-mono">{{ row.machine }}</td>
                                    <td class="px-4 py-2">
                                        <span v-if="row.ordered" class="rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">megrendelve</span>
                                        <span v-else class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800 dark:bg-amber-900/30 dark:text-amber-400">rendelésre vár</span>
                                    </td>
                                </tr>
                                <tr v-if="!orderRequests.length">
                                    <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">Nincs nyitott rendelési igény.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Teljesítményciklus-időátlagok -->
                <div class="rounded-lg border">
                    <h2 class="border-b px-4 py-3 font-semibold">Teljesítményciklusú teendők elvégzési időközei</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Teendő</th>
                                    <th class="px-4 py-2 font-medium">Ciklus</th>
                                    <th class="px-4 py-2 font-medium text-right">Elvégzések</th>
                                    <th class="px-4 py-2 font-medium text-right">Átlagos időköz</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="(row, i) in performanceIntervals" :key="i">
                                    <td class="px-4 py-2">{{ row.task }}</td>
                                    <td class="px-4 py-2">{{ row.cycle }}</td>
                                    <td class="px-4 py-2 text-right">{{ row.completions }} db</td>
                                    <td class="px-4 py-2 text-right">{{ row.avg_interval_days ? row.avg_interval_days + ' nap' : '–' }}</td>
                                </tr>
                                <tr v-if="!performanceIntervals.length">
                                    <td colspan="4" class="px-4 py-6 text-center text-muted-foreground">Nincs teljesítményciklusú elvégzés az időszakban.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
