<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Partner {
    id: number;
    name: string;
    tax_number: string | null;
    zip: string | null;
    city: string | null;
    address: string | null;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    website: string | null;
    is_supplier: boolean;
    is_external_maintainer: boolean;
    notes: string | null;
}

const props = defineProps<{ partner: Partner | null }>();

const isEdit = computed(() => props.partner !== null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Partnerek', href: '/partners' },
    { title: isEdit.value ? props.partner!.name : 'Új partner', href: '#' },
];

const form = useForm({
    name: props.partner?.name ?? '',
    tax_number: props.partner?.tax_number ?? '',
    zip: props.partner?.zip ?? '',
    city: props.partner?.city ?? '',
    address: props.partner?.address ?? '',
    contact_person: props.partner?.contact_person ?? '',
    phone: props.partner?.phone ?? '',
    email: props.partner?.email ?? '',
    website: props.partner?.website ?? '',
    is_supplier: props.partner?.is_supplier ?? true,
    is_external_maintainer: props.partner?.is_external_maintainer ?? false,
    notes: props.partner?.notes ?? '',
});

function submit() {
    if (isEdit.value) {
        form.put(`/partners/${props.partner!.id}`);
    } else {
        form.post('/partners');
    }
}
</script>

<template>
    <Head :title="isEdit ? `Partner: ${partner!.name}` : 'Új partner'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">{{ isEdit ? `Partner: ${partner!.name}` : 'Új partner felvitele' }}</h1>

            <form class="grid max-w-4xl grid-cols-1 gap-4 md:grid-cols-3" @submit.prevent="submit">
                <div class="md:col-span-2">
                    <Label for="name">Név *</Label>
                    <Input id="name" v-model="form.name" class="mt-1" />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <Label for="tax_number">Adószám</Label>
                    <Input id="tax_number" v-model="form.tax_number" class="mt-1" />
                </div>
                <div>
                    <Label for="zip">Irányítószám</Label>
                    <Input id="zip" v-model="form.zip" class="mt-1" />
                </div>
                <div>
                    <Label for="city">Város</Label>
                    <Input id="city" v-model="form.city" class="mt-1" />
                </div>
                <div>
                    <Label for="address">Cím</Label>
                    <Input id="address" v-model="form.address" class="mt-1" />
                </div>
                <div>
                    <Label for="contact_person">Kapcsolattartó</Label>
                    <Input id="contact_person" v-model="form.contact_person" class="mt-1" />
                </div>
                <div>
                    <Label for="phone">Telefon</Label>
                    <Input id="phone" v-model="form.phone" class="mt-1" />
                </div>
                <div>
                    <Label for="email">E-mail</Label>
                    <Input id="email" v-model="form.email" type="email" class="mt-1" />
                    <InputError :message="form.errors.email" />
                </div>
                <div>
                    <Label for="website">Weboldal</Label>
                    <Input id="website" v-model="form.website" class="mt-1" />
                </div>
                <div class="flex items-end gap-4 pb-1 md:col-span-2">
                    <label class="flex items-center gap-2">
                        <input v-model="form.is_supplier" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Beszállító</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.is_external_maintainer" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Külső karbantartó</span>
                    </label>
                </div>
                <div class="md:col-span-3">
                    <Label for="notes">Megjegyzés</Label>
                    <textarea id="notes" v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>
                <div class="flex items-center gap-3 md:col-span-3">
                    <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Mentés' : 'Rögzítés' }}</Button>
                    <Button variant="outline" as-child>
                        <Link href="/partners">Vissza a listához</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
