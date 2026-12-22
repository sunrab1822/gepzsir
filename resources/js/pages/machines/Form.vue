<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Printer, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Frequency {
    id: number;
    code: string;
    name: string;
}

interface Specialization {
    id: number;
    name: string;
}

interface Task {
    id: number;
    frequency_id: number;
    description: string;
    norm_minutes: number;
    specialization_id: number | null;
    frequency: Frequency;
    specialization: Specialization | null;
}

interface PerformanceTask {
    id: number;
    performance_cycle_id: number;
    description: string;
    norm_minutes: number;
    specialization_id: number | null;
    alternative_frequency_id: number | null;
    performance_cycle: { id: number; value: number; unit: string };
    specialization: Specialization | null;
    alternative_frequency: Frequency | null;
}

interface PartRequirement {
    id: number;
    part_id: number;
    quantity: string;
    requirement_type: 'time' | 'performance';
    frequency_id: number | null;
    performance_cycle_id: number | null;
    part: { id: number; item_number: string; name: string; unit: string };
    frequency: Frequency | null;
    performance_cycle: { id: number; value: number; unit: string } | null;
}

interface Machine {
    id: number;
    asset_number: string;
    type: string | null;
    name: string;
    manufacturer: string | null;
    manufacturer_details: string | null;
    serial_number: string | null;
    production_year: string | null;
    purchased_at: string | null;
    commissioned_at: string | null;
    warranty: string | null;
    plant: string | null;
    plant_unit: string | null;
    cost_center: string | null;
    error_group_id: number | null;
    maintenance_planned: boolean;
    planning_offset: number;
    performance_alert_percent: number;
    inspection_at: string | null;
    touch_protection_at: string | null;
    custom_date1: string | null;
    custom_date2: string | null;
    image: string | null;
    notes: string | null;
    active: boolean;
    maintenance_tasks?: Task[];
    performance_tasks?: PerformanceTask[];
    part_requirements?: PartRequirement[];
}

const props = defineProps<{
    machine: Machine | null;
    errorGroups: { id: number; code: string; name: string }[];
    frequencies?: Frequency[];
    specializations?: Specialization[];
    performanceCycles?: { id: number; label: string; value: number; unit: string }[];
    parts?: { id: number; item_number: string; name: string; unit: string }[];
}>();

const isEdit = computed(() => props.machine !== null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Gépek', href: '/machines' },
    { title: isEdit.value ? `${props.machine!.asset_number} – ${props.machine!.name}` : 'Új gép', href: '#' },
];

const tabs = [
    { key: 'basic', label: 'Alapadatok' },
    { key: 'time-tasks', label: 'Időciklikus teendők' },
    { key: 'time-parts', label: 'Időciklikus alkatrészek' },
    { key: 'perf-tasks', label: 'Teljesítményciklikus teendők' },
    { key: 'perf-parts', label: 'Teljesítményciklikus alkatrészek' },
];
const activeTab = ref('basic');

const form = useForm({
    asset_number: props.machine?.asset_number ?? '',
    type: props.machine?.type ?? '',
    name: props.machine?.name ?? '',
    manufacturer: props.machine?.manufacturer ?? '',
    manufacturer_details: props.machine?.manufacturer_details ?? '',
    serial_number: props.machine?.serial_number ?? '',
    production_year: props.machine?.production_year ?? '',
    purchased_at: props.machine?.purchased_at ?? '',
    commissioned_at: props.machine?.commissioned_at ?? '',
    warranty: props.machine?.warranty ?? '',
    plant: props.machine?.plant ?? '',
    plant_unit: props.machine?.plant_unit ?? '',
    cost_center: props.machine?.cost_center ?? '',
    error_group_id: props.machine?.error_group_id ?? null,
    maintenance_planned: props.machine?.maintenance_planned ?? true,
    planning_offset: props.machine?.planning_offset ?? 0,
    performance_alert_percent: props.machine?.performance_alert_percent ?? 80,
    inspection_at: props.machine?.inspection_at ?? '',
    touch_protection_at: props.machine?.touch_protection_at ?? '',
    custom_date1: props.machine?.custom_date1 ?? '',
    custom_date2: props.machine?.custom_date2 ?? '',
    notes: props.machine?.notes ?? '',
    active: props.machine?.active ?? true,
    image: null as File | null,
});

