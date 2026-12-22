<?php

namespace App\Services;

use App\Models\Part;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Raktárkészlet-mozgások kezelése.
 */
class StockService
{
    /**
     * Munkalaphoz tartozó anyagfelhasználás/rendelési igény rögzítése.
     * A felhasznált anyagok levonásra kerülnek a készletből; a készlet nem
     * mehet negatívba.
     *
     * @param  array<int, array{part_id: int, quantity: float, usage_type: string}>  $items
     *
     * @throws ValidationException
     */
    public function attachParts(WorkOrder $workOrder, array $items): void
    {
        DB::transaction(function () use ($workOrder, $items) {
            foreach ($items as $item) {
                $part = Part::lockForUpdate()->findOrFail($item['part_id']);
                $quantity = (float) $item['quantity'];

                if ($item['usage_type'] === 'used') {
                    if ($quantity > (float) $part->stock) {
                        throw ValidationException::withMessages([
                            'parts' => "A(z) {$part->item_number} - {$part->name} alkatrészből a készleten csak {$part->stock} {$part->unit} van, {$quantity} nem használható fel.",
                        ]);
                    }
                    $part->decrement('stock', $quantity);
                }

                $workOrder->parts()->create([
                    'part_id' => $part->id,
                    'quantity' => $quantity,
                    'usage_type' => $item['usage_type'],
                ]);
            }
        });
    }

    /**
     * Megrendelés rögzítése: a rendelés alatt álló mennyiség növelése.
     */
    public function placeOrder(Part $part, float $quantity): void
    {
        $part->increment('on_order_qty', $quantity);
    }

    /**
     * Beérkeztetés: készlet növelése, rendelés alatt álló mennyiség csökkentése.
     */
    public function receive(Part $part, float $quantity): void
    {
        $part->increment('stock', $quantity);
        $part->decrement('on_order_qty', min($quantity, (float) $part->on_order_qty));
    }
}
