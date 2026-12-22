<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { ref } from 'vue';

interface Requirement {
    id: number;
    quantity: string;
    part: { id: number; item_number: string; name: string; unit: string; stock: string };
}

const props = defineProps<{
    entry: {
        id: number;
        date: string;
        planned_minutes: number;
        machine: {
            id: number;
            asset_number: string;
            name: string;
            latest_counter_reading: { hours: string | null; pieces: string | null } | null;
        } | null;
        frequency: { code: string; name: string } | null;
        performance_task: { description: string; performance_cycle: { value: number; unit: string } } | null;
        employee: { id: number; name: string } | null;
    };
    requirements: Requirement[];
    parts: { id: number; item_number: string; name: string; unit: string; stock: string }[];
    employees: { id: number; name: string }[];
    externalMaintainers: { id: number; name: string }[];
    usesHours: boolean;
    usesPieces: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tervezett karbantartás', href: '/planned-maintenance' },
    { title: 'Elvégzés rögzítése', href: '#' },
];

interface PartRow {
    part_id: number | null;
    quantity: number;
    usage_type: 'used' | 'to_order';
}

const form = useForm({
    work_date: new Date().toISOString().slice(0, 10),
    employee_id: props.entry.employee?.id ?? null as number | null,
    partner_id: null as number | null,
    repair_minutes: props.entry.planned_minutes,
    hours_counter: null as number | null,
    pieces_counter: null as number | null,
    description: '',
    notes: '',
    parts: [] as PartRow[],
});

// alkatrész-szükségletek előtöltése „felhasznált” típussal
const prefill = ref(true);
function applyPrefill() {
    if (!prefill.value) return;
    form.parts = props.requirements.map((r) => ({
        part_id: r.part.id,
        quantity: parseFloat(r.quantity),
        usage_type: 'used' as const,
    }));
}
applyPrefill();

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
        hours_counter: data.hours_counter || null,
        pieces_counter: data.pieces_counter || null,
    })).post(`/planned-maintenance/${props.entry.id}/complete`);
}
</script>

<template>
    <Head title="Elvégzés rögzítése" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div>
                <h1 class="text-2xl font-bold">Karbantartás elvégzésének rögzítése</h1>
                <p class="mt-1 text-muted-foreground">
                    <span class="font-mono font-medium text-foreground">{{ entry.machine?.asset_number }}</span>
                    {{ entry.machine?.name }} –
                    <template v-if="entry.performance_task">{{ entry.performance_task.description }}</template>
                    <template v-else>{{ entry.frequency?.code }} – {{ entry.frequency?.name }}</template>
                    (ütemezve: {{ new Date(entry.date).toLocaleDateString('hu-HU') }}, {{ entry.planned_minutes }} perc)
                </p>
            </div>

            <form class="flex max-w-4xl flex-col gap-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <Label for="work_date">Elvégzés dátuma *</Label>
                        <Input id="work_date" v-model="form.work_date" type="date" class="mt-1" />
                        <InputError :message="form.errors.work_date" />
                    </div>
                    <div>
                        <Label for="repair_minutes">Tényleges időráfordítás (perc) *</Label>
                        <Input id="repair_minutes" v-model.number="form.repair_minutes" type="number" min="0" class="mt-1" />
                        <InputError :message="form.errors.repair_minutes" />
                    </div>
                    <div></div>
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
                    <div v-if="usesHours || entry.machine?.latest_counter_reading">
                        <Label for="hours_counter">Üzemóra-állás {{ entry.performance_task ? '*' : '' }}</Label>
                        <Input id="hours_counter" v-model.number="form.hours_counter" type="number" step="0.01" min="0" class="mt-1" :placeholder="entry.machine?.latest_counter_reading?.hours ? `utolsó: ${entry.machine.latest_counter_reading.hours}` : ''" />
                        <InputError :message="form.errors.hours_counter" />
                    </div>
                    <div v-if="usesPieces || entry.machine?.latest_counter_reading">
                        <Label for="pieces_counter">Darabszámláló-állás {{ entry.performance_task ? '*' : '' }}</Label>
                        <Input id="pieces_counter" v-model.number="form.pieces_counter" type="number" min="0" class="mt-1" :placeholder="entry.machine?.latest_counter_reading?.pieces ? `utolsó: ${entry.machine.latest_counter_reading.pieces}` : ''" />
                        <InputError :message="form.errors.pieces_counter" />
                    </div>
                </div>

                <div>
                    <Label for="description">Elvégzett munka leírása</Label>
                    <textarea id="description" v-model="form.description" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>

                <!-- Felhasznált / rendelendő anyagok -->
                <div class="rounded-lg border p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold">Felhasznált anyagok, alkatrészek</h2>
                        <Button type="button" variant="outline" size="sm" @click="addPart">+ Tétel hozzáadása</Button>
                    </div>
                    <p class="mb-3 text-xs text-muted-foreground">
                        A géphez rögzített alkatrész-szükségletek automatikusan bekerültek a listába. A „felhasznált” tételek levonódnak a készletből, a „rendelendő” tételek rendelési igényként jelennek meg a raktármodulban.
                    </p>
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
                        <p v-if="!form.parts.length" class="text-sm text-muted-foreground">Nincs anyagtétel – szükség esetén adja hozzá.</p>
                    </div>
                </div>

                <div>
                    <Label for="notes">Megjegyzés</Label>
                    <textarea id="notes" v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>

                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="form.processing">Elvégzés rögzítése</Button>
                    <Button variant="outline" as-child>
                        <Link href="/planned-maintenance">Mégse</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
