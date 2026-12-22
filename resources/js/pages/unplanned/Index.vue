<script setup lang="ts">
import Pagination from '@/components/shared/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface WorkOrder {
    id: number;
    type: string;
    work_date: string;
    repair_minutes: number;
    downtime_minutes: number;
    title: string | null;
    maintenance_kind: string | null;
    machine: { id: number; asset_number: string; name: string } | null;
    employee: { name: string } | null;
    error_type: { name: string } | null;
    action_type: { name: string } | null;
}

const props = defineProps<{
    workOrders: {
        data: WorkOrder[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { type?: string; machine?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Munkalapok', href: '/unplanned-work-orders' }];

const machineSearch = ref(props.filters.machine ?? '');
const typeFilter = ref(props.filters.type ?? '');

function doSearch() {
    router.get('/unplanned-work-orders', { machine: machineSearch.value || undefined, type: typeFilter.value || undefined }, { preserveState: true, replace: true });
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('hu-HU');
}

function formatMinutes(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return h > 0 ? `${h} ó ${m > 0 ? m + ' p' : ''}`.trim() : `${m} p`;
}

function typeLabel(type: string): string {
    return type === 'pm' ? 'Tervezett (PM)' : 'Eseti javítás';
}

function destroy(wo: WorkOrder) {
    if (confirm('Biztosan törli a munkalapot? A felhasznált anyagok visszakerülnek a készletre.')) {
        router.delete(`/unplanned-work-orders/${wo.id}`);
    }
}
</script>

<template>
    <Head title="Munkalapok" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Munkalapok</h1>
                <Button as-child>
                    <Link href="/unplanned-work-orders/create">
                        <Plus class="mr-2 h-4 w-4" />
                        Eseti javítás rögzítése
                    </Link>
                </Button>
            </div>

            <form class="flex max-w-xl flex-wrap gap-2" @submit.prevent="doSearch">
                <Input v-model="machineSearch" placeholder="Gép keresése..." class="w-56" />
                <select v-model="typeFilter" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="doSearch">
                    <option value="">Minden típus</option>
                    <option value="unplanned">Eseti javítás</option>
                    <option value="pm">Tervezett (PM)</option>
                </select>
                <Button type="submit" variant="outline" size="icon">
                    <Search class="h-4 w-4" />
                </Button>
            </form>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Dátum</th>
                            <th class="px-4 py-3 font-medium">Gép</th>
                            <th class="px-4 py-3 font-medium">Típus</th>
                            <th class="px-4 py-3 font-medium">Megnevezés / hiba</th>
                            <th class="px-4 py-3 font-medium">Intézkedés</th>
                            <th class="px-4 py-3 font-medium text-right">Javítási idő</th>
                            <th class="px-4 py-3 font-medium text-right">Állásidő</th>
                            <th class="px-4 py-3 font-medium">Végrehajtó</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="wo in workOrders.data" :key="wo.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3">{{ formatDate(wo.work_date) }}</td>
                            <td class="px-4 py-3">
                                <span class="font-mono font-medium">{{ wo.machine?.asset_number }}</span>
                                {{ wo.machine?.name }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded px-1.5 py-0.5 text-xs" :class="wo.type === 'pm' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400'">
                                    {{ typeLabel(wo.type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ wo.title || wo.error_type?.name || '–' }}</td>
                            <td class="px-4 py-3">{{ wo.action_type?.name ?? '–' }}</td>
                            <td class="px-4 py-3 text-right">{{ formatMinutes(wo.repair_minutes) }}</td>
                            <td class="px-4 py-3 text-right">{{ wo.downtime_minutes ? formatMinutes(wo.downtime_minutes) : '–' }}</td>
                            <td class="px-4 py-3">{{ wo.employee?.name ?? '–' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="icon" as-child>
                                        <Link :href="`/unplanned-work-orders/${wo.id}`"><Eye class="h-4 w-4" /></Link>
                                    </Button>
                                    <Button v-if="wo.type === 'unplanned'" variant="ghost" size="icon" @click="destroy(wo)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!workOrders.data.length">
                            <td colspan="9" class="px-4 py-8 text-center text-muted-foreground">Nincs munkalap.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="workOrders.links" />
        </div>
    </AppLayout>
</template>
