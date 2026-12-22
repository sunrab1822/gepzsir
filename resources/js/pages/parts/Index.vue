<script setup lang="ts">
import Pagination from '@/components/shared/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { FileSpreadsheet, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Part {
    id: number;
    item_number: string;
    name: string;
    category: string | null;
    type: string | null;
    unit: string;
    unit_price: string | null;
    currency: string;
    stock: string;
    on_order_qty: string;
    reorder_level: string | null;
    stock_controlled: boolean;
    storage_location: string | null;
    partner: { name: string } | null;
}

const props = defineProps<{
    parts: {
        data: Part[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string; category?: string };
    categories: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Alkatrészek', href: '/parts' }];

const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? '');

function doSearch() {
    router.get('/parts', { search: search.value || undefined, category: category.value || undefined }, { preserveState: true, replace: true });
}

const importForm = useForm({ file: null as File | null });
const importInput = ref<HTMLInputElement>();

function submitImport() {
    if (!importForm.file) return;
    importForm.post('/parts-import', {
        forceFormData: true,
        onSuccess: () => {
            importForm.reset();
            if (importInput.value) importInput.value.value = '';
        },
    });
}

function destroy(part: Part) {
    if (confirm(`Biztosan törli: ${part.item_number} – ${part.name}?`)) {
        router.delete(`/parts/${part.id}`);
    }
}

function formatNumber(value: string | number | null): string {
    if (value === null) return '–';
    return new Intl.NumberFormat('hu-HU').format(parseFloat(String(value)));
}

function formatPrice(value: string | null, currency: string): string {
    if (!value) return '–';
    return new Intl.NumberFormat('hu-HU', { style: 'currency', currency, maximumFractionDigits: 0 }).format(parseFloat(value));
}
</script>

<template>
    <Head title="Alkatrész-cikktörzs" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Alkatrész-cikktörzs</h1>
                <div class="flex gap-2">
                    <input
                        ref="importInput"
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        class="hidden"
                        @change="(e: Event) => { importForm.file = (e.target as HTMLInputElement).files?.[0] ?? null; submitImport(); }"
                    />
                    <Button variant="outline" :disabled="importForm.processing" @click="importInput?.click()">
                        <FileSpreadsheet class="mr-2 h-4 w-4" />
                        Excel-import
                    </Button>
                    <Button as-child>
                        <Link href="/parts/create">
                            <Plus class="mr-2 h-4 w-4" />
                            Új alkatrész
                        </Link>
                    </Button>
                </div>
            </div>

            <form class="flex max-w-2xl flex-wrap gap-2" @submit.prevent="doSearch">
                <Input v-model="search" placeholder="Keresés cikkszám, megnevezés, kategória alapján..." class="max-w-sm" />
                <select v-model="category" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="doSearch">
                    <option value="">Minden kategória</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
                <Button type="submit" variant="outline">
                    <Search class="h-4 w-4" />
                </Button>
            </form>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Cikkszám</th>
                            <th class="px-4 py-3 font-medium">Megnevezés</th>
                            <th class="px-4 py-3 font-medium">Kategória</th>
                            <th class="px-4 py-3 font-medium">Beszállító</th>
                            <th class="px-4 py-3 font-medium">Egységár</th>
                            <th class="px-4 py-3 font-medium text-right">Készlet</th>
                            <th class="px-4 py-3 font-medium text-right">Rendelés alatt</th>
                            <th class="px-4 py-3 font-medium">Raktárhely</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="part in parts.data" :key="part.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono font-medium">{{ part.item_number }}</td>
                            <td class="px-4 py-3">{{ part.name }}</td>
                            <td class="px-4 py-3">{{ part.category }}</td>
                            <td class="px-4 py-3">{{ part.partner?.name }}</td>
                            <td class="px-4 py-3">{{ formatPrice(part.unit_price, part.currency) }}</td>
                            <td class="px-4 py-3 text-right">
                                <span :class="part.stock_controlled && part.reorder_level && parseFloat(part.stock) < parseFloat(part.reorder_level) ? 'font-semibold text-red-600 dark:text-red-400' : ''">
                                    {{ formatNumber(part.stock) }} {{ part.unit }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">{{ formatNumber(part.on_order_qty) }}</td>
                            <td class="px-4 py-3">{{ part.storage_location }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="icon" as-child>
                                        <Link :href="`/parts/${part.id}/edit`"><Pencil class="h-4 w-4" /></Link>
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(part)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!parts.data.length">
                            <td colspan="9" class="px-4 py-8 text-center text-muted-foreground">Nincs találat.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="parts.links" />

            <details class="rounded-lg border p-3 text-sm text-muted-foreground">
                <summary class="cursor-pointer font-medium text-foreground">Import-formátum súgó</summary>
                <p class="mt-2">
                    Excel (.xlsx) vagy CSV fájl, fejléccel. Oszlopok:
                    <code class="rounded bg-muted px-1">item_number, name, category, type, unit, unit_price, currency, stock, reorder_level, storage_location</code>
                    Az item_number (cikkszám) és name (megnevezés) kötelező. Létező cikkszám esetén a tétel frissül.
                </p>
            </details>
        </div>
    </AppLayout>
</template>