function submit() {
    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'PUT' })).post(`/machines/${props.machine!.id}`, {
            forceFormData: true,
            preserveScroll: true,
        });
    } else {
        form.post('/machines', { forceFormData: true });
    }
}

function destroyMachine() {
    if (confirm('Biztosan törli a gépet? A törlés nem vonható vissza, a géphez tartozó teendők is törlődnek!')) {
        router.delete(`/machines/${props.machine!.id}`);
    }
}

// --- Időciklikus teendők ---
const taskForm = useForm({
    frequency_id: null as number | null,
    description: '',
    norm_minutes: 30,
    specialization_id: null as number | null,
});
const editingTaskId = ref<number | null>(null);

function editTask(task: Task) {
    editingTaskId.value = task.id;
    taskForm.frequency_id = task.frequency_id;
    taskForm.description = task.description;
    taskForm.norm_minutes = task.norm_minutes;
    taskForm.specialization_id = task.specialization_id;
}

function resetTaskForm() {
    editingTaskId.value = null;
    taskForm.reset();
    taskForm.norm_minutes = 30;
}

function submitTask() {
    if (editingTaskId.value) {
        taskForm.put(`/machines/${props.machine!.id}/tasks/${editingTaskId.value}`, {
            preserveScroll: true,
            onSuccess: () => resetTaskForm(),
        });
    } else {
        taskForm.post(`/machines/${props.machine!.id}/tasks`, {
            preserveScroll: true,
            onSuccess: () => resetTaskForm(),
        });
    }
}

function deleteTask(taskId: number) {
    if (confirm('Biztosan törli a teendőt?')) {
        router.delete(`/machines/${props.machine!.id}/tasks/${taskId}`, { preserveScroll: true });
    }
}

// --- Teljesítményciklikus teendők ---
const perfTaskForm = useForm({
    performance_cycle_id: null as number | null,
    description: '',
    norm_minutes: 60,
    specialization_id: null as number | null,
    alternative_frequency_id: null as number | null,
});
const editingPerfTaskId = ref<number | null>(null);

function editPerfTask(task: PerformanceTask) {
    editingPerfTaskId.value = task.id;
    perfTaskForm.performance_cycle_id = task.performance_cycle_id;
    perfTaskForm.description = task.description;
    perfTaskForm.norm_minutes = task.norm_minutes;
    perfTaskForm.specialization_id = task.specialization_id;
    perfTaskForm.alternative_frequency_id = task.alternative_frequency_id;
}

function resetPerfTaskForm() {
    editingPerfTaskId.value = null;
    perfTaskForm.reset();
    perfTaskForm.norm_minutes = 60;
}

function submitPerfTask() {
    if (editingPerfTaskId.value) {
        perfTaskForm.put(`/machines/${props.machine!.id}/performance-tasks/${editingPerfTaskId.value}`, {
            preserveScroll: true,
            onSuccess: () => resetPerfTaskForm(),
        });
    } else {
        perfTaskForm.post(`/machines/${props.machine!.id}/performance-tasks`, {
            preserveScroll: true,
            onSuccess: () => resetPerfTaskForm(),
        });
    }
}

function deletePerfTask(taskId: number) {
    if (confirm('Biztosan törli a teendőt?')) {
        router.delete(`/machines/${props.machine!.id}/performance-tasks/${taskId}`, { preserveScroll: true });
    }
}

