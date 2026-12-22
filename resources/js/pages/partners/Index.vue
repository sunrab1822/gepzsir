<script setup lang="ts">
import Pagination from '@/components/shared/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Partner {
    id: number;
    name: string;
    city: string | null;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    is_supplier: boolean;
    is_external_maintainer: boolean;
}

const props = defineProps<{
    partners: {
        data: Partner[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Partnerek', href: '/partners' }];

const search = ref(props.filters.search ?? '');

function doSearch() {
    router.get('/partners', { search: search.value || undefined }, { preserveState: true, replace: true });
}

function destroy(partner: Partner) {
    if (confirm(`Biztosan törli: ${partner.name}?`)) {
        router.delete(`/partners/${partner.id}`);
    }
}
</script>

<template>
    <Head title="Partnerek" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Partnerek</h1>
                <Button as-child>
                    <Link href="/partners/create">
                        <Plus class="mr-2 h-4 w-4" />
                        Új partner
                    </Link>
                </Button>
            </div>

            <form class="flex max-w-md gap-2" @submit.prevent="doSearch">
                <Input v-model="search" placeholder="Keresés név, város vagy kapcsolattartó alapján..." />
                <Button type="submit" variant="outline">
                    <Search class="h-4 w-4" />
                </Button>
            </form>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Név</th>
                            <th class="px-4 py-3 font-medium">Város</th>
                            <th class="px-4 py-3 font-medium">Kapcsolattartó</th>
                            <th class="px-4 py-3 font-medium">Telefon</th>
                            <th class="px-4 py-3 font-medium">E-mail</th>
                            <th class="px-4 py-3 font-medium">Típus</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="partner in partners.data" :key="partner.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-medium">{{ partner.name }}</td>
                            <td class="px-4 py-3">{{ partner.city }}</td>
                            <td class="px-4 py-3">{{ partner.contact_person }}</td>
                            <td class="px-4 py-3">{{ partner.phone }}</td>
                            <td class="px-4 py-3">{{ partner.email }}</td>
                            <td class="px-4 py-3">
                                <span v-if="partner.is_supplier" class="mr-1 rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">beszállító</span>
                                <span v-if="partner.is_external_maintainer" class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800 dark:bg-amber-900/30 dark:text-amber-400">külső karbantartó</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="icon" as-child>
                                        <Link :href="`/partners/${partner.id}/edit`"><Pencil class="h-4 w-4" /></Link>
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(partner)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!partners.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Nincs találat.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="partners.links" />
        </div>
    </AppLayout>
</template>
