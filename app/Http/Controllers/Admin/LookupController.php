<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActionType;
use App\Models\ErrorGroup;
use App\Models\ErrorType;
use App\Models\Frequency;
use App\Models\PerformanceCycle;
use App\Models\Specialization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LookupController extends Controller
{
    private const TYPES = [
        'frequencies' => Frequency::class,
        'specializations' => Specialization::class,
        'action-types' => ActionType::class,
        'error-groups' => ErrorGroup::class,
        'error-types' => ErrorType::class,
        'performance-cycles' => PerformanceCycle::class,
    ];

    public function index(): Response
    {
        return Inertia::render('admin/Settings', [
            'frequencies' => Frequency::orderBy('sort_order')->get(),
            'specializations' => Specialization::orderBy('sort_order')->get(),
            'actionTypes' => ActionType::orderBy('sort_order')->get(),
            'errorGroups' => ErrorGroup::with('errorTypes')->orderBy('name')->get(),
            'performanceCycles' => PerformanceCycle::orderBy('unit')->orderBy('value')->get(),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $modelClass = $this->modelClass($type);
        $modelClass::create($this->validateLookup($request, $type));

        return back()->with('success', 'Törzsadat hozzáadva.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $modelClass = $this->modelClass($type);
        $model = $modelClass::findOrFail($id);
        $model->update($this->validateLookup($request, $type));

        return back()->with('success', 'Törzsadat mentve.');
    }

    public function destroy(string $type, int $id)
    {
        $modelClass = $this->modelClass($type);
        $modelClass::findOrFail($id)->delete();

        return back()->with('success', 'Törzsadat törölve.');
    }

    private function modelClass(string $type): string
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    private function validateLookup(Request $request, string $type): array
    {
        return match ($type) {
            'frequencies' => $request->validate([
                'code' => ['required', 'string', 'max:10'],
                'name' => ['required', 'string', 'max:255'],
                'days' => ['nullable', 'integer', 'min:1'],
                'level' => ['required', 'integer', 'min:0', 'max:20'],
                'sort_order' => ['nullable', 'integer', 'min:0'],
                'active' => ['boolean'],
            ]),
            'specializations', 'action-types' => $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'sort_order' => ['nullable', 'integer', 'min:0'],
                'active' => ['boolean'],
            ]),
            'error-groups' => $request->validate([
                'code' => ['required', 'string', 'max:10'],
                'name' => ['required', 'string', 'max:255'],
            ]),
            'error-types' => $request->validate([
                'error_group_id' => ['required', 'exists:error_groups,id'],
                'code' => ['required', 'string', 'max:20'],
                'name' => ['required', 'string', 'max:255'],
                'active' => ['boolean'],
            ]),
            'performance-cycles' => $request->validate([
                'value' => ['required', 'integer', 'min:1'],
                'unit' => ['required', 'in:ora,db'],
                'active' => ['boolean'],
            ]),
            default => abort(404),
        };
    }
}
