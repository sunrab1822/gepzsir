<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class MachineImportController extends Controller
{
    /**
     * Gépek importálása Excel/CSV fájlból.
     * Oszlopok: asset_number, name, type, manufacturer, serial_number,
     * production_year, plant, plant_unit, cost_center, warranty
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
        $skipped = 0;
        $errors = [];

        foreach (array_slice($rows, 1) as $index => $row) {
            $data = array_combine($header, array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row));

            if (empty($data['asset_number']) || empty($data['name'])) {
                $skipped++;
                continue;
            }

            if (Machine::where('asset_number', $data['asset_number'])->exists()) {
                $errors[] = ($index + 2) . ". sor: a(z) {$data['asset_number']} leltári szám már létezik";
                continue;
            }

            Machine::create([
                'asset_number' => $data['asset_number'],
                'name' => $data['name'],
                'type' => $data['type'] ?? null,
                'manufacturer' => $data['manufacturer'] ?? null,
                'serial_number' => isset($data['serial_number']) ? (string) $data['serial_number'] : null,
                'production_year' => isset($data['production_year']) ? substr((string) $data['production_year'], 0, 4) : null,
                'plant' => $data['plant'] ?? null,
                'plant_unit' => $data['plant_unit'] ?? null,
                'cost_center' => $data['cost_center'] ?? null,
                'warranty' => $data['warranty'] ?? null,
            ]);
            $imported++;
        }

        $message = "{$imported} gép importálva.";
        if ($skipped) {
            $message .= " {$skipped} sor kihagyva (hiányzó adat).";
        }
        if ($errors) {
            $message .= ' Hibák: ' . implode('; ', array_slice($errors, 0, 5));
        }

        return back()->with($imported > 0 ? 'success' : 'error', $message);
    }
}
