<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Employee {
    id: number;
    name: string;
    title: string | null;
    group_name: string | null;
    position: string | null;
    specialization_id: number | null;
    is_lead: boolean;
    hired_at: string | null;
    work_phone: string | null;
    work_email: string | null;
    address: string | null;
    phone: string | null;
    email: string | null;
    notes: string | null;
    active: boolean;
}

const props = defineProps<{
    employee: Employee | null;
    specializations: { id: number; name: string }[];
}>();

const isEdit = computed(() => props.employee !== null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Alkalmazottak', href: '/employees' },
    { title: isEdit.value ? props.employee!.name : 'Új alkalmazott', href: '#' },
];

const form = useForm({
    name: props.employee?.name ?? '',
    title: props.employee?.title ?? '',
    group_name: props.employee?.group_name ?? '',
    position: props.employee?.position ?? '',
    specialization_id: props.employee?.specialization_id ?? null,
    is_lead: props.employee?.is_lead ?? false,
    hired_at: props.employee?.hired_at ?? '',
    work_phone: props.employee?.work_phone ?? '',
    work_email: props.employee?.work_email ?? '',
    address: props.employee?.address ?? '',
    phone: props.employee?.phone ?? '',
    email: props.employee?.email ?? '',
    notes: props.employee?.notes ?? '',
    active: props.employee?.active ?? true,
});

function submit() {
    if (isEdit.value) {
        form.put(`/employees/${props.employee!.id}`);
    } else {
        form.post('/employees');
    }
}
</script>

<template>
    <Head :title="isEdit ? `Alkalmazott: ${employee!.name}` : 'Új alkalmazott'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">{{ isEdit ? `Alkalmazott: ${employee!.name}` : 'Új alkalmazott felvitele' }}</h1>

            <form class="grid max-w-4xl grid-cols-1 gap-4 md:grid-cols-3" @submit.prevent="submit">
                <div>
                    <Label for="name">Név *</Label>
                    <Input id="name" v-model="form.name" class="mt-1" />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <Label for="title">Titulus</Label>
                    <Input id="title" v-model="form.title" placeholder="pl. dr." class="mt-1" />
                </div>
                <div>
                    <Label for="position">Beosztás</Label>
                    <Input id="position" v-model="form.position" class="mt-1" />
                </div>
                <div>
                    <Label for="group_name">Csoport</Label>
                    <Input id="group_name" v-model="form.group_name" class="mt-1" />
                </div>
                <div>
                    <Label for="specialization_id">Szakirány</Label>
                    <select id="specialization_id" v-model="form.specialization_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null">–</option>
                        <option v-for="s in specializations" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>
                <div>
                    <Label for="hired_at">Belépés dátuma</Label>
                    <Input id="hired_at" v-model="form.hired_at" type="date" class="mt-1" />
                </div>
                <div>
                    <Label for="work_phone">Munkahelyi telefon</Label>
                    <Input id="work_phone" v-model="form.work_phone" class="mt-1" />
                </div>
                <div>
                    <Label for="work_email">Munkahelyi e-mail</Label>
                    <Input id="work_email" v-model="form.work_email" type="email" class="mt-1" />
                    <InputError :message="form.errors.work_email" />
                </div>
                <div class="flex items-end gap-4 pb-1">
                    <label class="flex items-center gap-2">
                        <input v-model="form.is_lead" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Csoportvezető</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.active" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Aktív</span>
                    </label>
                </div>
                <div>
                    <Label for="address">Lakcím</Label>
                    <Input id="address" v-model="form.address" class="mt-1" />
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
                <div class="md:col-span-3">
                    <Label for="notes">Megjegyzés</Label>
                    <textarea id="notes" v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>
                <div class="flex items-center gap-3 md:col-span-3">
                    <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Mentés' : 'Rögzítés' }}</Button>
                    <Button variant="outline" as-child>
                        <Link href="/employees">Vissza a listához</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
