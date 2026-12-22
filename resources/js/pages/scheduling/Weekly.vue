<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRightLeft, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Draft {
    id: number;
    planned_minutes: number;
    assigned_date: string | null;
    status: string;
    machine: { id: number; asset_number: string; name: string } | null;
    frequency: { id: number; code: string; name: string } | null;
}

const props = defineProps<{
    year: number;
    week: number;
    days: string[];
    drafts: Draft[];
    loads: Record<string, number>;
    availableWeeks: { year: number; week: number; cnt: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Ütemezés', href: '/scheduling' },
    { title: 'Heti szétosztás', href: '#' },
];

const dayNames = ['Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap'];

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('hu-HU', { month: '2-digit', day: '2-digit' });
}

const undatedDrafts = computed(() => props.drafts.filter((d) => !d.assigned_date));

function draftsForDay(date: string): Draft[] {
    return props.drafts.filter((d) => d.assigned_date === date);
}

function assignDate(draft: Draft, date: string | null) {
    router.put(`/scheduling/drafts/${draft.id}`, { assigned_date: date }, { preserveScroll: true });
}

function destroyDraft(draft: Draft) {
    if (confirm('Biztosan törli a tervezet-tételt?')) {
        router.delete(`/scheduling/drafts/${draft.id}`, { preserveScroll: true });
    }
}

function transfer() {
    const datedCount = props.drafts.filter((d) => d.assigned_date).length;
    if (!datedCount) {
        alert('Nincs bedátumozott tétel – előbb ossza ki a tételeket napokra!');
        return;
    }
    if (confirm(`A bedátumozott tételek (${datedCount} db) áttöltődnek a végleges ütemezésbe. Folytatja?`)) {
        router.post('/scheduling/transfer', { year: props.year, week: props.week }, { preserveScroll: true });
    }
}

function selectWeek(e: Event) {
    const value = (e.target as HTMLSelectElement).value;
    const [year, week] = value.split('-').map(Number);
    router.get('/scheduling/weekly', { year, week }, { preserveState: true });
}

function shiftWeek(weeks: number) {
    const current = new Date(props.days[0]);
    current.setDate(current.getDate() + weeks * 7);
    // ISO hét számítás
    const d = new Date(Date.UTC(current.getFullYear(), current.getMonth(), current.getDate()));
    const dayNum = d.getUTCDay() || 7;
    d.setUTCDate(d.getUTCDate() + 4 - dayNum);
    const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
    const weekNo = Math.ceil(((d.getTime() - yearStart.getTime()) / 86400000 + 1) / 7);
    router.get('/scheduling/weekly', { year: d.getUTCFullYear(), week: weekNo }, { preserveState: true });
}
</script>

