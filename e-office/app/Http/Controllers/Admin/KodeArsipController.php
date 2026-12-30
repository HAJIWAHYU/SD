<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KodeArsip;
use Illuminate\Http\Request;

class KodeArsipController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $kodeArsips = KodeArsip::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', '%' . $search . '%')
                        ->orWhere('nama_klasifikasi', 'like', '%' . $search . '%')
                        ->orWhere('deskripsi', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('kode')
            ->paginate(15)
            ->withQueryString();

        return view('kode_arsip.index', compact('kodeArsips'));
    }

    public function create()
    {
        return view('kode_arsip.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:kode_arsips,kode',
            'nama_klasifikasi' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        KodeArsip::create([
            'kode' => trim($validated['kode']),
            'nama_klasifikasi' => $validated['nama_klasifikasi'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('kode-arsip.index')->with('success', 'Kode arsip berhasil ditambah.');
    }

    public function edit(KodeArsip $kodeArsip)
    {
        return view('kode_arsip.edit', compact('kodeArsip'));
    }

    public function update(Request $request, KodeArsip $kodeArsip)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:kode_arsips,kode,' . $kodeArsip->id,
            'nama_klasifikasi' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $kodeArsip->update([
            'kode' => trim($validated['kode']),
            'nama_klasifikasi' => $validated['nama_klasifikasi'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('kode-arsip.index')->with('success', 'Kode arsip berhasil diupdate.');
    }

    public function destroy(KodeArsip $kodeArsip)
    {
        if ($kodeArsip->suratMasuks()->exists() || $kodeArsip->suratKeluars()->exists()) {
            return redirect()->route('kode-arsip.index')->with('error', 'Kode arsip sedang digunakan pada surat dan tidak dapat dihapus.');
        }

        $kodeArsip->delete();

        return redirect()->route('kode-arsip.index')->with('success', 'Kode arsip berhasil dihapus.');
    }
}
