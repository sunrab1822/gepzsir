<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Specialization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $employees = Employee::query()
            ->with('specialization')
            ->when($request->search, function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('position', 'like', "%{$request->search}%")
                    ->orWhere('group_name', 'like', "%{$request->search}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('employees/Index', [
            'employees' => $employees,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('employees/Form', [
            'employee' => null,
            'specializations' => Specialization::where('active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Employee::create($this->validateEmployee($request));

        return redirect()->route('employees.index')->with('success', 'Alkalmazott rögzítve.');
    }

    public function edit(Employee $employee): Response
    {
        return Inertia::render('employees/Form', [
            'employee' => $employee,
            'specializations' => Specialization::where('active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validateEmployee($request));

        return redirect()->route('employees.index')->with('success', 'Alkalmazott adatai mentve.');
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Alkalmazott törölve.');
    }

    private function validateEmployee(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'group_name' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
            'is_lead' => ['boolean'],
            'hired_at' => ['nullable', 'date'],
            'work_phone' => ['nullable', 'string', 'max:255'],
            'work_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string'],
            'active' => ['boolean'],
        ]);
    }
}
