<script setup lang="ts">
import Pagination from '@/components/shared/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Employee {
    id: number;
    name: string;
    title: string | null;
    group_name: string | null;
    position: string | null;
    is_lead: boolean;
    work_phone: string | null;
    work_email: string | null;
    active: boolean;
    specialization: { name: string } | null;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Alkalmazottak', href: '/employees' }];

const props = defineProps<{
    employees: {
        data: Employee[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');

function doSearch() {
    router.get('/employees', { search: search.value || undefined }, { preserveState: true, replace: true });
}

function destroy(employee: Employee) {
    if (confirm(`Biztosan törli: ${employee.name}?`)) {
        router.delete(`/employees/${employee.id}`);
    }
}
</script>

<template>
    <Head title="Alkalmazottak" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Alkalmazottak</h1>
                <Button as-child>
                    <Link href="/employees/create">
                        <Plus class="mr-2 h-4 w-4" />
                        Új alkalmazott
                    </Link>
                </Button>
            </div>

            <form class="flex max-w-md gap-2" @submit.prevent="doSearch">
                <Input v-model="search" placeholder="Keresés név, beosztás vagy csoport alapján..." />
                <Button type="submit" variant="outline">
                    <Search class="h-4 w-4" />
                </Button>
            </form>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Név</th>
                            <th class="px-4 py-3 font-medium">Beosztás</th>
                            <th class="px-4 py-3 font-medium">Csoport</th>
                            <th class="px-4 py-3 font-medium">Szakirány</th>
                            <th class="px-4 py-3 font-medium">Munkahelyi elérhetőség</th>
                            <th class="px-4 py-3 font-medium">Státusz</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="employee in employees.data" :key="employee.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-medium">
                                {{ employee.title ? employee.title + ' ' : '' }}{{ employee.name }}
                                <span v-if="employee.is_lead" class="ml-1 rounded bg-primary/10 px-1.5 py-0.5 text-xs text-primary">csoportvezető</span>
                            </td>
                            <td class="px-4 py-3">{{ employee.position }}</td>
                            <td class="px-4 py-3">{{ employee.group_name }}</td>
                            <td class="px-4 py-3">{{ employee.specialization?.name }}</td>
                            <td class="px-4 py-3">
                                <div>{{ employee.work_phone }}</div>
                                <div class="text-xs text-muted-foreground">{{ employee.work_email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="employee.active ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'">
                                    {{ employee.active ? 'Aktív' : 'Inaktív' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="icon" as-child>
                                        <Link :href="`/employees/${employee.id}/edit`"><Pencil class="h-4 w-4" /></Link>
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(employee)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!employees.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Nincs találat.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="employees.links" />
        </div>
    </AppLayout>
</template>
