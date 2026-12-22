<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { PackagePlus, ShoppingCart, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Part {
    id: number;
    item_number: string;
    name: string;
    unit: string;
    stock: string;
    on_order_qty: string;
    reorder_level: string | null;
    unit_price: string | null;
    currency: string;
    storage_location: string | null;
    partner: { id: number; name: string } | null;
}

interface OrderRequest {
    id: number;
    quantity: string;
    ordered: boolean;
    received: boolean;
    part: Part;
    work_order: { id: number; machine: { asset_number: string; name: string } | null } | null;
}

interface Receipt {
    id: number;
    delivery_note_number: string;
    receiver_name: string;
    received_at: string;
    partner: { name: string } | null;
    items: { id: number; quantity: string; part: { item_number: string; name: string; unit: string } }[];
}

const props = defineProps<{
    tab: string;
    reorderParts: Part[];
    onOrderParts: Part[];
    allParts: Part[];
    orderRequests: OrderRequest[];
    receipts: Receipt[];
    storageLocations: string[];
    filters: { storage_location?: string };
    suppliers: { id: number; name: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Raktár', href: '/stock' }];

const tabs = [
    { key: 'reorder', label: 'Rendelendő' },
    { key: 'onorder', label: 'Rendelés alatt' },
    { key: 'all', label: 'Teljes készlet' },
    { key: 'requests', label: 'Munkalap-rendelési igények' },
    { key: 'receipts', label: 'Beérkeztetések' },
];

const activeTab = ref(props.tab || 'reorder');

function switchTab(key: string) {
    activeTab.value = key;
    router.get('/stock', { tab: key }, { preserveState: true, replace: true, preserveScroll: true });
}

function formatNumber(value: string | null): string {
    if (!value) return '0';
    return new Intl.NumberFormat('hu-HU').format(parseFloat(value));
}

function formatPrice(value: string | null, currency: string): string {
    if (!value) return '–';
    return new Intl.NumberFormat('hu-HU', { style: 'currency', currency, maximumFractionDigits: 0 }).format(parseFloat(value));
}

function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('hu-HU');
}

// --- Megrendelés ---
const orderingPart = ref<Part | null>(null);
const orderForm = useForm({ quantity: 1 });

function startOrder(part: Part) {
    orderingPart.value = part;
    orderForm.quantity = Math.max(1, (parseFloat(part.reorder_level ?? '0') || 1) * 2 - parseFloat(part.stock));
}

function submitOrder() {
    if (!orderingPart.value) return;
    orderForm.post(`/stock/${orderingPart.value.id}/order`, {
        preserveScroll: true,
        onSuccess: () => (orderingPart.value = null),
    });
}

// --- Rendelési igény állapotváltás ---
function toggleRequest(id: number, field: 'ordered' | 'received') {
    router.post(`/stock/order-requests/${id}/toggle`, { field }, { preserveScroll: true });
}

// --- Beérkeztetés ---
const showReceiptForm = ref(false);
const receiptForm = useForm({
    delivery_note_number: '',
    partner_id: null as number | null,
    receiver_name: '',
    received_at: new Date().toISOString().slice(0, 10),
    items: [{ part_id: null as number | null, quantity: 1 }],
});

function addReceiptItem() {
    receiptForm.items.push({ part_id: null, quantity: 1 });
}

function removeReceiptItem(index: number) {
    receiptForm.items.splice(index, 1);
}

function submitReceipt() {
    receiptForm.post('/stock/receipts', {
        preserveScroll: true,
        onSuccess: () => {
            showReceiptForm.value = false;
            receiptForm.reset();
            receiptForm.received_at = new Date().toISOString().slice(0, 10);
            receiptForm.items = [{ part_id: null, quantity: 1 }];
        },
    });
}

const allPartOptions = computed(() => props.allParts);

const locationFilter = ref(props.filters.storage_location ?? '');

function filterLocation() {
    router.get('/stock', { tab: activeTab.value, storage_location: locationFilter.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <Head title="Raktár – készlet-ellenőrzés" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Raktár – készlet-ellenőrzés</h1>
                <Button @click="showReceiptForm = !showReceiptForm">
                    <PackagePlus class="mr-2 h-4 w-4" />
                    Beérkeztetés rögzítése
                </Button>
            </div>

            <!-- Beérkeztetés űrlap -->
            <form v-if="showReceiptForm" class="rounded-lg border bg-muted/30 p-4" @submit.prevent="submitReceipt">
                <h2 class="mb-3 font-semibold">Anyagbeérkeztetés szállítólevél alapján</h2>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                    <div>
                        <Label>Szállítólevél száma *</Label>
                        <Input v-model="receiptForm.delivery_note_number" required class="mt-1" />
                        <InputError :message="receiptForm.errors.delivery_note_number" />
                    </div>
                    <div>
                        <Label>Beszállító *</Label>
                        <select v-model="receiptForm.partner_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                            <option :value="null" disabled>válasszon...</option>
                            <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <InputError :message="receiptForm.errors.partner_id" />
                    </div>
                    <div>
                        <Label>Átvevő neve *</Label>
                        <Input v-model="receiptForm.receiver_name" required class="mt-1" />
                    </div>
                    <div>
                        <Label>Beérkezés dátuma *</Label>
                        <Input v-model="receiptForm.received_at" type="date" required class="mt-1" />
                    </div>
                </div>
                <div class="mt-3 flex flex-col gap-2">
                    <div v-for="(item, index) in receiptForm.items" :key="index" class="flex items-end gap-2">
                        <div class="flex-1">
                            <Label>Alkatrész *</Label>
                            <select v-model="item.part_id" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                                <option :value="null" disabled>válasszon...</option>
                                <option v-for="p in allPartOptions" :key="p.id" :value="p.id">{{ p.item_number }} – {{ p.name }}</option>
                            </select>
                        </div>
                        <div class="w-32">
                            <Label>Mennyiség *</Label>
                            <Input v-model.number="item.quantity" type="number" step="0.01" min="0.01" required class="mt-1" />
                        </div>
                        <Button type="button" variant="ghost" size="icon" :disabled="receiptForm.items.length <= 1" @click="removeReceiptItem(index)">
                            <X class="h-4 w-4" />
                        </Button>
                    </div>
                    <InputError :message="receiptForm.errors.items" />
                    <div class="flex gap-2">
                        <Button type="button" variant="outline" size="sm" @click="addReceiptItem">+ Tétel hozzáadása</Button>
                        <Button type="submit" size="sm" :disabled="receiptForm.processing">Beérkeztetés mentése</Button>
                        <Button type="button" variant="ghost" size="sm" @click="showReceiptForm = false">Mégse</Button>
                    </div>
                </div>
            </form>

            <!-- Fülek -->
            <div class="flex flex-wrap gap-1 border-b">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    class="rounded-t-md px-4 py-2 text-sm font-medium transition-colors"
                    :class="activeTab === tab.key ? 'border border-b-0 bg-background text-primary' : 'text-muted-foreground hover:bg-accent'"
                    @click="switchTab(tab.key)"
                >
                    {{ tab.label }}
                    <span v-if="tab.key === 'reorder' && reorderParts.length" class="ml-1 rounded-full bg-red-100 px-1.5 text-xs text-red-700 dark:bg-red-900/40 dark:text-red-400">{{ reorderParts.length }}</span>
                    <span v-if="tab.key === 'requests' && orderRequests.length" class="ml-1 rounded-full bg-amber-100 px-1.5 text-xs text-amber-700 dark:bg-amber-900/40 dark:text-amber-400">{{ orderRequests.length }}</span>
                </button>
            </div>

            <!-- Rendelendő -->
            <div v-if="activeTab === 'reorder'" class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Cikkszám</th>
                            <th class="px-4 py-3 font-medium">Megnevezés</th>
                            <th class="px-4 py-3 font-medium text-right">Készlet</th>
                            <th class="px-4 py-3 font-medium text-right">Rendelési szint</th>
                            <th class="px-4 py-3 font-medium">Beszállító</th>
                            <th class="px-4 py-3 font-medium">Egységár</th>
                            <th class="px-4 py-3 font-medium text-right">Művelet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="part in reorderParts" :key="part.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono">{{ part.item_number }}</td>
                            <td class="px-4 py-3">{{ part.name }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-red-600 dark:text-red-400">{{ formatNumber(part.stock) }} {{ part.unit }}</td>
                            <td class="px-4 py-3 text-right">{{ formatNumber(part.reorder_level) }}</td>
                            <td class="px-4 py-3">{{ part.partner?.name }}</td>
                            <td class="px-4 py-3">{{ formatPrice(part.unit_price, part.currency) }}</td>
                            <td class="px-4 py-3 text-right">
                                <Button size="sm" variant="outline" @click="startOrder(part)">
                                    <ShoppingCart class="mr-1 h-3.5 w-3.5" />
                                    Megrendelés
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="!reorderParts.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Nincs rendelendő alkatrész – minden készlet a rendelési szint felett van.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Rendelés alatt -->
            <div v-if="activeTab === 'onorder'" class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Cikkszám</th>
                            <th class="px-4 py-3 font-medium">Megnevezés</th>
                            <th class="px-4 py-3 font-medium text-right">Rendelt mennyiség</th>
                            <th class="px-4 py-3 font-medium text-right">Jelenlegi készlet</th>
                            <th class="px-4 py-3 font-medium">Beszállító</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="part in onOrderParts" :key="part.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono">{{ part.item_number }}</td>
                            <td class="px-4 py-3">{{ part.name }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ formatNumber(part.on_order_qty) }} {{ part.unit }}</td>
                            <td class="px-4 py-3 text-right">{{ formatNumber(part.stock) }} {{ part.unit }}</td>
                            <td class="px-4 py-3">{{ part.partner?.name }}</td>
                        </tr>
                        <tr v-if="!onOrderParts.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Nincs rendelés alatt álló alkatrész.</td>
                        </tr>
                    </tbody>
                </table>
                <p class="border-t bg-muted/30 px-4 py-2 text-xs text-muted-foreground">A beérkezést a „Beérkeztetés rögzítése” gombbal, szállítólevél alapján lehet rögzíteni – ekkor a készlet automatikusan nő, a rendelés alatt álló mennyiség csökken.</p>
            </div>

            <!-- Teljes készlet -->
            <div v-if="activeTab === 'all'">
                <div class="mb-3 flex items-center gap-2">
                    <Label>Raktárhely szerint:</Label>
                    <select v-model="locationFilter" class="h-9 rounded-md border border-input bg-background px-2 text-sm" @change="filterLocation">
                        <option value="">Összes</option>
                        <option v-for="loc in storageLocations" :key="loc" :value="loc">{{ loc }}</option>
                    </select>
                </div>
                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">Cikkszám</th>
                                <th class="px-4 py-3 font-medium">Megnevezés</th>
                                <th class="px-4 py-3 font-medium text-right">Készlet</th>
                                <th class="px-4 py-3 font-medium text-right">Rendelés alatt</th>
                                <th class="px-4 py-3 font-medium">Raktárhely</th>
                                <th class="px-4 py-3 font-medium">Beszállító</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="part in allParts" :key="part.id" class="hover:bg-muted/30">
                                <td class="px-4 py-3 font-mono">{{ part.item_number }}</td>
                                <td class="px-4 py-3">{{ part.name }}</td>
                                <td class="px-4 py-3 text-right">{{ formatNumber(part.stock) }} {{ part.unit }}</td>
                                <td class="px-4 py-3 text-right">{{ formatNumber(part.on_order_qty) }}</td>
                                <td class="px-4 py-3">{{ part.storage_location }}</td>
                                <td class="px-4 py-3">{{ part.partner?.name }}</td>
                            </tr>
                            <tr v-if="!allParts.length">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Nincs alkatrész.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Munkalap-rendelési igények -->
            <div v-if="activeTab === 'requests'" class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Cikkszám</th>
                            <th class="px-4 py-3 font-medium">Megnevezés</th>
                            <th class="px-4 py-3 font-medium text-right">Mennyiség</th>
                            <th class="px-4 py-3 font-medium">Gép</th>
                            <th class="px-4 py-3 font-medium">Beszállító</th>
                            <th class="px-4 py-3 font-medium text-center">Megrendelve</th>
                            <th class="px-4 py-3 font-medium text-center">Beérkezett</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="req in orderRequests" :key="req.id" class="hover:bg-muted/30" :class="req.received ? 'opacity-50' : ''">
                            <td class="px-4 py-3 font-mono">{{ req.part.item_number }}</td>
                            <td class="px-4 py-3">{{ req.part.name }}</td>
                            <td class="px-4 py-3 text-right">{{ formatNumber(req.quantity) }} {{ req.part.unit }}</td>
                            <td class="px-4 py-3">{{ req.work_order?.machine ? `${req.work_order.machine.asset_number} – ${req.work_order.machine.name}` : '–' }}</td>
                            <td class="px-4 py-3">{{ req.part.partner?.name }}</td>
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" :checked="req.ordered" class="h-4 w-4 rounded border-input" @change="toggleRequest(req.id, 'ordered')" />
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" :checked="req.received" class="h-4 w-4 rounded border-input" @change="toggleRequest(req.id, 'received')" />
                            </td>
                        </tr>
                        <tr v-if="!orderRequests.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Nincs nyitott rendelési igény.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Beérkeztetések -->
            <div v-if="activeTab === 'receipts'" class="flex flex-col gap-3">
                <div v-for="receipt in receipts" :key="receipt.id" class="rounded-lg border p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold">{{ receipt.delivery_note_number }}</span>
                            <span class="ml-2 text-sm text-muted-foreground">{{ receipt.partner?.name }}</span>
                        </div>
                        <div class="text-sm text-muted-foreground">
                            {{ formatDate(receipt.received_at) }} · átvevő: {{ receipt.receiver_name }}
                        </div>
                    </div>
                    <ul class="mt-2 text-sm">
                        <li v-for="item in receipt.items" :key="item.id" class="flex gap-2">
                            <span class="font-mono">{{ item.part.item_number }}</span>
                            <span>{{ item.part.name }}</span>
                            <span class="text-muted-foreground">{{ formatNumber(item.quantity) }} {{ item.part.unit }}</span>
                        </li>
                    </ul>
                </div>
                <p v-if="!receipts.length" class="rounded-lg border px-4 py-8 text-center text-muted-foreground">Még nincs beérkeztetés rögzítve.</p>
            </div>
        </div>

        <!-- Megrendelés dialógus -->
        <div v-if="orderingPart" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="orderingPart = null">
            <form class="w-full max-w-sm rounded-lg border bg-background p-6 shadow-lg" @submit.prevent="submitOrder">
                <h3 class="mb-1 font-semibold">Megrendelés rögzítése</h3>
                <p class="mb-4 text-sm text-muted-foreground">{{ orderingPart.item_number }} – {{ orderingPart.name }}</p>
                <Label>Rendelt mennyiség ({{ orderingPart.unit }})</Label>
                <Input v-model.number="orderForm.quantity" type="number" step="0.01" min="0.01" required class="mt-1" />
                <p class="mt-2 text-xs text-muted-foreground">
                    Jelenlegi készlet: {{ formatNumber(orderingPart.stock) }} {{ orderingPart.unit }},
                    rendelési szint: {{ formatNumber(orderingPart.reorder_level) }} {{ orderingPart.unit }}
                </p>
                <div class="mt-4 flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="orderingPart = null">Mégse</Button>
                    <Button type="submit" :disabled="orderForm.processing">Megrendelés</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
