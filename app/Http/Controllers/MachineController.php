<?php

namespace App\Http\Controllers;

use App\Models\ErrorGroup;
use App\Models\Frequency;
use App\Models\Machine;
use App\Models\MachinePartRequirement;
use App\Models\MaintenanceTask;
use App\Models\Part;
use App\Models\PerformanceCycle;
use App\Models\PerformanceTask;
use App\Models\Specialization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MachineController extends Controller
{
    public function index(Request $request): Response
    {
        $machines = Machine::query()
            ->with('errorGroup')
            ->when($request->search, function ($q) use ($request) {
                $search = $request->search;
                $q->where('asset_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%");
            })
            ->when($request->plant, fn ($q, $plant) => $q->where('plant', $plant))
            ->when($request->plant_unit, fn ($q, $unit) => $q->where('plant_unit', $unit))
            ->when($request->cost_center, fn ($q, $cc) => $q->where('cost_center', $cc))
            ->orderBy('asset_number')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('machines/Index', [
            'machines' => $machines,
            'filters' => $request->only(['search', 'plant', 'plant_unit', 'cost_center']),
            'plants' => Machine::whereNotNull('plant')->distinct()->orderBy('plant')->pluck('plant'),
            'plantUnits' => Machine::whereNotNull('plant_unit')->distinct()->orderBy('plant_unit')->pluck('plant_unit'),
            'costCenters' => Machine::whereNotNull('cost_center')->distinct()->orderBy('cost_center')->pluck('cost_center'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('machines/Form', [
            'machine' => null,
            'errorGroups' => ErrorGroup::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateMachine($request);
        $data['image'] = $this->storeImage($request);
        $machine = Machine::create($data);

        return redirect()->route('machines.edit', $machine)->with('success', 'Gép rögzítve. Most adhatja hozzá a karbantartási teendőket.');
    }

    public function show(Machine $machine)
    {
        return redirect()->route('machines.edit', $machine);
    }

    public function edit(Machine $machine): Response
    {
        $machine->load([
            'maintenanceTasks.frequency', 'maintenanceTasks.specialization',
            'performanceTasks.performanceCycle', 'performanceTasks.specialization', 'performanceTasks.alternativeFrequency',
            'partRequirements.part', 'partRequirements.frequency', 'partRequirements.performanceCycle',
            'errorGroup',
        ]);

        return Inertia::render('machines/Form', [
            'machine' => $machine,
            'errorGroups' => ErrorGroup::orderBy('name')->get(),
            'frequencies' => Frequency::where('active', true)->orderBy('sort_order')->get(),
            'specializations' => Specialization::where('active', true)->orderBy('sort_order')->get(),
            'performanceCycles' => PerformanceCycle::where('active', true)->orderBy('unit')->orderBy('value')->get()
                ->map(fn ($c) => ['id' => $c->id, 'label' => $c->label, 'value' => $c->value, 'unit' => $c->unit]),
            'parts' => Part::orderBy('item_number')->get(['id', 'item_number', 'name', 'unit']),
        ]);
    }

    public function update(Request $request, Machine $machine)
    {
        $data = $this->validateMachine($request, $machine);
        if ($request->hasFile('image')) {
            if ($machine->image) {
                Storage::disk('public')->delete($machine->image);
            }
            $data['image'] = $this->storeImage($request);
        } else {
            unset($data['image']);
        }
        $machine->update($data);

        return back()->with('success', 'Gép adatai mentve.');
    }

    public function destroy(Machine $machine)
    {
        $machine->delete();

        return redirect()->route('machines.index')->with('success', 'Gép törölve.');
    }

    public function worksheet(Machine $machine): Response
    {
        $machine->load([
            'maintenanceTasks.frequency', 'maintenanceTasks.specialization',
            'performanceTasks.performanceCycle', 'performanceTasks.specialization',
            'partRequirements.part', 'partRequirements.frequency', 'partRequirements.performanceCycle',
        ]);

        return Inertia::render('machines/Worksheet', [
            'machine' => $machine,
        ]);
    }

    public function storeTask(Request $request, Machine $machine)
    {
        $data = $request->validate([
            'frequency_id' => ['required', 'exists:frequencies,id'],
            'description' => ['required', 'string', 'max:255'],
            'norm_minutes' => ['required', 'integer', 'min:0', 'max:32000'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
        ]);
        $data['sort_order'] = ($machine->maintenanceTasks()->max('sort_order') ?? 0) + 1;
        $machine->maintenanceTasks()->create($data);

        return back()->with('success', 'Teendő hozzáadva.');
    }

    public function updateTask(Request $request, Machine $machine, MaintenanceTask $task)
    {
        abort_if($task->machine_id !== $machine->id, 404);
        $data = $request->validate([
            'frequency_id' => ['required', 'exists:frequencies,id'],
            'description' => ['required', 'string', 'max:255'],
            'norm_minutes' => ['required', 'integer', 'min:0', 'max:32000'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
        ]);
        $task->update($data);

        return back()->with('success', 'Teendő mentve.');
    }

    public function destroyTask(Machine $machine, MaintenanceTask $task)
    {
        abort_if($task->machine_id !== $machine->id, 404);
        $task->delete();

        return back()->with('success', 'Teendő törölve.');
    }

    public function storePerformanceTask(Request $request, Machine $machine)
    {
        $data = $request->validate([
            'performance_cycle_id' => ['required', 'exists:performance_cycles,id'],
            'description' => ['required', 'string', 'max:255'],
            'norm_minutes' => ['required', 'integer', 'min:0', 'max:32000'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
            'alternative_frequency_id' => ['nullable', 'exists:frequencies,id'],
        ]);
        $data['sort_order'] = ($machine->performanceTasks()->max('sort_order') ?? 0) + 1;
        $machine->performanceTasks()->create($data);

        return back()->with('success', 'Teljesítményciklikus teendő hozzáadva.');
    }

    public function updatePerformanceTask(Request $request, Machine $machine, PerformanceTask $task)
    {
        abort_if($task->machine_id !== $machine->id, 404);
        $data = $request->validate([
            'performance_cycle_id' => ['required', 'exists:performance_cycles,id'],
            'description' => ['required', 'string', 'max:255'],
            'norm_minutes' => ['required', 'integer', 'min:0', 'max:32000'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
            'alternative_frequency_id' => ['nullable', 'exists:frequencies,id'],
        ]);
        $task->update($data);

        return back()->with('success', 'Teendő mentve.');
    }

    public function destroyPerformanceTask(Machine $machine, PerformanceTask $task)
    {
        abort_if($task->machine_id !== $machine->id, 404);
        $task->delete();

        return back()->with('success', 'Teendő törölve.');
    }

    public function storePartRequirement(Request $request, Machine $machine)
    {
        $data = $request->validate([
            'part_id' => ['required', 'exists:parts,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'requirement_type' => ['required', Rule::in(['time', 'performance'])],
            'frequency_id' => ['nullable', 'exists:frequencies,id', 'required_if:requirement_type,time'],
            'performance_cycle_id' => ['nullable', 'exists:performance_cycles,id', 'required_if:requirement_type,performance'],
        ]);
        $machine->partRequirements()->create($data);

        return back()->with('success', 'Alkatrész-szükséglet hozzáadva.');
    }

    public function destroyPartRequirement(Machine $machine, MachinePartRequirement $requirement)
    {
        abort_if($requirement->machine_id !== $machine->id, 404);
        $requirement->delete();

        return back()->with('success', 'Alkatrész-szükséglet törölve.');
    }

    private function validateMachine(Request $request, ?Machine $machine = null): array
    {
        return $request->validate([
            'asset_number' => ['required', 'string', 'max:50', Rule::unique('machines')->ignore($machine)],
            'type' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'manufacturer_details' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'production_year' => ['nullable', 'string', 'max:4'],
            'purchased_at' => ['nullable', 'date'],
            'commissioned_at' => ['nullable', 'date'],
            'warranty' => ['nullable', 'string', 'max:255'],
            'plant' => ['nullable', 'string', 'max:255'],
            'plant_unit' => ['nullable', 'string', 'max:255'],
            'cost_center' => ['nullable', 'string', 'max:255'],
            'error_group_id' => ['nullable', 'exists:error_groups,id'],
            'maintenance_planned' => ['boolean'],
            'planning_offset' => ['integer', 'min:0', 'max:52'],
            'performance_alert_percent' => ['integer', 'min:1', 'max:100'],
            'inspection_at' => ['nullable', 'date'],
            'touch_protection_at' => ['nullable', 'date'],
            'custom_date1' => ['nullable', 'date'],
            'custom_date2' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'active' => ['boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('machines', 'public');
    }
}
