<script setup lang="ts">
import Pagination from '@/components/shared/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ClipboardCheck, RotateCcw, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Entry {
    id: number;
    date: string;
    planned_minutes: number;
    source: string;
    status: string;
    machine: { id: number; asset_number: string; name: string } | null;
    frequency: { code: string; name: string } | null;
    performance_task: { description: string } | null;
    employee: { name: string } | null;
    work_order: { id: number } | null;
}

const props = defineProps<{
    entries: {
        data: Entry[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    status: string;
    filters: { machine?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tervezett karbantartás', href: '/planned-maintenance' }];

const machineSearch = ref(props.filters.machine ?? '');
const activeStatus = ref(props.status);

function doSearch() {
    router.get('/planned-maintenance', { machine: machineSearch.value || undefined, status: activeStatus.value }, { preserveState: true, replace: true });
}

function switchStatus(status: string) {
    activeStatus.value = status;
    router.get('/planned-maintenance', { status, machine: machineSearch.value || undefined }, { preserveState: true, replace: true });
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('hu-HU');
}

function isOverdue(date: string): boolean {
    return activeStatus.value === 'open' && new Date(date) < new Date(new Date().toDateString());
}

function reopen(entry: Entry) {
    if (confirm('Biztosan visszanyitja a tételt? A munkalap törlődik, a felhasznált anyagok visszakerülnek a készletre!')) {
        router.post(`/planned-maintenance/${entry.id}/reopen`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Tervezett karbantartás" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">Tervezett karbantartás</h1>

            <div class="flex flex-wrap items-center gap-2">
                <div class="flex gap-1 rounded-lg border p-1">
                    <button
                        class="rounded-md px-3 py-1.5 text-sm font-medium"
                        :class="status === 'open' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent'"
                        @click="switchStatus('open')"
                    >
                        Elvégzendő
                    </button>
                    <button
                        class="rounded-md px-3 py-1.5 text-sm font-medium"
                        :class="status === 'completed' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent'"
                        @click="switchStatus('completed')"
                    >
                        Elvégzett
                    </button>
                </div>
                <form class="flex gap-2" @submit.prevent="doSearch">
                    <Input v-model="machineSearch" placeholder="Gép keresése..." class="w-56" />
                    <Button type="submit" variant="outline" size="icon">
                        <Search class="h-4 w-4" />
                    </Button>
                </form>
            </div>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Dátum</th>
                            <th class="px-4 py-3 font-medium">Gép</th>
                            <th class="px-4 py-3 font-medium">Karbantartás</th>
                            <th class="px-4 py-3 font-medium text-right">Tervezett idő</th>
                            <th class="px-4 py-3 font-medium">Végrehajtó</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="entry in entries.data" :key="entry.id" class="hover:bg-muted/30" :class="isOverdue(entry.date) ? 'bg-red-50 dark:bg-red-950/20' : ''">
                            <td class="px-4 py-3">
                                {{ formatDate(entry.date) }}
                                <span v-if="isOverdue(entry.date)" class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-400">lejárt</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-mono font-medium">{{ entry.machine?.asset_number }}</span>
                                {{ entry.machine?.name }}
                            </td>
                            <td class="px-4 py-3">
                                <template v-if="entry.performance_task">{{ entry.performance_task.description }} <span class="text-xs text-muted-foreground">(teljesítmény)</span></template>
                                <template v-else>{{ entry.frequency?.code }} – {{ entry.frequency?.name }}</template>
                            </td>
                            <td class="px-4 py-3 text-right">{{ entry.planned_minutes }} perc</td>
                            <td class="px-4 py-3">{{ entry.employee?.name ?? '–' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button v-if="status === 'open'" size="sm" as-child>
                                        <Link :href="`/planned-maintenance/${entry.id}/complete`">
                                            <ClipboardCheck class="mr-1 h-3.5 w-3.5" />
                                            Elvégzés
                                        </Link>
                                    </Button>
                                    <template v-else>
                                        <Button size="sm" variant="outline" as-child>
                                            <Link :href="`/unplanned-work-orders/${entry.work_order?.id}`">Munkalap</Link>
                                        </Button>
                                        <Button size="sm" variant="ghost" title="Visszanyitás" @click="reopen(entry)">
                                            <RotateCcw class="h-4 w-4" />
                                        </Button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!entries.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                                {{ status === 'open' ? 'Nincs elvégzendő tervezett karbantartás.' : 'Nincs elvégzett karbantartás.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="entries.links" />
        </div>
    </AppLayout>
</template>
