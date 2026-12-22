<?php

namespace App\Http\Controllers;

use App\Models\Part;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PartImportController extends Controller
{
    /**
     * Alkatrészek importálása Excel/CSV fájlból.
     * Oszlopok: item_number, name, category, type, unit, unit_price, currency,
     * stock, reorder_level, storage_location
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $rows = Excel::toArray(null, $request->file('file'))[0] ?? [];

        if (count($rows) < 2) {
            return back()->with('error', 'A fájl üres vagy nem tartalmaz adatsorokat.');
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $row) {
            $data = array_combine($header, array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row));

            if (empty($data['item_number']) || empty($data['name'])) {
                $skipped++;
                continue;
            }

            $attributes = [
                'name' => $data['name'],
                'category' => $data['category'] ?? null,
                'type' => $data['type'] ?? null,
                'unit' => $data['unit'] ?? 'db',
                'unit_price' => is_numeric($data['unit_price'] ?? null) ? (float) $data['unit_price'] : 0,
                'currency' => in_array(strtoupper($data['currency'] ?? ''), ['HUF', 'EUR']) ? strtoupper($data['currency']) : 'HUF',
                'stock' => is_numeric($data['stock'] ?? null) ? (float) $data['stock'] : 0,
                'reorder_level' => is_numeric($data['reorder_level'] ?? null) ? (float) $data['reorder_level'] : 0,
                'storage_location' => $data['storage_location'] ?? null,
                'stock_controlled' => true,
            ];

            $existing = Part::where('item_number', $data['item_number'])->first();
            if ($existing) {
                $existing->update($attributes);
                $updated++;
            } else {
                Part::create(['item_number' => $data['item_number'], ...$attributes]);
                $imported++;
            }
        }

        $message = "{$imported} új alkatrész importálva, {$updated} frissítve.";
        if ($skipped) {
            $message .= " {$skipped} sor kihagyva (hiányzó adat).";
        }

        return back()->with('success', $message);
    }
}
