<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarPlus, ChevronLeft, ChevronRight, Trash2, Wand2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Entry {
    id: number;
    planned_minutes: number;
    source: string;
    machine: { id: number; asset_number: string; name: string } | null;
    frequency: { id: number; code: string; name: string } | null;
    performance_task: { description: string; performance_cycle: { value: number; unit: string } } | null;
    employee: { id: number; name: string } | null;
}

interface MachineOption {
    id: number;
    asset_number: string;
    name: string;
    frequency_minutes: Record<string, number>;
}

const props = defineProps<{
    date: string;
    entries: Entry[];
    capacity: number;
    plannedMinutes: number;
    machines: MachineOption[];
    frequencies: { id: number; code: string; name: string; days: number }[];
    employees: { id: number; name: string; position: string | null }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Ütemezés', href: '/scheduling' }];

function shiftDate(days: number) {
    const d = new Date(props.date);
    d.setDate(d.getDate() + days);
    router.get('/scheduling', { date: d.toISOString().slice(0, 10) }, { preserveState: true });
}

function pickDate(e: Event) {
    router.get('/scheduling', { date: (e.target as HTMLInputElement).value }, { preserveState: true });
}

const dateLabel = computed(() => new Date(props.date).toLocaleDateString('hu-HU', { year: 'numeric', month: 'long', day: 'numeric', weekday: 'long' }));

const utilization = computed(() => (props.capacity > 0 ? Math.round((props.plannedMinutes / props.capacity) * 100) : 0));

function formatMinutes(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return h > 0 ? `${h} ó ${m > 0 ? m + ' p' : ''}`.trim() : `${m} perc`;
}

// --- kapacitás ---
const capacityForm = useForm({ date: props.date, minutes: props.capacity });
function saveCapacity() {
    capacityForm.date = props.date;
    capacityForm.post('/scheduling/capacity', { preserveScroll: true });
}

// --- manuális tétel ---
const entryForm = useForm({
    machine_id: null as number | null,
    frequency_id: null as number | null,
    date: props.date,
    employee_id: null as number | null,
});

const availableFrequencies = computed(() => {
    if (!entryForm.machine_id) return [];
    const machine = props.machines.find((m) => m.id === entryForm.machine_id);
    if (!machine) return [];
    return props.frequencies.filter((f) => machine.frequency_minutes[f.id]);
});

function submitEntry() {
    entryForm.date = props.date;
    entryForm.post('/scheduling/entries', {
        preserveScroll: true,
        onSuccess: () => {
            entryForm.machine_id = null;
            entryForm.frequency_id = null;
        },
    });
}

function assignEmployee(entry: Entry, employeeId: number | null) {
    router.put(`/scheduling/entries/${entry.id}`, { employee_id: employeeId }, { preserveScroll: true });
}

function destroyEntry(entry: Entry) {
    if (confirm('Biztosan törli az ütemezett tételt?')) {
        router.delete(`/scheduling/entries/${entry.id}`, { preserveScroll: true });
    }
}

// --- automatikus ütemezés ---
const showAutoForm = ref(false);
const autoForm = useForm({
    start_date: props.date,
    end_date: '',
});

function submitAuto() {
    autoForm.post('/scheduling/auto', {
        preserveScroll: true,
        onSuccess: () => (showAutoForm.value = false),
    });
}
</script>

<template>
    <Head title="Ütemezés" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Ütemezés</h1>
                <div class="flex gap-2">
                    <Button variant="outline" as-child>
                        <Link href="/scheduling/weekly">Heti szétosztás</Link>
                    </Button>
                    <Button @click="showAutoForm = !showAutoForm">
                        <Wand2 class="mr-2 h-4 w-4" />
                        Automatikus ütemezés
                    </Button>
                </div>
            </div>

            <!-- Automatikus ütemezés űrlap -->
            <form v-if="showAutoForm" class="flex flex-wrap items-end gap-3 rounded-lg border bg-muted/30 p-4" @submit.prevent="submitAuto">
                <div>
                    <Label>Időszak kezdete *</Label>
                    <Input v-model="autoForm.start_date" type="date" required class="mt-1" />
                </div>
                <div>
                    <Label>Időszak vége *</Label>
                    <Input v-model="autoForm.end_date" type="date" required class="mt-1" />
                </div>
                <Button type="submit" :disabled="autoForm.processing">Generálás</Button>
                <p class="w-full text-xs text-muted-foreground">
                    A rendszer az aktív, tervezendő gépek teendőit gyakoriság szerint hetekre osztja szét (a sűrűbb gyakoriság beleolvad a ritkábba), a gépek tervezési offsetje szerint egyenletesen. A generált tételek a „Heti szétosztás” nézetben bonthatók napokra.
                </p>
            </form>

            <!-- Dátumválasztó -->
            <div class="flex flex-wrap items-center gap-3">
                <Button variant="outline" size="icon" @click="shiftDate(-1)">
                    <ChevronLeft class="h-4 w-4" />
                </Button>
                <input type="date" :value="date" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="pickDate" />
                <Button variant="outline" size="icon" @click="shiftDate(1)">
                    <ChevronRight class="h-4 w-4" />
                </Button>
                <span class="font-medium capitalize">{{ dateLabel }}</span>
            </div>

            <!-- Kapacitás -->
            <div class="flex flex-wrap items-end gap-3 rounded-lg border p-4">
                <form class="flex items-end gap-2" @submit.prevent="saveCapacity">
                    <div>
                        <Label>Napi karbantartási kapacitás (perc)</Label>
                        <Input v-model.number="capacityForm.minutes" type="number" min="0" class="mt-1 w-32" />
                    </div>
                    <Button type="submit" size="sm" variant="outline" :disabled="capacityForm.processing">Mentés</Button>
                </form>
                <div class="flex-1">
                    <div class="mb-1 flex justify-between text-sm">
                        <span>Terhelés: {{ formatMinutes(plannedMinutes) }} / {{ formatMinutes(capacity) }}</span>
                        <span :class="utilization > 100 ? 'font-semibold text-red-600 dark:text-red-400' : ''">{{ utilization }}%</span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all"
                            :class="utilization > 100 ? 'bg-red-500' : utilization > 85 ? 'bg-amber-500' : 'bg-green-500'"
                            :style="{ width: Math.min(100, utilization) + '%' }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Tételek -->
            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Gép</th>
                            <th class="px-4 py-3 font-medium">Karbantartás</th>
                            <th class="px-4 py-3 font-medium text-right">Tervezett idő</th>
                            <th class="px-4 py-3 font-medium">Forrás</th>
                            <th class="px-4 py-3 font-medium">Végrehajtó</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="entry in entries" :key="entry.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3">
                                <span class="font-mono font-medium">{{ entry.machine?.asset_number }}</span>
                                {{ entry.machine?.name }}
                            </td>
                            <td class="px-4 py-3">
                                <template v-if="entry.performance_task">
                                    {{ entry.performance_task.description }}
                                    <span class="text-xs text-muted-foreground">(teljesítményciklikus)</span>
                                </template>
                                <template v-else>{{ entry.frequency?.code }} – {{ entry.frequency?.name }}</template>
                            </td>
                            <td class="px-4 py-3 text-right">{{ entry.planned_minutes }} perc</td>
                            <td class="px-4 py-3">
                                <span class="rounded px-1.5 py-0.5 text-xs" :class="entry.source === 'auto' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'">
                                    {{ entry.source === 'auto' ? 'automatikus' : entry.source === 'performance' ? 'teljesítmény' : 'kézi' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <select
                                    :value="entry.employee?.id ?? ''"
                                    class="h-8 rounded-md border border-input bg-background px-1 text-xs"
                                    @change="(e: Event) => assignEmployee(entry, (e.target as HTMLSelectElement).value ? parseInt((e.target as HTMLSelectElement).value) : null)"
                                >
                                    <option value="">– nincs –</option>
                                    <option v-for="emp in employees" :key="emp.id" :value="emp.id">{{ emp.name }}</option>
                                </select>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button variant="ghost" size="icon" @click="destroyEntry(entry)">
                                    <Trash2 class="h-4 w-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="!entries.length">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Erre a napra nincs ütemezett tétel.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Manuális tétel hozzáadása -->
            <form class="grid grid-cols-1 items-end gap-3 rounded-lg border bg-muted/30 p-4 md:grid-cols-5" @submit.prevent="submitEntry">
                <div class="md:col-span-2">
                    <Label>Gép *</Label>
                    <select v-model="entryForm.machine_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null" disabled>válasszon...</option>
                        <option v-for="m in machines" :key="m.id" :value="m.id">{{ m.asset_number }} – {{ m.name }}</option>
                    </select>
                </div>
                <div>
                    <Label>Gyakoriság *</Label>
                    <select v-model="entryForm.frequency_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null" disabled>válasszon...</option>
                        <option v-for="f in availableFrequencies" :key="f.id" :value="f.id">{{ f.code }} – {{ f.name }}</option>
                    </select>
                </div>
                <div>
                    <Label>Végrehajtó</Label>
                    <select v-model="entryForm.employee_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null">–</option>
                        <option v-for="emp in employees" :key="emp.id" :value="emp.id">{{ emp.name }}</option>
                    </select>
                </div>
                <Button type="submit" :disabled="entryForm.processing">
                    <CalendarPlus class="mr-2 h-4 w-4" />
                    Beütemezés
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
