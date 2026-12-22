<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Line } from 'vue-chartjs';
import { CategoryScale, Chart as ChartJS, Filler, Legend, LinearScale, LineElement, PointElement, Tooltip } from 'chart.js';
import { AlertTriangle, CalendarClock, Gauge, PackageSearch, Wrench } from 'lucide-vue-next';
import { computed } from 'vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend, Filler);

const props = defineProps<{
    kpis: {
        machine_count: number;
        overdue_count: number;
        today_count: number;
        week_count: number;
        performance_due_count: number;
        reorder_count: number;
        month_failures: number;
        month_downtime: number;
    };
    overdueEntries: {
        id: number;
        date: string;
        planned_minutes: number;
        machine: { asset_number: string; name: string } | null;
        frequency: { code: string; name: string } | null;
        performance_task: { description: string } | null;
    }[];
    upcomingEntries: {
        id: number;
        date: string;
        planned_minutes: number;
        machine: { asset_number: string; name: string } | null;
        frequency: { code: string; name: string } | null;
        performance_task: { description: string } | null;
        employee: { name: string } | null;
    }[];
    monthlyStats: { month: string; failures: number; downtime: number; pm_count: number }[];
    performanceDue: {
        machine: { asset_number: string; name: string };
        task: { id: number; description: string };
        progress_percent: number | null;
        is_due: boolean;
    }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Vezérlőpult', href: '/dashboard' }];

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('hu-HU', { month: '2-digit', day: '2-digit', weekday: 'short' });
}

function formatHours(minutes: number): string {
    return `${(minutes / 60).toLocaleString('hu-HU', { maximumFractionDigits: 1 })} ó`;
}

