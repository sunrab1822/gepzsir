<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarPlus, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface DueRow {
    task: {
        id: number;
        description: string;
        norm_minutes: number;
        last_done_at: string | null;
        last_done_counter: number | null;
    };
    machine: {
        id: number;
        asset_number: string;
        name: string;
        performance_alert_percent: number;
    };
    current_counter: number | null;
    progress_percent: number | null;
    due_by_counter: boolean;
    due_by_time: boolean;
    reading_stale: boolean;
    last_reading_date: string | null;
    is_due: boolean;
    never_done: boolean;
}

defineProps<{
    dueList: DueRow[];
    today: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Teljesítményciklus-esedékesség', href: '/performance-due' }];

function formatDate(date: string | null): string {
    return date ? new Date(date).toLocaleDateString('hu-HU') : '–';
}

function formatNumber(value: number | null): string {
    if (value === null) return '–';
    return new Intl.NumberFormat('hu-HU', { maximumFractionDigits: 1 }).format(value);
}

// beütemezés
const schedulingRow = ref<DueRow | null>(null);
const scheduleForm = useForm({ date: '' });

function startSchedule(row: DueRow) {
    schedulingRow.value = row;
    scheduleForm.date = new Date().toISOString().slice(0, 10);
}

function submitSchedule() {
    if (!schedulingRow.value) return;
    scheduleForm.post(`/performance-due/${schedulingRow.value.task.id}/schedule`, {
        preserveScroll: true,
        onSuccess: () => (schedulingRow.value = null),
    });
}

function refresh() {
    router.reload({ preserveScroll: true });
}
</script>

<template>
    <Head title="Teljesítményciklus-esedékesség" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Teljesítményciklus-esedékesség</h1>
                <Button variant="outline" @click="refresh">Frissítés</Button>
            </div>

            <p class="text-sm text-muted-foreground">
                A lista a teljesítmény alapján esedékessé váló (vagy ahhoz közeli) teendőket mutatja, valamint azokat, amelyekhez a számláló-leolvasás elavult (30 napnál régebbi). A teendő közvetlenül beütemezhető egy napra.
            </p>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Gép</th>
                            <th class="px-4 py-3 font-medium">Teendő</th>
                            <th class="px-4 py-3 font-medium">Ciklus telítettsége</th>
                            <th class="px-4 py-3 font-medium text-right">Aktuális számláló</th>
                            <th class="px-4 py-3 font-medium">Utoljára elvégezve</th>
                            <th class="px-4 py-3 font-medium">Állapot</th>
                            <th class="px-4 py-3 font-medium text-right">Művelet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="row in dueList" :key="row.task.id" class="hover:bg-muted/30" :class="row.is_due ? 'bg-red-50 dark:bg-red-950/20' : ''">
                            <td class="px-4 py-3">
                                <span class="font-mono font-medium">{{ row.machine.asset_number }}</span>
                                {{ row.machine.name }}
                            </td>
                            <td class="px-4 py-3">
                                {{ row.task.description }}
                                <span class="text-xs text-muted-foreground">({{ row.task.norm_minutes }} perc)</span>
                            </td>
                            <td class="px-4 py-3">
                                <template v-if="row.progress_percent !== null">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-muted">
                                            <div
                                                class="h-full rounded-full"
                                                :class="row.progress_percent >= 100 ? 'bg-red-500' : row.progress_percent >= row.machine.performance_alert_percent ? 'bg-amber-500' : 'bg-green-500'"
                                                :style="{ width: Math.min(100, row.progress_percent) + '%' }"
                                            ></div>
                                        </div>
                                        <span class="text-xs font-medium">{{ row.progress_percent }}%</span>
                                    </div>
                                </template>
                                <span v-else class="text-muted-foreground">nincs adat</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ formatNumber(row.current_counter) }}
                                <div v-if="row.reading_stale" class="text-xs text-amber-600 dark:text-amber-400">
                                    elavult leolvasás ({{ formatDate(row.last_reading_date) }})
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <template v-if="row.never_done"><span class="text-amber-600 dark:text-amber-400">még sosem</span></template>
                                <template v-else>
                                    {{ formatDate(row.task.last_done_at) }}
                                    <div v-if="row.task.last_done_counter !== null" class="text-xs text-muted-foreground">{{ formatNumber(row.task.last_done_counter) }} állásnál</div>
                                </template>
                            </td>
                            <td class="px-4 py-3">
                                <span v-if="row.due_by_counter" class="mr-1 rounded bg-red-100 px-1.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-400">ciklus esedékes</span>
                                <span v-if="row.due_by_time" class="mr-1 rounded bg-red-100 px-1.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-400">időciklus esedékes</span>
                                <span v-if="!row.is_due && row.reading_stale" class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-700 dark:bg-amber-900/40 dark:text-amber-400">leolvasás szükséges</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button size="sm" variant="outline" @click="startSchedule(row)">
                                    <CalendarPlus class="mr-1 h-3.5 w-3.5" />
                                    Beütemezés
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="!dueList.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">
                                Nincs esedékes teljesítményciklusú teendő – minden karbantartás rendben van.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Beütemezés dialógus -->
        <div v-if="schedulingRow" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="schedulingRow = null">
            <form class="w-full max-w-sm rounded-lg border bg-background p-6 shadow-lg" @submit.prevent="submitSchedule">
                <div class="mb-3 flex items-start justify-between">
                    <h3 class="font-semibold">Teendő beütemezése</h3>
                    <button type="button" class="text-muted-foreground" @click="schedulingRow = null"><X class="h-4 w-4" /></button>
                </div>
                <p class="mb-4 text-sm text-muted-foreground">
                    {{ schedulingRow.machine.asset_number }} – {{ schedulingRow.machine.name }}<br />
                    {{ schedulingRow.task.description }} ({{ schedulingRow.task.norm_minutes }} perc)
                </p>
                <Label>Dátum *</Label>
                <Input v-model="scheduleForm.date" type="date" required class="mt-1" />
                <div class="mt-4 flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="schedulingRow = null">Mégse</Button>
                    <Button type="submit" :disabled="scheduleForm.processing">Beütemezés</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
