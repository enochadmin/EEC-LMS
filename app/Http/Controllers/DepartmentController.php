<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage users');
    }

    public function index(Request $request)
    {
        $query = Department::with('head')->withCount(['users', 'courses'])->orderBy('name');

        if ($search = $request->get('search')) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $departments = $query->paginate(20)->appends(['search' => $request->get('search')]);
        return view('departments.index', compact('departments'));
    }

    public function create()
    {
        $users = $this->eligibleDepartmentHeads();

        return view('departments.create', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'location' => ['nullable', 'string', 'max:255'],
            'department_head_id' => ['nullable', 'integer', 'exists:users,id', $this->departmentHeadRoleRule()],
        ]);

        Department::create($data);

        return redirect()->route('departments.index')->with('status', 'Department created.');
    }

    public function edit(Department $department)
    {
        $users = $this->eligibleDepartmentHeads();

        return view('departments.edit', compact('department', 'users'));
    }

    public function show(Department $department)
    {
        $department->load('head')->loadCount('users');
        $courses = $department->courses()
            ->with('category')
            ->withCount('assignments')
            ->orderBy('title')
            ->paginate(10);

        return view('departments.show', compact('department', 'courses'));
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name,' . $department->id,
            'location' => ['nullable', 'string', 'max:255'],
            'department_head_id' => ['nullable', 'integer', 'exists:users,id', $this->departmentHeadRoleRule()],
        ]);

        $department->update($data);

        return redirect()->route('departments.index')->with('status', 'Department updated.');
    }

    public function destroy(Department $department)
    {
        $department->delete();
        return redirect()->route('departments.index')->with('status', 'Department deleted.');
    }

    private function eligibleDepartmentHeads()
    {
        return User::role(['instructor', 'instructor_manager'])
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'learner'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function departmentHeadRoleRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            $eligible = User::whereKey($value)
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['instructor', 'instructor_manager']))
                ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'learner'))
                ->exists();

            if (! $eligible) {
                $fail(__('The department head must be an instructor or instructor manager.'));
            }
        };
    }
}
