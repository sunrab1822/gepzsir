<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps<{
    workOrder: {
        id: number;
        type: string;
        work_date: string;
        repair_minutes: number;
        downtime_minutes: number;
        title: string | null;
        description: string | null;
        notes: string | null;
        maintenance_kind: string | null;
        hours_counter: string | null;
        pieces_counter: string | null;
        machine: { id: number; asset_number: string; name: string } | null;
        employee: { name: string } | null;
        partner: { name: string } | null;
        error_type: { code: string; name: string } | null;
        action_type: { name: string } | null;
        frequency: { code: string; name: string } | null;
        performance_task: { description: string; performance_cycle: { value: number; unit: string } } | null;
        user: { name: string } | null;
        created_at: string;
        parts: {
            id: number;
            quantity: string;
            usage_type: string;
            ordered: boolean;
            received: boolean;
            part: { item_number: string; name: string; unit: string } | null;
        }[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Munkalapok', href: '/unplanned-work-orders' },
    { title: `#${props.workOrder.id} munkalap`, href: '#' },
];

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('hu-HU');
}

function formatMinutes(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return h > 0 ? `${h} ó ${m > 0 ? m + ' p' : ''}`.trim() : `${m} perc`;
}
</script>

<template>
    <Head :title="`#${workOrder.id} munkalap`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">
                    #{{ workOrder.id }} munkalap
                    <span class="ml-2 rounded px-2 py-0.5 align-middle text-sm font-medium" :class="workOrder.type === 'pm' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400'">
                        {{ workOrder.type === 'pm' ? 'Tervezett karbantartás' : 'Eseti javítás' }}
                    </span>
                </h1>
                <Button variant="outline" as-child>
                    <Link href="/unplanned-work-orders">← Vissza a listához</Link>
                </Button>
            </div>

            <div class="grid max-w-4xl grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Alapadatok</h2>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <dt class="text-muted-foreground">Gép</dt>
                        <dd><span class="font-mono font-medium">{{ workOrder.machine?.asset_number }}</span> {{ workOrder.machine?.name }}</dd>
                        <dt class="text-muted-foreground">Dátum</dt>
                        <dd>{{ formatDate(workOrder.work_date) }}</dd>
                        <dt class="text-muted-foreground">Munka jellege</dt>
                        <dd>
                            <template v-if="workOrder.performance_task">{{ workOrder.performance_task.description }}</template>
                            <template v-else-if="workOrder.frequency">{{ workOrder.frequency.code }} – {{ workOrder.frequency.name }}</template>
                            <template v-else>{{ workOrder.maintenance_kind ?? '–' }}</template>
                        </dd>
                        <dt class="text-muted-foreground">Megnevezés</dt>
                        <dd>{{ workOrder.title ?? '–' }}</dd>
                        <dt class="text-muted-foreground">Végrehajtó</dt>
                        <dd>{{ workOrder.employee?.name ?? workOrder.partner?.name ?? '–' }}{{ workOrder.partner ? ' (külső)' : '' }}</dd>
                        <dt class="text-muted-foreground">Javítási idő</dt>
                        <dd>{{ formatMinutes(workOrder.repair_minutes) }}</dd>
                        <dt class="text-muted-foreground">Állásidő</dt>
                        <dd>{{ workOrder.downtime_minutes ? formatMinutes(workOrder.downtime_minutes) : '–' }}</dd>
                        <dt class="text-muted-foreground">Üzemóra-állás</dt>
                        <dd>{{ workOrder.hours_counter ?? '–' }}</dd>
                        <dt class="text-muted-foreground">Darabszámláló</dt>
                        <dd>{{ workOrder.pieces_counter ?? '–' }}</dd>
                        <dt class="text-muted-foreground">Rögzítette</dt>
                        <dd>{{ workOrder.user?.name ?? '–' }}</dd>
                    </dl>
                </div>

                <div class="rounded-lg border p-4">
                    <h2 class="mb-3 font-semibold">Hiba és intézkedés</h2>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <dt class="text-muted-foreground">Hiba típusa</dt>
                        <dd>{{ workOrder.error_type ? `${workOrder.error_type.code} – ${workOrder.error_type.name}` : '–' }}</dd>
                        <dt class="text-muted-foreground">Intézkedés</dt>
                        <dd>{{ workOrder.action_type?.name ?? '–' }}</dd>
                    </dl>
                    <div class="mt-3 text-sm">
                        <p class="text-muted-foreground">Leírás</p>
                        <p class="mt-1 whitespace-pre-wrap">{{ workOrder.description || '–' }}</p>
                    </div>
                    <div v-if="workOrder.notes" class="mt-3 text-sm">
                        <p class="text-muted-foreground">Megjegyzés</p>
                        <p class="mt-1 whitespace-pre-wrap">{{ workOrder.notes }}</p>
                    </div>
                </div>
            </div>

            <div class="max-w-4xl rounded-lg border p-4">
                <h2 class="mb-3 font-semibold">Felhasznált / rendelendő anyagok</h2>
                <table v-if="workOrder.parts.length" class="w-full text-sm">
                    <thead class="border-b text-left">
                        <tr>
                            <th class="py-2 font-medium">Cikkszám</th>
                            <th class="py-2 font-medium">Megnevezés</th>
                            <th class="py-2 font-medium text-right">Mennyiség</th>
                            <th class="py-2 font-medium">Típus</th>
                            <th class="py-2 font-medium">Állapot</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="p in workOrder.parts" :key="p.id">
                            <td class="py-2 font-mono">{{ p.part?.item_number }}</td>
                            <td class="py-2">{{ p.part?.name }}</td>
                            <td class="py-2 text-right">{{ parseFloat(p.quantity) }} {{ p.part?.unit }}</td>
                            <td class="py-2">{{ p.usage_type === 'used' ? 'felhasznált' : 'rendelendő' }}</td>
                            <td class="py-2">
                                <template v-if="p.usage_type === 'to_order'">
                                    <span v-if="p.received" class="rounded bg-green-100 px-1.5 py-0.5 text-xs text-green-800 dark:bg-green-900/30 dark:text-green-400">beérkezett</span>
                                    <span v-else-if="p.ordered" class="rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">megrendelve</span>
                                    <span v-else class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800 dark:bg-amber-900/30 dark:text-amber-400">rendelésre vár</span>
                                </template>
                                <template v-else>–</template>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="text-sm text-muted-foreground">Nincs anyagtétel.</p>
            </div>
        </div>
    </AppLayout>
</template>
