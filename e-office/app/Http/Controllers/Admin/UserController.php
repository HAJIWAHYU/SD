<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $users = User::with('bidang')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('role', 'like', '%' . $search . '%')
                        ->orWhereHas('bidang', function ($qb) use ($search) {
                            $qb->where('nama_bidang', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByRaw("CASE
                WHEN role = 'admin' THEN 1
                WHEN role = 'pimpinan' THEN 2
                WHEN role = 'ajudan' THEN 3
                WHEN role = 'arsiparis_umum' THEN 4
                WHEN role = 'kabid' THEN 5
                WHEN role = 'arsiparis_bidang' THEN 6
                WHEN role = 'kasi' THEN 7
                WHEN role = 'staff' THEN 8
                ELSE 9
            END ASC")
            ->orderBy('name', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('user.index', compact('users'));
    }

    public function create()
    {
        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $roles = User::ROLES;

        return view('user.create', compact('bidangs', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'bidang_id' => 'nullable|exists:bidangs,id',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'bidang_id' => $request->bidang_id,
        ]);

        return redirect()->route('user.index')->with('success', 'User berhasil ditambah.');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $roles = User::ROLES;

        return view('user.edit', compact('user', 'bidangs', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:6|confirmed',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'bidang_id' => 'nullable|exists:bidangs,id',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'bidang_id' => $request->bidang_id,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('user.index')->with('success', 'User berhasil diupdate.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) auth()->id() === (int) $user->id) {
            return redirect()->route('user.index')->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('user.index')->with('success', 'User berhasil dihapus.');
    }
}
