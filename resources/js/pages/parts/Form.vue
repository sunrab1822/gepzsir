<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Part {
    id: number;
    item_number: string;
    name: string;
    category: string | null;
    type: string | null;
    unit: string;
    unit_price: string | null;
    currency: string;
    partner_id: number | null;
    stock: string;
    on_order_qty: string;
    reorder_level: string | null;
    stock_controlled: boolean;
    not_orderable: boolean;
    storage_location: string | null;
    notes: string | null;
    image: string | null;
}

const props = defineProps<{
    part: Part | null;
    partners: { id: number; name: string }[];
}>();

const isEdit = computed(() => props.part !== null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Alkatrészek', href: '/parts' },
    { title: isEdit.value ? `${props.part!.item_number} – ${props.part!.name}` : 'Új alkatrész', href: '#' },
];

const units = ['db', 'kg', 'g', 'l', 'ml', 'm', 'cm', 'm²', 'csomag', 'tekercs', 'készlet'];

const form = useForm({
    item_number: props.part?.item_number ?? '',
    name: props.part?.name ?? '',
    category: props.part?.category ?? '',
    type: props.part?.type ?? '',
    unit: props.part?.unit ?? 'db',
    unit_price: props.part?.unit_price ?? '',
    currency: props.part?.currency ?? 'HUF',
    partner_id: props.part?.partner_id ?? null,
    stock: props.part?.stock ?? 0,
    reorder_level: props.part?.reorder_level ?? '',
    stock_controlled: props.part?.stock_controlled ?? true,
    not_orderable: props.part?.not_orderable ?? false,
    storage_location: props.part?.storage_location ?? '',
    notes: props.part?.notes ?? '',
    image: null as File | null,
});

function submit() {
    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'PUT' })).post(`/parts/${props.part!.id}`, { forceFormData: true });
    } else {
        form.post('/parts', { forceFormData: true });
    }
}
</script>

<template>
    <Head :title="isEdit ? `Alkatrész: ${part!.item_number}` : 'Új alkatrész'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">{{ isEdit ? `Alkatrész: ${part!.item_number} – ${part!.name}` : 'Új alkatrész felvitele' }}</h1>

            <form class="grid max-w-4xl grid-cols-1 gap-4 md:grid-cols-3" @submit.prevent="submit">
                <div>
                    <Label for="item_number">Cikkszám *</Label>
                    <Input id="item_number" v-model="form.item_number" class="mt-1" />
                    <InputError :message="form.errors.item_number" />
                </div>
                <div class="md:col-span-2">
                    <Label for="name">Megnevezés *</Label>
                    <Input id="name" v-model="form.name" class="mt-1" />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <Label for="category">Kategória</Label>
                    <Input id="category" v-model="form.category" class="mt-1" />
                </div>
                <div>
                    <Label for="type">Típus</Label>
                    <Input id="type" v-model="form.type" class="mt-1" />
                </div>
                <div>
                    <Label for="unit">Mennyiségi egység *</Label>
                    <select id="unit" v-model="form.unit" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                    </select>
                </div>
                <div>
                    <Label for="unit_price">Egységár</Label>
                    <Input id="unit_price" v-model="form.unit_price" type="number" step="0.01" min="0" class="mt-1" />
                </div>
                <div>
                    <Label for="currency">Pénznem *</Label>
                    <select id="currency" v-model="form.currency" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option value="HUF">HUF</option>
                        <option value="EUR">EUR</option>
                    </select>
                </div>
                <div>
                    <Label for="partner_id">Beszállító</Label>
                    <select id="partner_id" v-model="form.partner_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null">–</option>
                        <option v-for="p in partners" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </div>
                <div>
                    <Label for="stock">Jelenlegi készlet</Label>
                    <Input id="stock" v-model="form.stock" type="number" step="0.01" min="0" class="mt-1" />
                </div>
                <div>
                    <Label for="reorder_level">Rendelési szint (minimumkészlet)</Label>
                    <Input id="reorder_level" v-model="form.reorder_level" type="number" step="0.01" min="0" class="mt-1" />
                </div>
                <div>
                    <Label for="storage_location">Raktárhely</Label>
                    <Input id="storage_location" v-model="form.storage_location" class="mt-1" />
                </div>
                <div class="flex items-end gap-4 pb-1">
                    <label class="flex items-center gap-2">
                        <input v-model="form.stock_controlled" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Készletfigyelt</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.not_orderable" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Nem rendelhető</span>
                    </label>
                </div>
                <div>
                    <Label for="image">Kép</Label>
                    <input id="image" type="file" accept="image/*" class="mt-1 text-sm" @change="(e: Event) => (form.image = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                    <img v-if="part?.image" :src="`/storage/${part.image}`" alt="Alkatrész képe" class="mt-2 h-20 rounded-md border object-cover" />
                </div>
                <div class="md:col-span-3">
                    <Label for="notes">Megjegyzés</Label>
                    <textarea id="notes" v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>
                <div class="flex items-center gap-3 md:col-span-3">
                    <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Mentés' : 'Rögzítés' }}</Button>
                    <Button variant="outline" as-child>
                        <Link href="/parts">Vissza a listához</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