// --- Alkatrész-szükségletek ---
const partReqForm = useForm({
    part_id: null as number | null,
    quantity: 1,
    frequency_id: null as number | null,
    performance_cycle_id: null as number | null,
});

function submitPartReq(type: 'time' | 'performance') {
    partReqForm.transform((data) => ({
        ...data,
        requirement_type: type,
        frequency_id: type === 'time' ? data.frequency_id : null,
        performance_cycle_id: type === 'performance' ? data.performance_cycle_id : null,
    })).post(`/machines/${props.machine!.id}/part-requirements`, {
        preserveScroll: true,
        onSuccess: () => partReqForm.reset(),
    });
}

function deletePartReq(reqId: number) {
    if (confirm('Biztosan törli az alkatrész-szükségletet?')) {
        router.delete(`/machines/${props.machine!.id}/part-requirements/${reqId}`, { preserveScroll: true });
    }
}

const timePartReqs = computed(() => props.machine?.part_requirements?.filter((r) => r.requirement_type === 'time') ?? []);
const perfPartReqs = computed(() => props.machine?.part_requirements?.filter((r) => r.requirement_type === 'performance') ?? []);

function cycleLabel(cycle: { value: number; unit: string } | null | undefined): string {
    if (!cycle) return '';
    return `${new Intl.NumberFormat('hu-HU').format(cycle.value)} ${cycle.unit}`;
}
</script>

