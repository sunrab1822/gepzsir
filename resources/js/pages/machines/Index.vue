<script setup lang="ts">
import Pagination from '@/components/shared/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { FileSpreadsheet, Plus, Printer, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Machine {
    id: number;
    asset_number: string;
    name: string;
    type: string | null;
    manufacturer: string | null;
    plant: string | null;
    plant_unit: string | null;
    cost_center: string | null;
    maintenance_planned: boolean;
    error_group?: { name: string } | null;
}

interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
}

const props = defineProps<{
    machines: Paginated<Machine>;
    filters: { search?: string; plant?: string; plant_unit?: string; cost_center?: string };
    plants: string[];
    plantUnits: string[];
    costCenters: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Gépek', href: '/machines' }];

const search = ref(props.filters.search ?? '');
const plant = ref(props.filters.plant ?? '');
const plantUnit = ref(props.filters.plant_unit ?? '');
const costCenter = ref(props.filters.cost_center ?? '');

function applyFilters() {
    router.get(
        '/machines',
        {
            search: search.value || undefined,
            plant: plant.value || undefined,
            plant_unit: plantUnit.value || undefined,
            cost_center: costCenter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

const importForm = useForm({ file: null as File | null });
const importInput = ref<HTMLInputElement>();

function submitImport() {
    if (!importForm.file) return;
    importForm.post('/machines-import', {
        forceFormData: true,
        onSuccess: () => {
            importForm.reset();
            if (importInput.value) importInput.value.value = '';
        },
    });
}
</script>

<template>
    <Head title="Gépek" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Gépnyilvántartás</h1>
                <div class="flex items-center gap-2">
                    <input
                        ref="importInput"
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        class="hidden"
                        @change="(e: Event) => { importForm.file = (e.target as HTMLInputElement).files?.[0] ?? null; submitImport(); }"
                    />
                    <Button variant="outline" :disabled="importForm.processing" @click="importInput?.click()">
                        <FileSpreadsheet class="mr-2 h-4 w-4" />
                        Import (Excel/CSV)
                    </Button>
                    <Button as-child>
                        <Link href="/machines/create">
                            <Plus class="mr-2 h-4 w-4" />
                            Új gép
                        </Link>
                    </Button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Search class="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Keresés leltári szám, név, típus..."
                        class="w-72 pl-8"
                        @keyup.enter="applyFilters"
                    />
                </div>
                <select v-model="plant" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="applyFilters">
                    <option value="">Összes üzem</option>
                    <option v-for="p in plants" :key="p" :value="p">{{ p }}</option>
                </select>
                <select v-model="plantUnit" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="applyFilters">
                    <option value="">Összes üzemegység</option>
                    <option v-for="u in plantUnits" :key="u" :value="u">{{ u }}</option>
                </select>
                <select v-model="costCenter" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="applyFilters">
                    <option value="">Összes költséghely</option>
                    <option v-for="c in costCenters" :key="c" :value="c">{{ c }}</option>
                </select>
                <Button variant="secondary" @click="applyFilters">Szűrés</Button>
            </div>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Leltári szám</th>
                            <th class="px-4 py-3 font-medium">Megnevezés</th>
                            <th class="px-4 py-3 font-medium">Típus</th>
                            <th class="px-4 py-3 font-medium">Gyártó</th>
                            <th class="px-4 py-3 font-medium">Üzem</th>
                            <th class="px-4 py-3 font-medium">Költséghely</th>
                            <th class="px-4 py-3 font-medium">Hibacsoport</th>
                            <th class="px-4 py-3 font-medium text-center">Tervezett?</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="machine in machines.data" :key="machine.id" class="hover:bg-muted/30">
                            <td class="px-4 py-2 font-mono font-medium">
                                <Link :href="`/machines/${machine.id}/edit`" class="text-primary hover:underline">
                                    {{ machine.asset_number }}
                                </Link>
                            </td>
                            <td class="px-4 py-2">{{ machine.name }}</td>
                            <td class="px-4 py-2">{{ machine.type }}</td>
                            <td class="px-4 py-2">{{ machine.manufacturer }}</td>
                            <td class="px-4 py-2">{{ machine.plant }}</td>
                            <td class="px-4 py-2">{{ machine.cost_center }}</td>
                            <td class="px-4 py-2">{{ machine.error_group?.name }}</td>
                            <td class="px-4 py-2 text-center">
                                <span v-if="machine.maintenance_planned" class="text-green-600">✓</span>
                                <span v-else class="text-muted-foreground">–</span>
                            </td>
                            <td class="px-4 py-2 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" as-child>
                                        <Link :href="`/machines/${machine.id}/worksheet`" title="Munkalap nyomtatása">
                                            <Printer class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                    <Button variant="ghost" size="sm" as-child>
                                        <Link :href="`/machines/${machine.id}/edit`">Szerkesztés</Link>
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="machines.data.length === 0">
                            <td colspan="9" class="px-4 py-8 text-center text-muted-foreground">
                                Nincs a szűrésnek megfelelő gép. Hozzon létre újat az "Új gép" gombbal vagy importáljon Excelből.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between">
                <p class="text-sm text-muted-foreground">Összesen: {{ machines.total }} gép</p>
                <Pagination :links="machines.links" />
            </div>

            <details class="rounded-lg border p-3 text-sm text-muted-foreground">
                <summary class="cursor-pointer font-medium text-foreground">Import-formátum súgó</summary>
                <p class="mt-2">
                    Excel (.xlsx) vagy CSV fájl, fejléccel. Oszlopok:
                    <code class="rounded bg-muted px-1">asset_number, name, type, manufacturer, serial_number, production_year, plant, plant_unit, cost_center, warranty</code>
                    Az asset_number (leltári szám) és name (megnevezés) kötelező. A már létező leltári számok kihagyásra kerülnek.
                </p>
            </details>
        </div>
    </AppLayout>
</template>
