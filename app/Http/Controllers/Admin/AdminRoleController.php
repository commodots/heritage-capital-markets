<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use App\Models\User;
use App\Support\AdminFeatures;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminRoleController extends Controller
{
    public function index()
    {
        return to_route('admin.users', ['tab' => 'roles']);
    }

    public function assignments()
    {
        return to_route('admin.users', ['tab' => 'users']);
    }

    public function assign(Request $request, User $user)
    {
        abort_unless(
            ($user->is_admin || $user->admin_role_id !== null) && ! $user->is_super_admin,
            404
        );

        $data = $request->validate([
            'admin_role_id' => [
                'required',
                Rule::exists('admin_roles', 'id')->where('is_active', true),
            ],
        ]);

        $user->update(['admin_role_id' => $data['admin_role_id']]);

        return back()->with('success', 'Administrator role assigned successfully.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:admin_roles,name'],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(AdminFeatures::keys())],
        ]);

        AdminRole::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
            'is_active' => true,
        ]);

        return back()->with('success', 'User type created successfully.');
    }

    public function update(Request $request, AdminRole $adminRole)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('admin_roles', 'name')->ignore($adminRole->id),
            ],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(AdminFeatures::keys())],
            'is_active' => ['required', 'boolean'],
        ]);

        $adminRole->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
            'is_active' => $data['is_active'],
        ]);

        return back()->with('success', 'User type updated successfully.');
    }
}
