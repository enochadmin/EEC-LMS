<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserHasRole;
use App\Models\Department;
use App\Services\PrerequisiteService;
use App\Services\UserSpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage users')->except(['enroll', 'myProgress', 'myEnrollments']);
    }

    public function index(Request $request)
    {
        $query = User::with('roles')->orderBy('name');
        
        if ($search = $request->get('search')) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleFilter = $request->get('role')) {
            $query->whereHas('roles', function ($q) use ($roleFilter) {
                $q->where('name', $roleFilter);
            });
        }
        
        $users = $query->paginate(15)->appends(['search' => $search]);

        return view('users.index', compact('users'));
    }

    /**
     * Download an Excel (.xlsx) template for bulk user import with dropdowns
     * for roles and optional departments, plus a password column.
     */
    public function downloadTemplate(?string $extension = null)
    {
        $extension = $extension ? strtolower(ltrim($extension, '.')) : 'xlsx';

        if ($extension === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="users_template.csv"',
            ];

            $callback = function () {
                $handle = fopen('php://output', 'w');
                fputs($handle, "\xEF\xBB\xBF");
                fputcsv($handle, UserSpreadsheetService::COLUMNS);
                fputcsv($handle, ['EMP001', 'John', 'Doe', 'john.doe@example.com', 'ChangeMe123!', 'learner', 'IT']);
                fputcsv($handle, ['EMP002', 'Jane', 'Smith', 'jane.smith@example.com', 'ChangeMe123!', 'instructor', '']);
                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        }

        $roles = Role::orderBy('name')->pluck('name')->all();
        $departments = Department::orderBy('name')->pluck('name')->all();

        $xlsxPath = app(UserSpreadsheetService::class)->buildTemplateXlsx($roles, $departments);

        return response()
            ->download(
                $xlsxPath,
                'users_template.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )
            ->deleteFileAfterSend(true);
    }

    /**
     * Import users from uploaded Excel (.xlsx) or CSV file.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xls,xlsx'],
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();
        $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'csv';

        try {
            $parsed = app(UserSpreadsheetService::class)->parseUploadedFile($path, $extension);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $cols = $parsed['headers'];
        $required = ['employee_id', 'first_name', 'last_name', 'email', 'role'];
        foreach ($required as $col) {
            if (! in_array($col, $cols, true)) {
                return redirect()->back()->with('error', "Missing required column: {$col}. Please use the template.");
            }
        }

        $rolesByName = Role::all()->keyBy(fn ($r) => strtolower($r->name));
        $created = 0;
        $updated = 0;
        $rows = 0;
        $errors = [];

        foreach ($parsed['rows'] as $rawRow) {
            // Skip completely blank spreadsheet rows
            if (implode('', array_map('trim', array_map('strval', $rawRow))) === '') {
                continue;
            }

            $rows++;
            $padded = array_pad($rawRow, count($cols), '');
            $data = array_combine($cols, array_slice($padded, 0, count($cols)));
            if (! $data) {
                continue;
            }

            $email = trim((string) ($data['email'] ?? ''));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Row {$rows}: invalid email.";
                continue;
            }

            $roleName = trim(strtolower((string) ($data['role'] ?? 'learner')));
            if ($roleName === '') {
                $roleName = 'learner';
            }

            $role = $rolesByName->get($roleName);
            if (! $role) {
                $errors[] = "Row {$rows}: unknown role '{$roleName}'.";
                continue;
            }

            $rawPassword = trim((string) ($data['password'] ?? ''));
            if ($rawPassword !== '' && strlen($rawPassword) < 8) {
                $errors[] = "Row {$rows}: password must be at least 8 characters.";
                continue;
            }

            $employeeId = trim((string) ($data['employee_id'] ?? ''));
            $first = trim((string) ($data['first_name'] ?? ''));
            $last = trim((string) ($data['last_name'] ?? ''));
            $deptName = trim((string) ($data['department'] ?? ''));

            // Department is optional; create on demand only when provided
            $departmentId = null;
            if ($deptName !== '') {
                $department = Department::firstOrCreate(['name' => $deptName]);
                $departmentId = $department->id;
            }

            $user = User::where('email', $email)->first();
            if (! $user) {
                $user = User::create([
                    'employee_id' => $employeeId !== '' ? $employeeId : null,
                    'first_name' => $first,
                    'last_name' => $last,
                    'name' => trim($first . ' ' . $last),
                    'email' => $email,
                    'password' => $rawPassword !== '' ? Hash::make($rawPassword) : null,
                    'department_id' => $departmentId,
                ]);
                $created++;

                if ($rawPassword === '') {
                    try {
                        Password::sendResetLink(['email' => $email]);
                    } catch (\Throwable $e) {
                        // Ignore when mail transport is not configured
                    }
                }
            } else {
                $updateData = [
                    'employee_id' => $employeeId !== '' ? $employeeId : $user->employee_id,
                    'first_name' => $first,
                    'last_name' => $last,
                    'name' => trim($first . ' ' . $last),
                    'department_id' => $departmentId,
                ];
                if ($rawPassword !== '') {
                    $updateData['password'] = Hash::make($rawPassword);
                }
                $user->update($updateData);
                $updated++;
            }

            $user->syncRoles([$role->name]);
            UserHasRole::updateOrCreate(
                ['user_id' => $user->id],
                ['role_id' => $role->id]
            );
        }

        $msg = "Import finished. Created: {$created}, Updated: {$updated}, Rows processed: {$rows}.";
        if (count($errors)) {
            $msg .= ' Some rows had errors: ' . implode(' | ', array_slice($errors, 0, 5));
        }

        return redirect()->back()->with('status', $msg);
    }

    public function create()
    {
        $roles = Role::whereIn('name', ['learner', 'instructor'])->get();
        $departments = Department::orderBy('name')->get();
        return view('users.create', compact('roles', 'departments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'exists:roles,name'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'employment_type' => ['nullable', 'string', 'max:32'],
            'hire_date' => ['nullable', 'date'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ]);

        // Always generate a unique employee ID automatically (E00001, E00002, ...)
        $employeeId = User::generateEmployeeId();

        $user = User::create([
            'employee_id' => $employeeId,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'name' => trim($data['first_name'] . ' ' . $data['last_name']),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'department_id' => $data['department_id'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'phone' => $data['phone'] ?? null,
            'office_location' => $data['office_location'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'hire_date' => $data['hire_date'] ?? null,
            'manager_id' => $data['manager_id'] ?? null,
        ]);

        $user->assignRole($data['role']);

        // Sync to user_has_role table
        $role = Role::where('name', $data['role'])->first();
        if ($role) {
            UserHasRole::updateOrCreate(
                ['user_id' => $user->id, 'role_id' => $role->id],
                ['user_id' => $user->id, 'role_id' => $role->id]
            );
        }

        return redirect()
            ->route('users.index')
            ->with('status', 'User created successfully.');
    }

    public function show(User $user)
    {
        $user->load(['roles', 'assignedModules.module', 'progress.module', 'certificates.module']);
        
        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $roles = Role::whereIn('name', ['learner', 'instructor'])->get();
        $departments = Department::orderBy('name')->get();
        $user->load('roles');
        
        return view('users.edit', compact('user', 'roles', 'departments'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'exists:roles,name'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'employment_type' => ['nullable', 'string', 'max:32'],
            'hire_date' => ['nullable', 'date'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ]);

        $user->update([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'name' => trim($data['first_name'] . ' ' . $data['last_name']),
            'email' => $data['email'],
            'department_id' => $data['department_id'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'phone' => $data['phone'] ?? null,
            'office_location' => $data['office_location'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'hire_date' => $data['hire_date'] ?? null,
            'manager_id' => $data['manager_id'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'phone' => $data['phone'] ?? null,
            'office_location' => $data['office_location'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'hire_date' => $data['hire_date'] ?? null,
            'manager_id' => $data['manager_id'] ?? null,
        ]);

        if ($request->filled('password')) {
            $user->update([
                'password' => Hash::make($data['password']),
            ]);
        }

        // Sync roles
        $user->syncRoles([$data['role']]);

        // Sync to user_has_role table
        $role = Role::where('name', $data['role'])->first();
        if ($role) {
            // Remove old role assignments
            UserHasRole::where('user_id', $user->id)->delete();
            // Add new role assignment
            UserHasRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
            ]);
        }

        return redirect()
            ->route('users.index')
            ->with('status', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', 'User deleted successfully.');
    }

    /**
     * Self-enrollment for learners
     */
    public function enroll(Request $request, $moduleId)
    {
        $user = $request->user();
        
        if (!$user->hasRole('learner') || $user->hasRole('admin')) {
            return redirect()->back()->with('error', 'Only learners can enroll in modules.');
        }

        $module = \App\Models\TrainingModule::findOrFail($moduleId);

        if ($module->status !== 'published') {
            return redirect()->back()->with('error', 'This module is not available for enrollment.');
        }

        // A course may build on others. The gate reads the learner's own
        // completion history, so nothing can be started out of order.
        $prerequisites = app(PrerequisiteService::class);
        $missing = $prerequisites->missingFor($user, $module);

        if ($missing->isNotEmpty()) {
            return redirect()->back()->with('error', $prerequisites->blockMessage($missing));
        }

        // Check if already enrolled
        $existingAssignment = \App\Models\AssignedModule::where('training_module_id', $moduleId)
            ->where('user_id', $user->id)
            ->first();

        if ($existingAssignment) {
            return redirect()->back()->with('error', 'You are already enrolled in this module.');
        }

        // Check if there is already a pending enrollment request
        $existingRequest = \App\Models\EnrollmentRequest::where('training_module_id', $moduleId)
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if ($existingRequest) {
            return redirect()->back()->with('error', 'You already have a pending enrollment request for this module.');
        }

        // Create pending enrollment request
        $enrollmentRequest = \App\Models\EnrollmentRequest::create([
            'training_module_id' => $moduleId,
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        app(\App\Services\NotificationService::class)->enrollmentRequested($module, $user);

        return redirect()
            ->route('modules.show', $module)
            ->with('status', 'Enrollment request submitted. Waiting for instructor approval.');
    }

    /**
     * Learner's progress view
     */
    public function myProgress()
    {
        $user = auth()->user();
        
        $enrollments = $user->assignedModules()
            ->with(['module.category', 'module.lessons'])
            ->latest()
            ->get();

        $progress = $user->progress()
            ->with('module')
            ->get()
            ->keyBy('training_module_id');

        return view('users.my-progress', compact('enrollments', 'progress'));
    }

    /**
     * Learner's enrollments view
     */
    public function myEnrollments()
    {
        $user = auth()->user();
        
        $enrollments = $user->assignedModules()
            ->with(['module.category', 'module.lessons', 'module.quizzes'])
            ->latest()
            ->paginate(10);

        $availableModules = \App\Models\TrainingModule::where('status', 'published')
            ->whereDoesntHave('assignments', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['category', 'lessons', 'quizzes'])
            ->latest()
            ->paginate(10);

        return view('users.my-enrollments', compact('enrollments', 'availableModules'));
    }

    /**
     * Return JSON progress for the authenticated user (for live polling)
     */
    public function progressJson()
    {
        $user = auth()->user();

        $progress = $user->progress()->get()->map(function ($p) {
            return [
                'training_module_id' => $p->training_module_id,
                'completed_lessons' => $p->completed_lessons,
                'total_lessons' => $p->total_lessons,
                'percentage' => $p->percentage,
                'last_accessed_at' => $p->last_accessed_at ? $p->last_accessed_at->toIso8601String() : null,
            ];
        })->keyBy('training_module_id');

        return response()->json($progress);
    }
}