const monthlyChartData = computed(() => ({
    labels: props.monthlyStats.map((m) => m.month),
    datasets: [
        {
            label: 'Meghibásodások (db)',
            data: props.monthlyStats.map((m) => m.failures),
            borderColor: '#ef4444',
            backgroundColor: 'rgba(239, 68, 68, 0.1)',
            fill: true,
            tension: 0.3,
            yAxisID: 'y',
        },
        {
            label: 'Állásidő (óra)',
            data: props.monthlyStats.map((m) => Math.round(m.downtime / 6) / 10),
            borderColor: '#f59e0b',
            backgroundColor: 'rgba(245, 158, 11, 0.1)',
            fill: true,
            tension: 0.3,
            yAxisID: 'y1',
        },
        {
            label: 'Tervezett karbantartás (db)',
            data: props.monthlyStats.map((m) => m.pm_count),
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            fill: true,
            tension: 0.3,
            yAxisID: 'y',
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' as const } },
    scales: {
        y: { position: 'left' as const, beginAtZero: true },
        y1: { position: 'right' as const, beginAtZero: true, grid: { drawOnChartArea: false } },
    },
};
</script>

<template>
    <Head title="Vezérlőpult" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">Vezérlőpult</h1>

            <!-- KPI kártyák -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <Link href="/planned-maintenance" class="rounded-lg border p-4 transition-colors hover:bg-accent">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Lejárt elvégzetlen</p>
                        <AlertTriangle class="h-4 w-4 text-red-500" />
                    </div>
                    <p class="mt-1 text-3xl font-bold" :class="kpis.overdue_count ? 'text-red-600 dark:text-red-400' : ''">{{ kpis.overdue_count }}</p>
                    <p class="text-xs text-muted-foreground">tétel vár elvégzésre</p>
                </Link>
                <Link href="/scheduling" class="rounded-lg border p-4 transition-colors hover:bg-accent">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Ma / 7 napon belül</p>
                        <CalendarClock class="h-4 w-4 text-blue-500" />
                    </div>
                    <p class="mt-1 text-3xl font-bold">{{ kpis.today_count }} / {{ kpis.week_count }}</p>
                    <p class="text-xs text-muted-foreground">ütemezett karbantartás</p>
                </Link>
                <Link href="/performance-due" class="rounded-lg border p-4 transition-colors hover:bg-accent">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Teljesítmény-esedékes</p>
                        <Gauge class="h-4 w-4 text-amber-500" />
                    </div>
                    <p class="mt-1 text-3xl font-bold" :class="kpis.performance_due_count ? 'text-amber-600 dark:text-amber-400' : ''">{{ kpis.performance_due_count }}</p>
                    <p class="text-xs text-muted-foreground">ciklus alapú teendő</p>
                </Link>
                <Link href="/stock" class="rounded-lg border p-4 transition-colors hover:bg-accent">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Rendelendő alkatrész</p>
                        <PackageSearch class="h-4 w-4 text-orange-500" />
                    </div>
                    <p class="mt-1 text-3xl font-bold" :class="kpis.reorder_count ? 'text-orange-600 dark:text-orange-400' : ''">{{ kpis.reorder_count }}</p>
                    <p class="text-xs text-muted-foreground">a rendelési szint alatt</p>
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <!-- Havi trend -->
                <div class="rounded-lg border p-4 lg:col-span-2">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-semibold">Elmúlt 12 hónap: meghibásodások, állásidő, tervezett karbantartás</h2>
                        <div class="flex items-center gap-3 text-xs text-muted-foreground">
                            <span class="flex items-center gap-1"><Wrench class="h-3 w-3" /> {{ kpis.machine_count }} aktív gép</span>
                            <span>Hónapban: {{ kpis.month_failures }} hiba, {{ formatHours(kpis.month_downtime) }} állásidő</span>
                        </div>
                    </div>
                    <div class="h-64">
                        <Line v-if="monthlyStats.length" :data="monthlyChartData" :options="chartOptions" />
                        <p v-else class="py-12 text-center text-sm text-muted-foreground">Még nincs elegendő adat a grafikonhoz.</p>
                    </div>
                </div>

                <!-- Esedékes teljesítményciklusok -->
                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Teljesítményciklus-figyelő</h2>
                    <div class="flex flex-col gap-2">
                        <div v-for="row in performanceDue" :key="row.task.id" class="rounded-md border px-3 py-2 text-sm">
                            <div class="font-medium">{{ row.machine.asset_number }} – {{ row.machine.name }}</div>
                            <div class="text-xs text-muted-foreground">{{ row.task.description }}</div>
                            <div v-if="row.progress_percent !== null" class="mt-1 flex items-center gap-2">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                                    <div class="h-full rounded-full" :class="row.progress_percent >= 100 ? 'bg-red-500' : 'bg-amber-500'" :style="{ width: Math.min(100, row.progress_percent) + '%' }"></div>
                                </div>
                                <span class="text-xs font-medium">{{ row.progress_percent }}%</span>
                            </div>
                            <p v-else class="mt-1 text-xs text-amber-600 dark:text-amber-400">még nem végezték el / nincs leolvasás</p>
                        </div>
                        <p v-if="!performanceDue.length" class="text-sm text-muted-foreground">Nincs esedékes teljesítményciklusú teendő.</p>
                    </div>
                    <Button variant="outline" size="sm" class="mt-3 w-full" as-child>
                        <Link href="/performance-due">Összes megtekintése</Link>
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Lejárt tételek -->
                <div class="rounded-lg border">
                    <h2 class="border-b px-4 py-3 font-semibold text-red-600 dark:text-red-400">Lejárt elvégzetlen karbantartások</h2>
                    <div class="divide-y">
                        <div v-for="entry in overdueEntries" :key="entry.id" class="flex items-center justify-between px-4 py-2 text-sm">
                            <div>
                                <span class="font-mono font-medium">{{ entry.machine?.asset_number }}</span>
                                {{ entry.machine?.name }}
                                <div class="text-xs text-muted-foreground">
                                    <template v-if="entry.performance_task">{{ entry.performance_task.description }}</template>
                                    <template v-else>{{ entry.frequency?.code }} – {{ entry.frequency?.name }}</template>
                                    · {{ entry.planned_minutes }} perc
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-red-100 px-1.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-400">{{ formatDate(entry.date) }}</span>
                                <Button size="sm" variant="outline" as-child>
                                    <Link :href="`/planned-maintenance/${entry.id}/complete`">Elvégzés</Link>
                                </Button>
                            </div>
                        </div>
                        <p v-if="!overdueEntries.length" class="px-4 py-6 text-center text-sm text-muted-foreground">Nincs lejárt tétel – minden karbantartás határidőben van.</p>
                    </div>
                </div>

                <!-- Következő 7 nap -->
                <div class="rounded-lg border">
                    <h2 class="border-b px-4 py-3 font-semibold">Következő 7 nap ütemezett karbantartásai</h2>
                    <div class="divide-y">
                        <div v-for="entry in upcomingEntries" :key="entry.id" class="flex items-center justify-between px-4 py-2 text-sm">
                            <div>
                                <span class="font-mono font-medium">{{ entry.machine?.asset_number }}</span>
                                {{ entry.machine?.name }}
                                <div class="text-xs text-muted-foreground">
                                    <template v-if="entry.performance_task">{{ entry.performance_task.description }}</template>
                                    <template v-else>{{ entry.frequency?.code }} – {{ entry.frequency?.name }}</template>
                                    · {{ entry.planned_minutes }} perc
                                    <template v-if="entry.employee"> · {{ entry.employee.name }}</template>
                                </div>
                            </div>
                            <span class="text-xs text-muted-foreground capitalize">{{ formatDate(entry.date) }}</span>
                        </div>
                        <p v-if="!upcomingEntries.length" class="px-4 py-6 text-center text-sm text-muted-foreground">Nincs ütemezett karbantartás a következő 7 napban.</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
