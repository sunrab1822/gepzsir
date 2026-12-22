<?php

namespace App\Http\Controllers;

use App\Models\MaterialReceipt;
use App\Models\Part;
use App\Models\Partner;
use App\Models\WorkOrderPart;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    /**
     * Raktárkészlet-ellenőrzés: rendelendő / rendelés alatt / teljes készlet.
     */
    public function index(Request $request): Response
    {
        $tab = $request->input('tab', 'reorder');

        $reorderParts = Part::with('partner')
            ->where('stock_controlled', true)
            ->whereColumn('stock', '<', 'reorder_level')
            ->where('on_order_qty', '<=', 0)
            ->orderBy('item_number')
            ->get();

        $onOrderParts = Part::with('partner')
            ->where('on_order_qty', '>', 0)
            ->orderBy('item_number')
            ->get();

        $allParts = Part::with('partner')
            ->when($request->storage_location, fn ($q, $loc) => $q->where('storage_location', $loc))
            ->orderBy('item_number')
            ->get();

        // rendelési igények a munkalapokról (to_order típusú, még nem rendelt)
        $orderRequests = WorkOrderPart::with(['part.partner', 'workOrder.machine'])
            ->where('usage_type', 'to_order')
            ->where('received', false)
            ->orderByDesc('created_at')
            ->get();

        $receipts = MaterialReceipt::with(['partner', 'items.part'])
            ->orderByDesc('received_at')
            ->limit(20)
            ->get();

        return Inertia::render('stock/Index', [
            'tab' => $tab,
            'reorderParts' => $reorderParts,
            'onOrderParts' => $onOrderParts,
            'allParts' => $allParts,
            'orderRequests' => $orderRequests,
            'receipts' => $receipts,
            'storageLocations' => Part::whereNotNull('storage_location')->distinct()->orderBy('storage_location')->pluck('storage_location'),
            'filters' => $request->only(['storage_location']),
            'suppliers' => Partner::where('is_supplier', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Megrendelés rögzítése: a rendelés alatt álló mennyiség növelése.
     */
    public function order(Request $request, Part $part)
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        $part->increment('on_order_qty', (float) $data['quantity']);

        return back()->with('success', "Megrendelve: {$data['quantity']} {$part->unit} – {$part->name}");
    }

    /**
     * Munkalap-rendelési igény megrendelve/beérkezett jelölésének váltása.
     */
    public function toggleOrderRequest(Request $request, WorkOrderPart $workOrderPart)
    {
        $data = $request->validate([
            'field' => ['required', 'in:ordered,received'],
        ]);

        $workOrderPart->update([$data['field'] => ! $workOrderPart->{$data['field']}]);

        return back()->with('success', 'Rendelési igény állapota frissítve.');
    }

    /**
     * Alkatrészek beérkeztetése szállítólevél alapján.
     */
    public function storeReceipt(Request $request)
    {
        $data = $request->validate([
            'delivery_note_number' => ['required', 'string', 'max:255', 'unique:material_receipts,delivery_note_number'],
            'partner_id' => ['required', 'exists:partners,id'],
            'receiver_name' => ['required', 'string', 'max:255'],
            'received_at' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.part_id' => ['required', 'exists:parts,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $receipt = MaterialReceipt::create([
                'delivery_note_number' => $data['delivery_note_number'],
                'partner_id' => $data['partner_id'],
                'receiver_name' => $data['receiver_name'],
                'received_at' => $data['received_at'],
                'user_id' => $request->user()->id,
            ]);

            foreach ($data['items'] as $item) {
                $receipt->items()->create([
                    'part_id' => $item['part_id'],
                    'quantity' => $item['quantity'],
                ]);

                $part = Part::findOrFail($item['part_id']);
                $part->increment('stock', (float) $item['quantity']);
                $part->decrement('on_order_qty', min((float) $item['quantity'], (float) $part->on_order_qty));
            }

            // ha a beérkezett alkatrész munkalap-rendelési igényhez is köthető, azokat beérkezettnek jelöljük
            foreach ($data['items'] as $item) {
                WorkOrderPart::where('part_id', $item['part_id'])
                    ->where('usage_type', 'to_order')
                    ->where('ordered', true)
                    ->where('received', false)
                    ->update(['received' => true]);
            }
        });

        return back()->with('success', 'Beérkeztetés rögzítve, a készletek frissültek.');
    }
}
