<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Frequency {
    id: number;
    code: string;
    name: string;
    days: number | null;
    level: number;
    sort_order: number;
    active: boolean;
}

interface NamedItem {
    id: number;
    name: string;
    sort_order: number;
    active: boolean;
}

interface ErrorGroup {
    id: number;
    code: string;
    name: string;
    error_types: { id: number; code: string; name: string; active: boolean }[];
}

interface PerformanceCycle {
    id: number;
    value: number;
    unit: string;
    active: boolean;
}

defineProps<{
    frequencies: Frequency[];
    specializations: NamedItem[];
    actionTypes: NamedItem[];
    errorGroups: ErrorGroup[];
    performanceCycles: PerformanceCycle[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Beállítások – kódlisták', href: '/admin/settings' }];

const sections = [
    { key: 'frequencies', label: 'Karbantartási gyakoriságok' },
    { key: 'performance-cycles', label: 'Teljesítményciklusok' },
    { key: 'specializations', label: 'Szakirányok' },
    { key: 'action-types', label: 'Intézkedés-típusok' },
    { key: 'error-groups', label: 'Hibacsoportok és hibatípusok' },
];

const activeSection = ref('frequencies');

function toggleActive(type: string, item: { id: number; active?: boolean; [key: string]: unknown }, extra: Record<string, unknown> = {}) {
    router.put(`/admin/lookups/${type}/${item.id}`, { ...item, ...extra, active: !item.active }, { preserveScroll: true });
}

function destroy(type: string, id: number, label: string) {
    if (confirm(`Biztosan törli: ${label}?`)) {
        router.delete(`/admin/lookups/${type}/${id}`, { preserveScroll: true });
    }
}

// --- gyakoriság ---
const freqForm = useForm({ code: '', name: '', days: null as number | null, level: 0, sort_order: 0, active: true });
function submitFreq() {
    freqForm.post('/admin/lookups/frequencies', {
        preserveScroll: true,
        onSuccess: () => freqForm.reset(),
    });
}

// --- egyszerű nevű lista (szakirány, intézkedés) ---
const nameForm = useForm({ name: '', sort_order: 0, active: true });
function submitNamed(type: string) {
    nameForm.post(`/admin/lookups/${type}`, {
        preserveScroll: true,
        onSuccess: () => nameForm.reset(),
    });
}

// --- hibacsoport ---
const errorGroupForm = useForm({ code: '', name: '' });
function submitErrorGroup() {
    errorGroupForm.post('/admin/lookups/error-groups', {
        preserveScroll: true,
        onSuccess: () => errorGroupForm.reset(),
    });
}

// --- hibatípus ---
const errorTypeForm = useForm({ error_group_id: null as number | null, code: '', name: '', active: true });
function submitErrorType() {
    errorTypeForm.post('/admin/lookups/error-types', {
        preserveScroll: true,
        onSuccess: () => {
            errorTypeForm.code = '';
            errorTypeForm.name = '';
        },
    });
}

// --- teljesítményciklus ---
const cycleForm = useForm({ value: 1000, unit: 'ora', active: true });
function submitCycle() {
    cycleForm.post('/admin/lookups/performance-cycles', {
        preserveScroll: true,
        onSuccess: () => cycleForm.reset(),
    });
}

function formatNumber(value: number): string {
    return new Intl.NumberFormat('hu-HU').format(value);
}
</script>

<template>
    <Head title="Beállítások – kódlisták" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <h1 class="text-2xl font-bold">Beállítások – kódlisták</h1>

            <div class="flex flex-wrap gap-1 border-b">
                <button
                    v-for="s in sections"
                    :key="s.key"
                    class="rounded-t-md px-4 py-2 text-sm font-medium transition-colors"
                    :class="activeSection === s.key ? 'border border-b-0 bg-background text-primary' : 'text-muted-foreground hover:bg-accent'"
                    @click="activeSection = s.key"
                >
                    {{ s.label }}
                </button>
            </div>

            <!-- Gyakoriságok -->
            <div v-show="activeSection === 'frequencies'" class="flex max-w-4xl flex-col gap-4">
                <p class="text-sm text-muted-foreground">
                    A gyakoriság szintje (level) határozza meg a behatolási sorrendet: a magasabb szintű (ritkább) karbantartásba a sűrűbbek beleolvadnak az automatikus ütemezés során. Az „eseti” típusnál nincs nap-érték.
                </p>
                <table class="w-full text-sm">
                    <thead class="border-b text-left">
                        <tr>
                            <th class="py-2 font-medium">Kód</th>
                            <th class="py-2 font-medium">Megnevezés</th>
                            <th class="py-2 font-medium text-right">Napok</th>
                            <th class="py-2 font-medium text-right">Szint</th>
                            <th class="py-2 font-medium text-center">Aktív</th>
                            <th class="py-2 font-medium text-right">Művelet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="f in frequencies" :key="f.id" :class="!f.active ? 'opacity-50' : ''">
                            <td class="py-2 font-mono font-medium">{{ f.code }}</td>
                            <td class="py-2">{{ f.name }}</td>
                            <td class="py-2 text-right">{{ f.days ?? '–' }}</td>
                            <td class="py-2 text-right">{{ f.level }}</td>
                            <td class="py-2 text-center">
                                <input type="checkbox" :checked="f.active" class="h-4 w-4" @change="toggleActive('frequencies', f)" />
                            </td>
                            <td class="py-2 text-right">
                                <Button variant="ghost" size="icon" @click="destroy('frequencies', f.id, `${f.code} – ${f.name}`)">
                                    <Trash2 class="h-4 w-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <form class="flex flex-wrap items-end gap-2 rounded-lg border bg-muted/30 p-3" @submit.prevent="submitFreq">
                    <div><label class="text-xs">Kód *</label><Input v-model="freqForm.code" required maxlength="10" class="mt-1 h-8 w-20" /></div>
                    <div><label class="text-xs">Megnevezés *</label><Input v-model="freqForm.name" required class="mt-1 h-8" /></div>
                    <div><label class="text-xs">Napok</label><Input v-model.number="freqForm.days" type="number" min="1" class="mt-1 h-8 w-20" /></div>
                    <div><label class="text-xs">Szint *</label><Input v-model.number="freqForm.level" type="number" min="0" required class="mt-1 h-8 w-20" /></div>
                    <Button type="submit" size="sm" :disabled="freqForm.processing"><Plus class="mr-1 h-3.5 w-3.5" />Hozzáadás</Button>
                </form>
            </div>

            <!-- Teljesítményciklusok -->
            <div v-show="activeSection === 'performance-cycles'" class="flex max-w-4xl flex-col gap-4">
                <p class="text-sm text-muted-foreground">A teljesítményciklusok határozzák meg, hogy mekkora üzemóra- vagy darabszám-növekedés után esedékes egy teendő.</p>
                <table class="w-full text-sm">
                    <thead class="border-b text-left">
                        <tr>
                            <th class="py-2 font-medium">Érték</th>
                            <th class="py-2 font-medium">Egység</th>
                            <th class="py-2 font-medium text-center">Aktív</th>
                            <th class="py-2 font-medium text-right">Művelet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="c in performanceCycles" :key="c.id" :class="!c.active ? 'opacity-50' : ''">
                            <td class="py-2 font-mono">{{ formatNumber(c.value) }}</td>
                            <td class="py-2">{{ c.unit === 'ora' ? 'üzemóra' : 'darab' }}</td>
                            <td class="py-2 text-center">
                                <input type="checkbox" :checked="c.active" class="h-4 w-4" @change="toggleActive('performance-cycles', c)" />
                            </td>
                            <td class="py-2 text-right">
                                <Button variant="ghost" size="icon" @click="destroy('performance-cycles', c.id, `${formatNumber(c.value)} ${c.unit}`)">
                                    <Trash2 class="h-4 w-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <form class="flex flex-wrap items-end gap-2 rounded-lg border bg-muted/30 p-3" @submit.prevent="submitCycle">
                    <div><label class="text-xs">Érték *</label><Input v-model.number="cycleForm.value" type="number" min="1" required class="mt-1 h-8 w-28" /></div>
                    <div>
                        <label class="text-xs">Egység *</label>
                        <select v-model="cycleForm.unit" class="mt-1 h-8 w-32 rounded-md border border-input bg-background px-2 text-sm">
                            <option value="ora">üzemóra</option>
                            <option value="db">darab</option>
                        </select>
                    </div>
                    <Button type="submit" size="sm" :disabled="cycleForm.processing"><Plus class="mr-1 h-3.5 w-3.5" />Hozzáadás</Button>
                </form>
            </div>

            <!-- Szakirányok / intézkedés-típusok (közös minta) -->
            <div v-for="sectionKey in ['specializations', 'action-types']" v-show="activeSection === sectionKey" :key="sectionKey" class="flex max-w-3xl flex-col gap-4">
                <table class="w-full text-sm">
                    <thead class="border-b text-left">
                        <tr>
                            <th class="py-2 font-medium">Megnevezés</th>
                            <th class="py-2 font-medium text-center">Aktív</th>
                            <th class="py-2 font-medium text-right">Művelet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="item in sectionKey === 'specializations' ? specializations : actionTypes" :key="item.id" :class="!item.active ? 'opacity-50' : ''">
                            <td class="py-2">{{ item.name }}</td>
                            <td class="py-2 text-center">
                                <input type="checkbox" :checked="item.active" class="h-4 w-4" @change="toggleActive(sectionKey, item)" />
                            </td>
                            <td class="py-2 text-right">
                                <Button variant="ghost" size="icon" @click="destroy(sectionKey, item.id, item.name)">
                                    <Trash2 class="h-4 w-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <form class="flex flex-wrap items-end gap-2 rounded-lg border bg-muted/30 p-3" @submit.prevent="submitNamed(sectionKey)">
                    <div><label class="text-xs">Megnevezés *</label><Input v-model="nameForm.name" required class="mt-1 h-8" /></div>
                    <Button type="submit" size="sm" :disabled="nameForm.processing"><Plus class="mr-1 h-3.5 w-3.5" />Hozzáadás</Button>
                </form>
            </div>

            <!-- Hibacsoportok és hibatípusok -->
            <div v-show="activeSection === 'error-groups'" class="flex max-w-4xl flex-col gap-4">
                <p class="text-sm text-muted-foreground">
                    A hibatípusok hibacsoportonként (gépcsaládonként) szervezettek. Az eseti javítás rögzítésekor a gép hibacsoportjának megfelelő hibatípusok közül lehet választani.
                </p>
                <div v-for="group in errorGroups" :key="group.id" class="rounded-lg border">
                    <div class="flex items-center justify-between border-b bg-muted/30 px-4 py-2">
                        <span class="font-semibold"><span class="font-mono">{{ group.code }}</span> – {{ group.name }}</span>
                        <Button variant="ghost" size="icon" class="h-8 w-8" @click="destroy('error-groups', group.id, group.name)">
                            <Trash2 class="h-4 w-4 text-destructive" />
                        </Button>
                    </div>
                    <div class="p-3">
                        <table class="w-full text-sm">
                            <tbody class="divide-y">
                                <tr v-for="et in group.error_types" :key="et.id" :class="!et.active ? 'opacity-50' : ''">
                                    <td class="py-1.5 font-mono">{{ et.code }}</td>
                                    <td class="py-1.5">{{ et.name }}</td>
                                    <td class="py-1.5 text-right">
                                        <Button variant="ghost" size="icon" class="h-7 w-7" @click="destroy('error-types', et.id, et.name)">
                                            <Trash2 class="h-3.5 w-3.5 text-destructive" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="!group.error_types.length">
                                    <td colspan="3" class="py-2 text-muted-foreground">Nincs hibatípus a csoportban.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <form class="flex flex-wrap items-end gap-2 rounded-lg border bg-muted/30 p-3" @submit.prevent="submitErrorType">
                    <div>
                        <label class="text-xs">Hibacsoport *</label>
                        <select v-model="errorTypeForm.error_group_id" required class="mt-1 h-8 rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null" disabled>válasszon...</option>
                            <option v-for="g in errorGroups" :key="g.id" :value="g.id">{{ g.code }} – {{ g.name }}</option>
                        </select>
                    </div>
                    <div><label class="text-xs">Kód *</label><Input v-model="errorTypeForm.code" required maxlength="20" class="mt-1 h-8 w-24" /></div>
                    <div><label class="text-xs">Hibatípus megnevezése *</label><Input v-model="errorTypeForm.name" required class="mt-1 h-8" /></div>
                    <Button type="submit" size="sm" :disabled="errorTypeForm.processing"><Plus class="mr-1 h-3.5 w-3.5" />Hibatípus hozzáadása</Button>
                </form>

                <form class="flex flex-wrap items-end gap-2 rounded-lg border bg-muted/30 p-3" @submit.prevent="submitErrorGroup">
                    <div><label class="text-xs">Kód *</label><Input v-model="errorGroupForm.code" required maxlength="10" class="mt-1 h-8 w-20" /></div>
                    <div><label class="text-xs">Hibacsoport megnevezése *</label><Input v-model="errorGroupForm.name" required class="mt-1 h-8" /></div>
                    <Button type="submit" size="sm" :disabled="errorGroupForm.processing"><Plus class="mr-1 h-3.5 w-3.5" />Hibacsoport hozzáadása</Button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
