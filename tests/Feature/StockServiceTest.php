<?php

use App\Models\Machine;
use App\Models\Part;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createWorkOrder(): WorkOrder
{
    $machine = Machine::create([
        'asset_number' => 'T-' . uniqid(),
        'name' => 'Teszt gép',
        'active' => true,
    ]);

    return WorkOrder::create([
        'type' => 'unplanned',
        'machine_id' => $machine->id,
        'work_date' => now()->toDateString(),
        'repair_minutes' => 30,
        'user_id' => User::factory()->create()->id,
    ]);
}

test('a felhasznált alkatrész levonódik a készletről', function () {
    $part = Part::create([
        'item_number' => 'ALK-' . uniqid(),
        'name' => 'Szűrő',
        'unit' => 'db',
        'stock' => 10,
    ]);

    $workOrder = createWorkOrder();
    $service = new StockService;
    $service->attachParts($workOrder, [
        ['part_id' => $part->id, 'quantity' => 3, 'usage_type' => 'used'],
    ]);

    expect($part->fresh()->stock)->toBe('7.00');
    expect($workOrder->parts()->count())->toBe(1);
});

test('a rendelendő alkatrész nem módosítja a készletet, de rendelési igényként megjelenik', function () {
    $part = Part::create([
        'item_number' => 'ALK-' . uniqid(),
        'name' => 'Szíj',
        'unit' => 'db',
        'stock' => 5,
    ]);

    $workOrder = createWorkOrder();
    $service = new StockService;
    $service->attachParts($workOrder, [
        ['part_id' => $part->id, 'quantity' => 2, 'usage_type' => 'to_order'],
    ]);

    expect((float) $part->fresh()->stock)->toBe(5.0);
    $wop = $workOrder->parts()->first();
    expect($wop->usage_type)->toBe('to_order');
    expect($wop->ordered)->toBeFalse();
    expect($wop->received)->toBeFalse();
});
