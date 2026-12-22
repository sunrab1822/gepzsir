<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PartController extends Controller
{
    public function index(Request $request): Response
    {
        $parts = Part::query()
            ->with('partner')
            ->when($request->search, function ($q) use ($request) {
                $q->where('item_number', 'like', "%{$request->search}%")
                    ->orWhere('name', 'like', "%{$request->search}%")
                    ->orWhere('category', 'like', "%{$request->search}%")
                    ->orWhere('type', 'like', "%{$request->search}%");
            })
            ->when($request->category, fn ($q, $category) => $q->where('category', $category))
            ->orderBy('item_number')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('parts/Index', [
            'parts' => $parts,
            'filters' => $request->only(['search', 'category']),
            'categories' => Part::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('parts/Form', [
            'part' => null,
            'partners' => Partner::where('is_supplier', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePart($request);
        $data['image'] = $this->storeImage($request);
        Part::create($data);

        return redirect()->route('parts.index')->with('success', 'Alkatrész rögzítve.');
    }

    public function edit(Part $part): Response
    {
        return Inertia::render('parts/Form', [
            'part' => $part,
            'partners' => Partner::where('is_supplier', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Part $part)
    {
        $data = $this->validatePart($request, $part);
        if ($request->hasFile('image')) {
            if ($part->image) {
                Storage::disk('public')->delete($part->image);
            }
            $data['image'] = $this->storeImage($request);
        } else {
            unset($data['image']);
        }
        $part->update($data);

        return redirect()->route('parts.index')->with('success', 'Alkatrész adatai mentve.');
    }

    public function destroy(Part $part)
    {
        $part->delete();

        return redirect()->route('parts.index')->with('success', 'Alkatrész törölve.');
    }

    private function validatePart(Request $request, ?Part $part = null): array
    {
        return $request->validate([
            'item_number' => ['required', 'string', 'max:60', Rule::unique('parts')->ignore($part)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:10'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', Rule::in(['HUF', 'EUR'])],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'stock' => ['nullable', 'numeric', 'min:0'],
            'on_order_qty' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'stock_controlled' => ['boolean'],
            'not_orderable' => ['boolean'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('parts', 'public');
    }
}
