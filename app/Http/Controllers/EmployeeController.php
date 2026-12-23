<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && ($user->isSuperAdmin() || $user->isAdmin() || $user->hasPermission('manage_employees'))) {
                return $next($request);
            }
            return redirect()->route('dashboard')->with('error', __('You do not have permission to manage staff and employees.'));
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index(\Illuminate\Http\Request $request)
    {
        $query = Employee::with('user')->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        $employees = $query->paginate(10)->withQueryString();
        return view('admin.employees.index', compact('employees'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $availablePermissions = \App\Models\User::availablePermissions();
        $defaultSupervisorPerms = \App\Models\User::defaultSupervisorPermissions();
        $defaultEmployeePerms = \App\Models\User::defaultEmployeePermissions();

        return view('admin.employees.create', compact('availablePermissions', 'defaultSupervisorPerms', 'defaultEmployeePerms'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'designation' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'username' => 'required|string|unique:users,username',
            'password' => 'required|string|min:6',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
            'salary_type' => 'nullable|in:monthly,hourly,commission,fixed',
            'monthly_salary' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'joining_date' => 'nullable|date',
            'salary_status' => 'nullable|in:active,inactive,on_hold',
        ]);

        $shopId = current_shop_id();

        $des = mb_strtolower(trim($validated['designation']));
        $isSupervisor = str_contains($des, 'supervisor') || str_contains($des, 'مشرف');
        $userRole = $isSupervisor ? 'supervisor' : 'employee';

        $submittedPermissions = $request->has('permissions') 
            ? (array) $request->input('permissions') 
            : ($isSupervisor ? \App\Models\User::defaultSupervisorPermissions() : \App\Models\User::defaultEmployeePermissions());

        // Create user with employee or supervisor role and permissions
        $user = \App\Models\User::create([
            'name' => $validated['name'],
            'email' => $validated['username'] . '@example.com', // Auto-generate email from username
            'username' => $validated['username'],
            'phone' => $validated['phone'] ?? null,
            'password' => bcrypt($validated['password']),
            'role' => $userRole,
            'shop_id' => $shopId,
            'permissions' => $submittedPermissions,
        ]);

        // Create employee linked to user
        $validated['user_id'] = $user->id;
        $validated['shop_id'] = $shopId;
        $validated['salary_type'] = $validated['salary_type'] ?? 'monthly';
        $validated['salary_status'] = $validated['salary_status'] ?? 'active';
        Employee::create($validated);

        return redirect()->route('employees.index')
            ->with('success', __('Employee created successfully with customized permissions.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Employee $employee)
    {
        $employee->load('user');

        // Security check: only super_admin or admin can edit an admin account
        if ($employee->user && ($employee->user->isSuperAdmin() || $employee->user->isAdmin()) && !auth()->user()->isAdmin() && !auth()->user()->isSuperAdmin()) {
            return redirect()->route('employees.index')
                ->with('error', __('Supervisors cannot modify Admin accounts.'));
        }

        $availablePermissions = \App\Models\User::availablePermissions();
        $defaultSupervisorPerms = \App\Models\User::defaultSupervisorPermissions();
        $defaultEmployeePerms = \App\Models\User::defaultEmployeePermissions();
        $userPermissions = $employee->user ? ($employee->user->permissions ?? ($employee->user->isSupervisor() ? $defaultSupervisorPerms : $defaultEmployeePerms)) : $defaultEmployeePerms;

        return view('admin.employees.edit', compact('employee', 'availablePermissions', 'defaultSupervisorPerms', 'defaultEmployeePerms', 'userPermissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'designation' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'username' => 'required|string|unique:users,username,' . ($employee->user_id ?? 'NULL'),
            'password' => 'nullable|string|min:6',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
            'salary_type' => 'nullable|in:monthly,hourly,commission,fixed',
            'monthly_salary' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'joining_date' => 'nullable|date',
            'salary_status' => 'nullable|in:active,inactive,on_hold',
        ]);

        // Security check: only super_admin or admin can edit an admin account
        if ($employee->user && ($employee->user->isSuperAdmin() || $employee->user->isAdmin()) && !auth()->user()->isAdmin() && !auth()->user()->isSuperAdmin()) {
            return redirect()->route('employees.index')
                ->with('error', __('Supervisors cannot modify Admin accounts.'));
        }

        // Update or create user
        $des = mb_strtolower(trim($validated['designation']));
        $isSupervisor = str_contains($des, 'supervisor') || str_contains($des, 'مشرف');
        $userRole = $isSupervisor ? 'supervisor' : 'employee';

        $submittedPermissions = (array) $request->input('permissions', []);

        $userData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['username'] . '@example.com', // Auto-generate email from username
            'phone' => $validated['phone'] ?? null,
            'role' => $userRole,
            'permissions' => $submittedPermissions,
        ];
        
        if (!empty($validated['password'])) {
            $userData['password'] = bcrypt($validated['password']);
        }
        
        if ($employee->user) {
            $employee->user->update($userData);
        } else {
            $user = \App\Models\User::create($userData);
            $employee->update(['user_id' => $user->id]);
        }

        // Update employee
        $employee->update([
            'name' => $validated['name'],
            'designation' => $validated['designation'],
            'phone' => $validated['phone'] ?? null,
            'salary_type' => $validated['salary_type'] ?? 'monthly',
            'monthly_salary' => $validated['monthly_salary'] ?? null,
            'hourly_rate' => $validated['hourly_rate'] ?? null,
            'commission_rate' => $validated['commission_rate'] ?? null,
            'joining_date' => $validated['joining_date'] ?? null,
            'salary_status' => $validated['salary_status'] ?? 'active',
        ]);

        return redirect()->route('employees.index')
            ->with('success', __('Employee profile and permissions updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Employee $employee)
    {
        if ($employee->user && ($employee->user->isSuperAdmin() || $employee->user->isAdmin())) {
            return redirect()->route('employees.index')
                ->with('error', __('Cannot delete an Admin account.'));
        }

        $name = $employee->name;
        
        if ($employee->user) {
            $employee->user->delete();
        }
        $employee->delete();

        \App\Models\SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted',
            'model_type' => 'Employee',
            'description' => "Deleted Employee: {$name}"
        ]);

        return redirect()->route('employees.index')
            ->with('success', 'Employee deleted successfully.');
    }
}
