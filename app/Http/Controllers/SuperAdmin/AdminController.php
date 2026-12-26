<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // List admins
    public function index()
    {
        $admins = Admin::latest()->paginate(15);

        return view('superadmin.admins.index', compact('admins'));
    }

    // Show create form
    public function create()
    {
        return view('superadmin.admins.create');
    }

    // Store new admin
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        Admin::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'plain_password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => $request->boolean('email_verified') ? now() : null,
            'session_id' => null,
        ]);

        return redirect()
            ->route('superadmin.admins.index')
            ->with('success', 'Admin created successfully.');
    }

    // Show edit form
    public function edit(Admin $admin)
    {
        return view('superadmin.admins.edit', compact('admin'));
    }

    // Update existing admin
    public function update(Request $request, Admin $admin)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('admins', 'email')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
            'logout_session' => ['nullable', 'boolean'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $request->boolean('is_active', false),
        ];

        if ($request->has('email_verified')) {
            $data['email_verified_at'] = $request->boolean('email_verified')
                ? ($admin->email_verified_at ?? now())
                : null;
        }

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
            $data['plain_password'] = $validated['password'];
            $data['session_id'] = null; // Force re-login after password reset
        } elseif ($request->boolean('logout_session')) {
            $data['session_id'] = null;
        }

        $admin->update($data);

        return redirect()
            ->route('superadmin.admins.index')
            ->with('success', 'Admin updated successfully.');
    }

    // Delete admin
    public function destroy(Admin $admin)
    {
        $admin->delete();

        return redirect()
            ->route('superadmin.admins.index')
            ->with('success', 'Admin deleted successfully.');
    }
}