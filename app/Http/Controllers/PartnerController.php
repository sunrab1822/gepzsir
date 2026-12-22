<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(Request $request): Response
    {
        $partners = Partner::query()
            ->when($request->search, function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('city', 'like', "%{$request->search}%")
                    ->orWhere('contact_person', 'like', "%{$request->search}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('partners/Index', [
            'partners' => $partners,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('partners/Form', ['partner' => null]);
    }

    public function store(Request $request)
    {
        Partner::create($this->validatePartner($request));

        return redirect()->route('partners.index')->with('success', 'Partner rögzítve.');
    }

    public function edit(Partner $partner): Response
    {
        return Inertia::render('partners/Form', ['partner' => $partner]);
    }

    public function update(Request $request, Partner $partner)
    {
        $partner->update($this->validatePartner($request));

        return redirect()->route('partners.index')->with('success', 'Partner adatai mentve.');
    }

    public function destroy(Partner $partner)
    {
        $partner->delete();

        return redirect()->route('partners.index')->with('success', 'Partner törölve.');
    }

    private function validatePartner(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:255'],
            'zip' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'is_supplier' => ['boolean'],
            'is_external_maintainer' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