<template>
    <Head :title="isEdit ? `Gép: ${machine!.asset_number}` : 'Új gép'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">
                    {{ isEdit ? `${machine!.asset_number} – ${machine!.name}` : 'Új gép felvitele' }}
                </h1>
                <div v-if="isEdit" class="flex items-center gap-2">
                    <Button variant="outline" as-child>
                        <Link :href="`/machines/${machine!.id}/worksheet`">
                            <Printer class="mr-2 h-4 w-4" />
                            Munkalap nyomtatása
                        </Link>
                    </Button>
                    <Button variant="destructive" @click="destroyMachine">
                        <Trash2 class="mr-2 h-4 w-4" />
                        Törlés
                    </Button>
                </div>
            </div>

            <!-- Fülek -->
            <div v-if="isEdit" class="flex flex-wrap gap-1 border-b">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    class="rounded-t-md px-4 py-2 text-sm font-medium transition-colors"
                    :class="activeTab === tab.key
                        ? 'border border-b-0 bg-background text-primary'
                        : 'text-muted-foreground hover:bg-accent'"
                    @click="activeTab = tab.key"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Alapadatok -->
            <form v-show="activeTab === 'basic'" class="grid grid-cols-1 gap-4 md:grid-cols-3" @submit.prevent="submit">
                <div>
                    <Label for="asset_number">Leltári szám / azonosító *</Label>
                    <Input id="asset_number" v-model="form.asset_number" :disabled="isEdit" class="mt-1" />
                    <InputError :message="form.errors.asset_number" />
                </div>
                <div>
                    <Label for="name">Megnevezés *</Label>
                    <Input id="name" v-model="form.name" class="mt-1" />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <Label for="type">Típus</Label>
                    <Input id="type" v-model="form.type" class="mt-1" />
                </div>
                <div>
                    <Label for="manufacturer">Gyártó</Label>
                    <Input id="manufacturer" v-model="form.manufacturer" class="mt-1" />
                </div>
                <div>
                    <Label for="manufacturer_details">Gyártó adatai</Label>
                    <Input id="manufacturer_details" v-model="form.manufacturer_details" class="mt-1" />
                </div>
                <div>
                    <Label for="serial_number">Gyártási szám</Label>
                    <Input id="serial_number" v-model="form.serial_number" class="mt-1" />
                </div>
                <div>
                    <Label for="production_year">Gyártási év</Label>
                    <Input id="production_year" v-model="form.production_year" maxlength="4" class="mt-1" />
                </div>
                <div>
                    <Label for="purchased_at">Beszerzés ideje</Label>
                    <Input id="purchased_at" v-model="form.purchased_at" type="date" class="mt-1" />
                </div>
                <div>
                    <Label for="commissioned_at">Üzembe helyezés ideje</Label>
                    <Input id="commissioned_at" v-model="form.commissioned_at" type="date" class="mt-1" />
                </div>
                <div>
                    <Label for="warranty">Garancia</Label>
                    <Input id="warranty" v-model="form.warranty" class="mt-1" />
                </div>
                <div>
                    <Label for="plant">Üzem</Label>
                    <Input id="plant" v-model="form.plant" class="mt-1" />
                </div>
                <div>
                    <Label for="plant_unit">Üzemegység</Label>
                    <Input id="plant_unit" v-model="form.plant_unit" class="mt-1" />
                </div>
                <div>
                    <Label for="cost_center">Költséghely</Label>
                    <Input id="cost_center" v-model="form.cost_center" class="mt-1" />
                </div>
                <div>
                    <Label for="error_group_id">Hibacsoport (gépcsalád)</Label>
                    <select id="error_group_id" v-model="form.error_group_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null">– nincs –</option>
                        <option v-for="group in errorGroups" :key="group.id" :value="group.id">{{ group.name }}</option>
                    </select>
                </div>
                <div>
                    <Label for="inspection_at">Gépvizsgálat érvényes</Label>
                    <Input id="inspection_at" v-model="form.inspection_at" type="date" class="mt-1" />
                </div>
                <div>
                    <Label for="touch_protection_at">Érintésvédelmi felülvizsgálat</Label>
                    <Input id="touch_protection_at" v-model="form.touch_protection_at" type="date" class="mt-1" />
                </div>
                <div>
                    <Label for="planning_offset">Tervezési offset (hét)</Label>
                    <Input id="planning_offset" v-model.number="form.planning_offset" type="number" min="0" max="52" class="mt-1" />
                    <p class="mt-1 text-xs text-muted-foreground">Automatikus ütemezés egyenletes elosztásához</p>
                </div>
                <div>
                    <Label for="performance_alert_percent">Teljesítményciklus-előjelzés (%)</Label>
                    <Input id="performance_alert_percent" v-model.number="form.performance_alert_percent" type="number" min="1" max="100" class="mt-1" />
                </div>
                <div>
                    <Label for="custom_date1">Egyéni dátum 1</Label>
                    <Input id="custom_date1" v-model="form.custom_date1" type="date" class="mt-1" />
                </div>
                <div>
                    <Label for="custom_date2">Egyéni dátum 2</Label>
                    <Input id="custom_date2" v-model="form.custom_date2" type="date" class="mt-1" />
                </div>
                <div class="flex items-end gap-4 pb-1">
                    <label class="flex items-center gap-2">
                        <input v-model="form.maintenance_planned" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Karbantartás tervezendő</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.active" type="checkbox" class="h-4 w-4 rounded border-input" />
                        <span class="text-sm">Aktív</span>
                    </label>
                </div>
                <div>
                    <Label for="image">Gép képe</Label>
                    <input id="image" type="file" accept="image/*" class="mt-1 text-sm" @change="(e: Event) => (form.image = (e.target as HTMLInputElement).files?.[0] ?? null)" />
                    <img v-if="machine?.image" :src="`/storage/${machine.image}`" alt="Gép képe" class="mt-2 h-24 rounded-md border object-cover" />
                </div>
                <div class="md:col-span-3">
                    <Label for="notes">Megjegyzés</Label>
                    <textarea id="notes" v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>
                <div class="flex items-center gap-3 md:col-span-3">
                    <Button type="submit" :disabled="form.processing">
                        {{ isEdit ? 'Mentés' : 'Gép rögzítése' }}
                    </Button>
                    <Button variant="outline" as-child>
                        <Link href="/machines">Vissza a listához</Link>
                    </Button>
                </div>
            </form>

            <template v-if="isEdit">
                <!-- Időciklikus teendők -->
                <div v-show="activeTab === 'time-tasks'" class="flex flex-col gap-4">
                    <p class="text-sm text-muted-foreground">
                        Rendszeres időközönként elvégzendő teendők. A gyakoriság jelentése: W = heti, BW = kétheti, M = havi, BM = kéthavi, QY = negyedéves, HY = féléves, Y = éves.
                    </p>
                    <div class="overflow-x-auto rounded-lg border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Gyakoriság</th>
                                    <th class="px-4 py-2 font-medium">Teendő</th>
                                    <th class="px-4 py-2 font-medium">Normaidő (perc)</th>
                                    <th class="px-4 py-2 font-medium">Szakirány</th>
                                    <th class="px-4 py-2 font-medium text-right">Műveletek</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="task in machine!.maintenance_tasks" :key="task.id">
                                    <td class="px-4 py-2 font-mono">{{ task.frequency.code }} – {{ task.frequency.name }}</td>
                                    <td class="px-4 py-2">{{ task.description }}</td>
                                    <td class="px-4 py-2">{{ task.norm_minutes }}</td>
                                    <td class="px-4 py-2">{{ task.specialization?.name }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <Button variant="ghost" size="sm" @click="editTask(task)">Szerkesztés</Button>
                                        <Button variant="ghost" size="sm" class="text-destructive" @click="deleteTask(task.id)">Törlés</Button>
                                    </td>
                                </tr>
                                <tr v-if="!machine!.maintenance_tasks?.length">
                                    <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">Még nincs teendő rögzítve.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <form class="grid grid-cols-1 items-end gap-3 rounded-lg border bg-muted/30 p-4 md:grid-cols-5" @submit.prevent="submitTask">
                        <div>
                            <Label>Gyakoriság *</Label>
                            <select v-model="taskForm.frequency_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="f in frequencies" :key="f.id" :value="f.id">{{ f.code }} – {{ f.name }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <Label>Teendő leírása *</Label>
                            <Input v-model="taskForm.description" required class="mt-1" />
                        </div>
                        <div>
                            <Label>Normaidő (perc) *</Label>
                            <Input v-model.number="taskForm.norm_minutes" type="number" min="0" required class="mt-1" />
                        </div>
                        <div>
                            <Label>Szakirány</Label>
                            <select v-model="taskForm.specialization_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null">–</option>
                                <option v-for="s in specializations" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                        </div>
                        <div class="flex gap-2 md:col-span-5">
                            <Button type="submit" :disabled="taskForm.processing">
                                {{ editingTaskId ? 'Teendő mentése' : 'Teendő hozzáadása' }}
                            </Button>
                            <Button v-if="editingTaskId" type="button" variant="outline" @click="resetTaskForm">Mégse</Button>
                            <InputError :message="taskForm.errors.description" />
                            <InputError :message="taskForm.errors.frequency_id" />
                        </div>
                    </form>
                </div>

                <!-- Időciklikus alkatrészek -->
                <div v-show="activeTab === 'time-parts'" class="flex flex-col gap-4">
                    <p class="text-sm text-muted-foreground">Az időciklikus teendőkhöz felhasználandó alkatrészek gyakoriságonként.</p>
                    <div class="overflow-x-auto rounded-lg border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Gyakoriság</th>
                                    <th class="px-4 py-2 font-medium">Cikkszám</th>
                                    <th class="px-4 py-2 font-medium">Alkatrész</th>
                                    <th class="px-4 py-2 font-medium">Mennyiség</th>
                                    <th class="px-4 py-2 font-medium text-right">Műveletek</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="req in timePartReqs" :key="req.id">
                                    <td class="px-4 py-2 font-mono">{{ req.frequency?.code }}</td>
                                    <td class="px-4 py-2 font-mono">{{ req.part.item_number }}</td>
                                    <td class="px-4 py-2">{{ req.part.name }}</td>
                                    <td class="px-4 py-2">{{ parseFloat(req.quantity) }} {{ req.part.unit }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <Button variant="ghost" size="sm" class="text-destructive" @click="deletePartReq(req.id)">Törlés</Button>
                                    </td>
                                </tr>
                                <tr v-if="!timePartReqs.length">
                                    <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">Még nincs alkatrész-szükséglet rögzítve.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <form class="grid grid-cols-1 items-end gap-3 rounded-lg border bg-muted/30 p-4 md:grid-cols-4" @submit.prevent="submitPartReq('time')">
                        <div>
                            <Label>Gyakoriság *</Label>
                            <select v-model="partReqForm.frequency_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="f in frequencies" :key="f.id" :value="f.id">{{ f.code }} – {{ f.name }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <Label>Alkatrész *</Label>
                            <select v-model="partReqForm.part_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="p in parts" :key="p.id" :value="p.id">{{ p.item_number }} – {{ p.name }}</option>
                            </select>
                        </div>
                        <div>
                            <Label>Mennyiség *</Label>
                            <Input v-model.number="partReqForm.quantity" type="number" step="0.01" min="0.01" required class="mt-1" />
                        </div>
                        <div class="md:col-span-4">
                            <Button type="submit" :disabled="partReqForm.processing">Hozzáadás</Button>
                            <InputError :message="partReqForm.errors.part_id" />
                        </div>
                    </form>
                </div>

                <!-- Teljesítményciklikus teendők -->
                <div v-show="activeTab === 'perf-tasks'" class="flex flex-col gap-4">
                    <p class="text-sm text-muted-foreground">
                        Teljesítményalapú teendők (pl. 1000 üzemóránként vagy 50 000 darabonként). Az alternatív időciklus azt jelenti, hogy a teendő legkésőbb ennyi időnként akkor is elvégzendő, ha a teljesítményciklus nem telik le.
                    </p>
                    <div class="overflow-x-auto rounded-lg border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Ciklus</th>
                                    <th class="px-4 py-2 font-medium">Teendő</th>
                                    <th class="px-4 py-2 font-medium">Normaidő (perc)</th>
                                    <th class="px-4 py-2 font-medium">Szakirány</th>
                                    <th class="px-4 py-2 font-medium">Alt. időciklus</th>
                                    <th class="px-4 py-2 font-medium text-right">Műveletek</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="task in machine!.performance_tasks" :key="task.id">
                                    <td class="px-4 py-2 font-mono">{{ cycleLabel(task.performance_cycle) }}</td>
                                    <td class="px-4 py-2">{{ task.description }}</td>
                                    <td class="px-4 py-2">{{ task.norm_minutes }}</td>
                                    <td class="px-4 py-2">{{ task.specialization?.name }}</td>
                                    <td class="px-4 py-2">{{ task.alternative_frequency?.name ?? '–' }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <Button variant="ghost" size="sm" @click="editPerfTask(task)">Szerkesztés</Button>
                                        <Button variant="ghost" size="sm" class="text-destructive" @click="deletePerfTask(task.id)">Törlés</Button>
                                    </td>
                                </tr>
                                <tr v-if="!machine!.performance_tasks?.length">
                                    <td colspan="6" class="px-4 py-6 text-center text-muted-foreground">Még nincs teljesítményciklikus teendő rögzítve.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <form class="grid grid-cols-1 items-end gap-3 rounded-lg border bg-muted/30 p-4 md:grid-cols-6" @submit.prevent="submitPerfTask">
                        <div>
                            <Label>Ciklus *</Label>
                            <select v-model="perfTaskForm.performance_cycle_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="c in performanceCycles" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <Label>Teendő leírása *</Label>
                            <Input v-model="perfTaskForm.description" required class="mt-1" />
                        </div>
                        <div>
                            <Label>Normaidő (perc) *</Label>
                            <Input v-model.number="perfTaskForm.norm_minutes" type="number" min="0" required class="mt-1" />
                        </div>
                        <div>
                            <Label>Szakirány</Label>
                            <select v-model="perfTaskForm.specialization_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null">–</option>
                                <option v-for="s in specializations" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                        </div>
                        <div>
                            <Label>Alt. időciklus</Label>
                            <select v-model="perfTaskForm.alternative_frequency_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null">– nincs –</option>
                                <option v-for="f in frequencies?.filter((f) => f.code !== 'E')" :key="f.id" :value="f.id">{{ f.name }}</option>
                            </select>
                        </div>
                        <div class="flex gap-2 md:col-span-6">
                            <Button type="submit" :disabled="perfTaskForm.processing">
                                {{ editingPerfTaskId ? 'Teendő mentése' : 'Teendő hozzáadása' }}
                            </Button>
                            <Button v-if="editingPerfTaskId" type="button" variant="outline" @click="resetPerfTaskForm">Mégse</Button>
                            <InputError :message="perfTaskForm.errors.description" />
                        </div>
                    </form>
                </div>

                <!-- Teljesítményciklikus alkatrészek -->
                <div v-show="activeTab === 'perf-parts'" class="flex flex-col gap-4">
                    <p class="text-sm text-muted-foreground">A teljesítményciklikus teendőkhöz felhasználandó alkatrészek ciklusonként.</p>
                    <div class="overflow-x-auto rounded-lg border">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Ciklus</th>
                                    <th class="px-4 py-2 font-medium">Cikkszám</th>
                                    <th class="px-4 py-2 font-medium">Alkatrész</th>
                                    <th class="px-4 py-2 font-medium">Mennyiség</th>
                                    <th class="px-4 py-2 font-medium text-right">Műveletek</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="req in perfPartReqs" :key="req.id">
                                    <td class="px-4 py-2 font-mono">{{ cycleLabel(req.performance_cycle) }}</td>
                                    <td class="px-4 py-2 font-mono">{{ req.part.item_number }}</td>
                                    <td class="px-4 py-2">{{ req.part.name }}</td>
                                    <td class="px-4 py-2">{{ parseFloat(req.quantity) }} {{ req.part.unit }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <Button variant="ghost" size="sm" class="text-destructive" @click="deletePartReq(req.id)">Törlés</Button>
                                    </td>
                                </tr>
                                <tr v-if="!perfPartReqs.length">
                                    <td colspan="5" class="px-4 py-6 text-center text-muted-foreground">Még nincs alkatrész-szükséglet rögzítve.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <form class="grid grid-cols-1 items-end gap-3 rounded-lg border bg-muted/30 p-4 md:grid-cols-4" @submit.prevent="submitPartReq('performance')">
                        <div>
                            <Label>Ciklus *</Label>
                            <select v-model="partReqForm.performance_cycle_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="c in performanceCycles" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <Label>Alkatrész *</Label>
                            <select v-model="partReqForm.part_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="p in parts" :key="p.id" :value="p.id">{{ p.item_number }} – {{ p.name }}</option>
                            </select>
                        </div>
                        <div>
                            <Label>Mennyiség *</Label>
                            <Input v-model.number="partReqForm.quantity" type="number" step="0.01" min="0.01" required class="mt-1" />
                        </div>
                        <div class="md:col-span-4">
                            <Button type="submit" :disabled="partReqForm.processing">Hozzáadás</Button>
                            <InputError :message="partReqForm.errors.part_id" />
                        </div>
                    </form>
                </div>
            </template>

            <p v-if="!isEdit" class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                A karbantartási teendők és alkatrész-szükségletek a gép rögzítése után, a szerkesztőképernyő fülein adhatók meg.
            </p>
        </div>
    </AppLayout>
</template>
