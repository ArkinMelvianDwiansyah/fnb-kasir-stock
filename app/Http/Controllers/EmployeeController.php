<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $employees = $query->paginate(10)->withQueryString();
        
        $availableRoles = ['Admin Toko', 'Kasir'];
        
        return view('settings.employees', compact('employees', 'availableRoles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|in:Admin Toko,Kasir'
        ]);

        $tempPassword = Str::random(8);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($tempPassword),
            'is_active' => true,
            'must_change_password' => true,
            'store_id' => $request->user()->store_id ?? 1
        ]);

        $user->assignRole($validated['role']);

        \App\Services\ActivityLogger::log('employee.create', "Menambahkan karyawan {$user->name} ({$validated['role']})", $user);

        session()->flash('temp_password', $tempPassword);
        session()->flash('success', 'Karyawan berhasil ditambahkan.');

        return redirect()->route('settings.employees.index');
    }

    public function update(Request $request, User $user)
    {
        if ($user->hasRole('Owner')) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            ]);
            $user->update($validated);
        } else {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'role' => 'required|in:Admin Toko,Kasir'
            ]);
            
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);
            
            $user->syncRoles([$validated['role']]);
        }

        \App\Services\ActivityLogger::log('employee.update', "Mengubah data karyawan {$user->name}", $user);

        return redirect()->route('settings.employees.index')->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $tempPassword = Str::random(8);
        
        $user->password = Hash::make($tempPassword);
        $user->must_change_password = true;
        $user->password_reset_at = now();
        $user->save();

        \App\Services\ActivityLogger::log('employee.reset_password', "Mereset password karyawan {$user->name}", $user);

        session()->flash('temp_password', $tempPassword);
        session()->flash('success', 'Password berhasil direset.');

        return redirect()->route('settings.employees.index');
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->hasRole('Owner')) {
            return back()->with('error', 'Akun Owner tidak dapat dinonaktifkan.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        \App\Services\ActivityLogger::log('employee.toggle_status', "Akun {$user->name} {$status}", $user);
        return redirect()->route('settings.employees.index')->with('success', "Akun karyawan berhasil $status.");
    }
}