<template>
    <Head title="Heti szétosztás" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Heti szétosztás – {{ year }}. év {{ week }}. hét</h1>
                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" @click="shiftWeek(-1)">← Előző hét</Button>
                    <select v-if="availableWeeks.length" class="h-9 rounded-md border border-input bg-background px-2 text-sm" :value="`${year}-${week}`" @change="selectWeek">
                        <option v-if="!availableWeeks.some((w) => w.year === year && w.week === week)" :value="`${year}-${week}`">{{ year }}. {{ week }}. hét</option>
                        <option v-for="w in availableWeeks" :key="`${w.year}-${w.week}`" :value="`${w.year}-${w.week}`">
                            {{ w.year }}. {{ w.week }}. hét ({{ w.cnt }} tétel)
                        </option>
                    </select>
                    <Button variant="outline" size="sm" @click="shiftWeek(1)">Következő hét →</Button>
                    <Button @click="transfer">
                        <ArrowRightLeft class="mr-2 h-4 w-4" />
                        Áttöltés az ütemezésbe
                    </Button>
                </div>
            </div>

            <p class="text-sm text-muted-foreground">
                Az automatikus ütemezés hetekre generálja a tételeket. Itt oszthatók ki napokra – a napok alatt látható a már véglegesített terhelés. A nap kiválasztása után a tételek az „Áttöltés” gombbal kerülnek a végleges ütemezésbe.
            </p>

            <!-- Bedátumozatlan tételek -->
            <div class="rounded-lg border p-4">
                <h2 class="mb-3 font-semibold">Bedátumozatlan tételek ({{ undatedDrafts.length }})</h2>
                <div class="flex flex-col gap-2">
                    <div v-for="draft in undatedDrafts" :key="draft.id" class="flex flex-wrap items-center gap-3 rounded-md border bg-muted/30 px-3 py-2 text-sm">
                        <span class="font-mono font-medium">{{ draft.machine?.asset_number }}</span>
                        <span>{{ draft.machine?.name }}</span>
                        <span class="rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">{{ draft.frequency?.code }} – {{ draft.frequency?.name }}</span>
                        <span class="text-muted-foreground">{{ draft.planned_minutes }} perc</span>
                        <span class="flex-1"></span>
                        <label class="flex items-center gap-1 text-xs text-muted-foreground">
                            Nap:
                            <select class="h-8 rounded-md border border-input bg-background px-1 text-xs" :value="draft.assigned_date ?? ''" @change="(e: Event) => assignDate(draft, (e.target as HTMLSelectElement).value || null)">
                                <option value="">–</option>
                                <option v-for="(day, i) in days" :key="day" :value="day">{{ dayNames[i] }} {{ formatDate(day) }}</option>
                            </select>
                        </label>
                        <Button variant="ghost" size="icon" class="h-8 w-8" @click="destroyDraft(draft)">
                            <Trash2 class="h-4 w-4 text-destructive" />
                        </Button>
                    </div>
                    <p v-if="!undatedDrafts.length" class="text-sm text-muted-foreground">Minden tétel napokra van osztva – vagy még nincs generálva ehhez a héthez.</p>
                </div>
            </div>

            <!-- Napi bontás -->
            <div class="grid grid-cols-1 gap-3 md:grid-cols-7">
                <div v-for="(day, i) in days" :key="day" class="flex flex-col rounded-lg border" :class="i >= 5 ? 'bg-muted/30' : ''">
                    <div class="border-b px-3 py-2">
                        <div class="text-sm font-semibold">{{ dayNames[i] }}</div>
                        <div class="text-xs text-muted-foreground">{{ formatDate(day) }}</div>
                        <div v-if="loads[day]" class="mt-1 text-xs">
                            <span class="rounded bg-green-100 px-1.5 py-0.5 text-green-800 dark:bg-green-900/30 dark:text-green-400">ütemezve: {{ loads[day] }} p</span>
                        </div>
                    </div>
                    <div class="flex flex-1 flex-col gap-1 p-2">
                        <div v-for="draft in draftsForDay(day)" :key="draft.id" class="rounded border bg-background px-2 py-1 text-xs">
                            <div class="flex items-center justify-between gap-1">
                                <span class="font-mono font-medium">{{ draft.machine?.asset_number }}</span>
                                <div class="flex items-center gap-1">
                                    <span class="text-muted-foreground">{{ draft.planned_minutes }}p</span>
                                    <button class="text-muted-foreground hover:text-foreground" title="Visszavonás" @click="assignDate(draft, null)">✕</button>
                                </div>
                            </div>
                            <div class="truncate" :title="draft.machine?.name ?? ''">{{ draft.machine?.name }}</div>
                            <div class="text-muted-foreground">{{ draft.frequency?.code }}</div>
                        </div>
                        <p v-if="!draftsForDay(day).length" class="p-1 text-center text-xs text-muted-foreground">–</p>
                    </div>
                </div>
            </div>

            <div>
                <Button variant="outline" as-child>
                    <Link href="/scheduling">← Vissza a napi ütemezéshez</Link>
                </Button>
            </div>
        </div>
    </AppLayout>
</template>
