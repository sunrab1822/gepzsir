<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    machines: { id: number; asset_number: string; name: string; error_group_id: number | null }[];
    employees: { id: number; name: string }[];
    externalMaintainers: { id: number; name: string }[];
    actionTypes: { id: number; name: string }[];
    errorTypes: { id: number; error_group_id: number | null; code: string; name: string }[];
    parts: { id: number; item_number: string; name: string; unit: string; stock: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Munkalapok', href: '/unplanned-work-orders' },
    { title: 'Eseti javítás rögzítése', href: '#' },
];

interface PartRow {
    part_id: number | null;
    quantity: number;
    usage_type: 'used' | 'to_order';
}

const form = useForm({
    machine_id: null as number | null,
    work_date: new Date().toISOString().slice(0, 10),
    employee_id: null as number | null,
    partner_id: null as number | null,
    repair_minutes: 30,
    downtime_minutes: null as number | null,
    error_type_id: null as number | null,
    action_type_id: null as number | null,
    title: '',
    description: '',
    notes: '',
    hours_counter: null as number | null,
    pieces_counter: null as number | null,
    parts: [] as PartRow[],
});

const errorTypesForMachine = computed(() => {
    if (!form.machine_id) return props.errorTypes;
    const machine = props.machines.find((m) => m.id === form.machine_id);
    if (!machine?.error_group_id) return props.errorTypes;
    const filtered = props.errorTypes.filter((e) => !e.error_group_id || e.error_group_id === machine.error_group_id);
    return filtered.length ? filtered : props.errorTypes;
});

const showCustomError = ref(false);
watch(errorTypesForMachine, () => {
    if (form.error_type_id && !errorTypesForMachine.value.some((e) => e.id === form.error_type_id)) {
        form.error_type_id = null;
    }
});

function addPart() {
    form.parts.push({ part_id: null, quantity: 1, usage_type: 'used' });
}

function removePart(index: number) {
    form.parts.splice(index, 1);
}

function partStock(partId: number | null): string {
    if (!partId) return '';
    const part = props.parts.find((p) => p.id === partId);
    return part ? `készlet: ${parseFloat(part.stock)} ${part.unit}` : '';
}

function submit() {
    form.transform((data) => ({
        ...data,
        downtime_minutes: data.downtime_minutes || null,
        hours_counter: data.hours_counter || null,
        pieces_counter: data.pieces_counter || null,
    })).post('/unplanned-work-orders');
}
</script>

<template>
    <Head title="Eseti javítás rögzítése" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">Eseti (soron kívüli) javítás rögzítése</h1>

            <form class="flex max-w-4xl flex-col gap-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <Label for="machine_id">Gép *</Label>
                        <select id="machine_id" v-model="form.machine_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null" disabled>válasszon...</option>
                            <option v-for="m in machines" :key="m.id" :value="m.id">{{ m.asset_number }} – {{ m.name }}</option>
                        </select>
                        <InputError :message="form.errors.machine_id" />
                    </div>
                    <div>
                        <Label for="work_date">Javítás dátuma *</Label>
                        <Input id="work_date" v-model="form.work_date" type="date" class="mt-1" />
                        <InputError :message="form.errors.work_date" />
                    </div>
                    <div>
                        <Label for="title">A munka megnevezése</Label>
                        <Input id="title" v-model="form.title" class="mt-1" placeholder="pl. Szíjcsere az érintkezős hengeren" />
                    </div>
                    <div>
                        <Label for="employee_id">Karbantartó (belső)</Label>
                        <select id="employee_id" v-model="form.employee_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null">–</option>
                            <option v-for="emp in employees" :key="emp.id" :value="emp.id">{{ emp.name }}</option>
                        </select>
                        <InputError :message="form.errors.employee_id" />
                    </div>
                    <div>
                        <Label for="partner_id">vagy külső karbantartó</Label>
                        <select id="partner_id" v-model="form.partner_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null">–</option>
                            <option v-for="p in externalMaintainers" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                        <InputError :message="form.errors.partner_id" />
                    </div>
                    <div></div>
                    <div>
                        <Label for="repair_minutes">Javítási idő (perc) *</Label>
                        <Input id="repair_minutes" v-model.number="form.repair_minutes" type="number" min="0" class="mt-1" />
                        <InputError :message="form.errors.repair_minutes" />
                    </div>
                    <div>
                        <Label for="downtime_minutes">Állásidő (perc)</Label>
                        <Input id="downtime_minutes" v-model.number="form.downtime_minutes" type="number" min="0" class="mt-1" />
                    </div>
                    <div></div>
                    <div>
                        <Label for="error_type_id">Hiba típusa</Label>
                        <select id="error_type_id" v-model="form.error_type_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null">–</option>
                            <option v-for="e in errorTypesForMachine" :key="e.id" :value="e.id">{{ e.code }} – {{ e.name }}</option>
                        </select>
                        <p class="mt-1 text-xs text-muted-foreground">A gépcsaládnak megfelelő hibatípusok jelennek meg.</p>
                    </div>
                    <div>
                        <Label for="action_type_id">Intézkedés típusa</Label>
                        <select id="action_type_id" v-model="form.action_type_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null">–</option>
                            <option v-for="a in actionTypes" :key="a.id" :value="a.id">{{ a.name }}</option>
                        </select>
                    </div>
                    <div></div>
                    <div>
                        <Label for="hours_counter">Üzemóra-állás</Label>
                        <Input id="hours_counter" v-model.number="form.hours_counter" type="number" step="0.01" min="0" class="mt-1" />
                    </div>
                    <div>
                        <Label for="pieces_counter">Darabszámláló-állás</Label>
                        <Input id="pieces_counter" v-model.number="form.pieces_counter" type="number" min="0" class="mt-1" />
                    </div>
                </div>

                <div>
                    <Label for="description">Hiba leírása / elvégzett munka</Label>
                    <textarea id="description" v-model="form.description" rows="3" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>

                <div class="rounded-lg border p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold">Felhasznált / rendelendő anyagok</h2>
                        <Button type="button" variant="outline" size="sm" @click="addPart">+ Tétel hozzáadása</Button>
                    </div>
                    <div class="flex flex-col gap-2">
                        <div v-for="(row, index) in form.parts" :key="index" class="flex flex-wrap items-end gap-2">
                            <div class="min-w-52 flex-1">
                                <select v-model="row.part_id" required class="h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                    <option :value="null" disabled>válasszon alkatrészt...</option>
                                    <option v-for="p in parts" :key="p.id" :value="p.id">{{ p.item_number }} – {{ p.name }}</option>
                                </select>
                                <p class="mt-0.5 text-xs text-muted-foreground">{{ partStock(row.part_id) }}</p>
                            </div>
                            <div class="w-24">
                                <Input v-model.number="row.quantity" type="number" step="0.01" min="0.01" required placeholder="Menny." />
                            </div>
                            <div class="w-36">
                                <select v-model="row.usage_type" class="h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                    <option value="used">felhasznált</option>
                                    <option value="to_order">rendelendő</option>
                                </select>
                            </div>
                            <Button type="button" variant="ghost" size="icon" @click="removePart(index)">
                                <X class="h-4 w-4" />
                            </Button>
                        </div>
                        <p v-if="!form.parts.length" class="text-sm text-muted-foreground">Nincs anyagtétel.</p>
                    </div>
                </div>

                <div>
                    <Label for="notes">Megjegyzés</Label>
                    <textarea id="notes" v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>

                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="form.processing">Javítás rögzítése</Button>
                    <Button variant="outline" as-child>
                        <Link href="/unplanned-work-orders">Mégse</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
