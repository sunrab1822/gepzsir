<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';

defineProps<{
    machines: {
        id: number;
        asset_number: string;
        name: string;
        type: string | null;
        cost_center: string | null;
        uses_hours: boolean;
        uses_pieces: boolean;
        last_hours: string | null;
        last_pieces: string | null;
    }[];
    today: string;
}>();

function printPage() {
    window.print();
}
</script>

<template>
    <Head title="Számláló-leolvasó űrlap" />

    <div class="min-h-screen bg-white text-black">
        <div class="mx-auto max-w-4xl p-6 print:p-0">
            <div class="mb-6 flex items-center justify-between print:hidden">
                <Button variant="outline" as-child>
                    <Link href="/counter-readings">← Vissza</Link>
                </Button>
                <Button @click="printPage">
                    <Printer class="mr-2 h-4 w-4" />
                    Nyomtatás
                </Button>
            </div>

            <h1 class="mb-1 text-2xl font-bold">Számláló-leolvasó űrlap</h1>
            <p class="mb-4 text-sm">Leolvasás dátuma: {{ new Date(today).toLocaleDateString('hu-HU') }} · Leolvasó neve: ______________________</p>

            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b-2 border-black text-left">
                        <th class="py-2">Leltári szám</th>
                        <th class="py-2">Gép megnevezése</th>
                        <th class="py-2">Típus</th>
                        <th class="py-2 text-right">Előző üzemóra</th>
                        <th class="py-2 text-right">Előző darabszám</th>
                        <th class="w-28 py-2">Üzemóra-állás</th>
                        <th class="w-28 py-2">Darabszám-állás</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="machine in machines" :key="machine.id" class="border-b border-gray-400">
                        <td class="py-2.5 font-mono">{{ machine.asset_number }}</td>
                        <td class="py-2.5">{{ machine.name }}</td>
                        <td class="py-2.5">{{ machine.type ?? '–' }}</td>
                        <td class="py-2.5 text-right">{{ machine.uses_hours ? machine.last_hours ?? '–' : '' }}</td>
                        <td class="py-2.5 text-right">{{ machine.uses_pieces ? machine.last_pieces ?? '–' : '' }}</td>
                        <td class="py-2.5"><div v-if="machine.uses_hours" class="h-6 border-b border-black"></div></td>
                        <td class="py-2.5"><div v-if="machine.uses_pieces" class="h-6 border-b border-black"></div></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<style>
@media print {
    @page {
        margin: 1.5cm;
    }
}
</style>
