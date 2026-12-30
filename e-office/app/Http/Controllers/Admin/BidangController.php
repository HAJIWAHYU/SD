<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use Illuminate\Http\Request;

class BidangController extends Controller
{
    public function index()
    {
        $bidangs = Bidang::withCount('users')
            ->orderByDesc('is_tujuan_disposisi')
            ->orderBy('nama_bidang')
            ->get();

        return view('bidang.index', compact('bidangs'));
    }

    public function create()
    {
        return view('bidang.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_bidang' => 'required|string|max:255|unique:bidangs,nama_bidang',
            'kode_singkat' => 'nullable|string|max:20',
            'is_tujuan_disposisi' => 'nullable|boolean',
        ]);

        Bidang::create([
            'nama_bidang' => $validated['nama_bidang'],
            'kode_singkat' => $validated['kode_singkat'] ? strtoupper($validated['kode_singkat']) : null,
            'is_tujuan_disposisi' => $request->boolean('is_tujuan_disposisi'),
        ]);

        return redirect()->route('bidang.index')->with('success', 'Data bidang berhasil ditambah.');
    }

    public function edit($id)
    {
        $bidang = Bidang::findOrFail($id);

        return view('bidang.edit', compact('bidang'));
    }

    public function update(Request $request, $id)
    {
        $bidang = Bidang::findOrFail($id);

        $validated = $request->validate([
            'nama_bidang' => 'required|string|max:255|unique:bidangs,nama_bidang,' . $bidang->id,
            'kode_singkat' => 'nullable|string|max:20',
            'is_tujuan_disposisi' => 'nullable|boolean',
        ]);

        $bidang->update([
            'nama_bidang' => $validated['nama_bidang'],
            'kode_singkat' => $validated['kode_singkat'] ? strtoupper($validated['kode_singkat']) : null,
            'is_tujuan_disposisi' => $request->boolean('is_tujuan_disposisi'),
        ]);

        return redirect()->route('bidang.index')->with('success', 'Data bidang berhasil diupdate.');
    }

    public function destroy($id)
    {
        $bidang = Bidang::findOrFail($id);

        if ($bidang->suratKeluars()->exists()) {
            return redirect()->route('bidang.index')->with('error', 'Bidang tidak dapat dihapus karena sudah terhubung dengan data Surat Keluar.');
        }

        $bidang->delete();

        return redirect()->route('bidang.index')->with('success', 'Data bidang berhasil dihapus.');
    }
}
