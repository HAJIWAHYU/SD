<?php

namespace App\Http\Controllers;

use App\Mail\SuratKeluarWorkflowNotification;
use App\Models\Bidang;
use App\Models\KodeArsip;
use App\Models\Setting;
use App\Models\SuratKeluar;
use App\Models\SuratLog;
use App\Models\SuratMasuk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SuratKeluarController extends Controller
{
    private const CENTRAL_ROLES = ['admin', 'arsiparis_umum', 'ajudan', 'pimpinan'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $isCentral = in_array($user->role, self::CENTRAL_ROLES, true);

        $search = $request->input('search');
        $status = $request->input('status');
        $bidangId = $request->input('bidang_id');
        $kodeArsipId = $request->input('kode_arsip_id');

        $baseQuery = SuratKeluar::query()
            ->when(!$isCentral, function ($query) use ($user) {
                if (in_array($user->role, ['arsiparis_bidang', 'kabid'], true)) {
                    $query->where('bidang_id', $user->bidang_id);
                } else {
                    $query->where(function ($q) use ($user) {
                        $q->where('pemohon_staff_id', $user->id)
                            ->orWhere(function ($qt) use ($user) {
                                $qt->where('tujuan_user_id', $user->id)
                                    ->where('status', 'terkirim');
                            });
                    });
                }
            });

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'menunggu_penomoran' => (clone $baseQuery)->where('status', 'menunggu_penomoran')->count(),
            'menunggu_ttd_kabid' => (clone $baseQuery)->where('status', 'menunggu_ttd_kabid')->count(),
            'menunggu_ajudan' => (clone $baseQuery)->where('status', 'menunggu_verifikasi_ajudan')->count(),
            'menunggu_pimpinan' => (clone $baseQuery)->where('status', 'menunggu_ttd_pimpinan')->count(),
            'menunggu_upload_final' => (clone $baseQuery)->where('status', 'menunggu_upload_final')->count(),
            'ditandatangani' => (clone $baseQuery)->where('status', 'ditandatangani')->count(),
            'terkirim' => (clone $baseQuery)->where('status', 'terkirim')->count(),
            'dibatalkan' => (clone $baseQuery)->where('status', 'dibatalkan')->count(),
        ];

        $modeSuratKeluar = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual');

        $suratKeluars = (clone $baseQuery)
            ->with(['kodeArsip', 'bidang', 'creator', 'tujuanUser', 'suratMasuk'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('no_urut', 'like', '%' . $search . '%')
                        ->orWhere('nomor_surat', 'like', '%' . $search . '%')
                        ->orWhere('perihal', 'like', '%' . $search . '%')
                        ->orWhere('tujuan_surat', 'like', '%' . $search . '%')
                        ->orWhereHas('kodeArsip', fn ($qk) => $qk->where('kode', 'like', '%' . $search . '%'))
                        ->orWhereHas('bidang', fn ($qb) => $qb->where('nama_bidang', 'like', '%' . $search . '%'));
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->when($bidangId, fn ($query, $bidangId) => $query->where('bidang_id', $bidangId))
            ->when($kodeArsipId, fn ($query, $kodeArsipId) => $query->where('kode_arsip_id', $kodeArsipId))
            ->orderByRaw('CASE WHEN no_urut IS NULL THEN 0 ELSE 1 END ASC')
            ->orderByDesc('tahun_agenda')
            ->orderByDesc('no_urut')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $kodeArsips = KodeArsip::orderBy('kode')->get();

        return view('surat_keluar.index', compact(
            'suratKeluars',
            'bidangs',
            'kodeArsips',
            'summary',
            'isCentral',
            'modeSuratKeluar'
        ));
    }

    public function create(Request $request)
    {
        $user = $this->ensureArsiparisBidang();

        $kodeArsips = KodeArsip::active()->orderBy('kode')->get();
        $staffBidang = User::where('bidang_id', $user->bidang_id)
            ->orderBy('name')
            ->get();
        $allUsers = User::with('bidang')->orderBy('name')->get();
        $suratMasuks = SuratMasuk::orderByDesc('tahun_agenda')->orderByDesc('no_urut')->limit(100)->get();
        $selectedSuratMasukId = $request->input('surat_masuk_id');
        $modeSuratKeluar = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual');
        $previewNoUrut = SuratKeluar::nextNoUrut((int) now()->format('Y'));
        $previewFormat = Setting::getValue('format_nomor_surat_keluar', '{kode_arsip}/{no_urut}/DKP/{tahun}');

        return view('surat_keluar.create', compact(
            'kodeArsips',
            'staffBidang',
            'allUsers',
            'suratMasuks',
            'selectedSuratMasukId',
            'modeSuratKeluar',
            'previewNoUrut',
            'previewFormat'
        ));
    }

    public function store(Request $request)
    {
        $user = $this->ensureArsiparisBidang();

        $isMandiri = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual') === 'mandiri_ttd_manual';

        $validated = $request->validate([
            'kode_arsip_id' => ($isMandiri && $request->input('aksi_simpan') === 'ajukan')
                ? 'required|exists:kode_arsips,id'
                : 'nullable|exists:kode_arsips,id',
            'tanggal_surat' => 'required|date',
            'pemohon_staff_id' => 'nullable|exists:users,id',
            'tujuan_tipe' => ['required', Rule::in(['eksternal', 'internal'])],
            'tujuan_surat' => 'nullable|string|max:255',
            'tujuan_user_id' => 'required_if:tujuan_tipe,internal|nullable|exists:users,id',
            'perihal' => 'required|string|max:255',
            'isi' => 'nullable|string',
            'file_draft' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'surat_masuk_id' => 'nullable|exists:surat_masuks,id',
            'aksi_simpan' => ['required', Rule::in(['draft', 'ajukan'])],
        ]);

        $filePath = null;
        if ($request->hasFile('file_draft')) {
            $filePath = $request->file('file_draft')->store('surat_keluar/draft', 'public');
        }

        if ($validated['aksi_simpan'] === 'ajukan' && $isMandiri) {
            $suratKeluar = DB::transaction(function () use ($validated, $user, $filePath) {
                $tanggal = Carbon::parse($validated['tanggal_surat']);
                $tahun = (int) $tanggal->format('Y');

                // Row lock existing records for this year to prevent duplicate sequence numbers on concurrent WFH requests
                SuratKeluar::withTrashed()
                    ->where('tahun_agenda', $tahun)
                    ->lockForUpdate()
                    ->get(['id']);

                $noUrut = SuratKeluar::nextNoUrut($tahun);
                $kodeArsip = KodeArsip::findOrFail($validated['kode_arsip_id']);
                $nomorSurat = Setting::formatNomorSuratKeluar($kodeArsip->kode, $noUrut, $tanggal);
                $noUrutFmt = str_pad((string) $noUrut, 3, '0', STR_PAD_LEFT);

                $sk = SuratKeluar::create([
                    'tahun_agenda' => $tahun,
                    'no_urut' => $noUrut,
                    'kode_arsip_id' => $kodeArsip->id,
                    'nomor_surat' => $nomorSurat,
                    'tanggal_surat' => $validated['tanggal_surat'],
                    'bidang_id' => $user->bidang_id,
                    'pemohon_staff_id' => $validated['pemohon_staff_id'] ?? null,
                    'tujuan_tipe' => $validated['tujuan_tipe'],
                    'tujuan_surat' => $validated['tujuan_tipe'] === 'eksternal'
                        ? ($validated['tujuan_surat'] ?? null)
                        : (User::find($validated['tujuan_user_id'])?->name),
                    'tujuan_user_id' => $validated['tujuan_tipe'] === 'internal' ? ($validated['tujuan_user_id'] ?? null) : null,
                    'perihal' => $validated['perihal'],
                    'isi' => $validated['isi'] ?? null,
                    'file_draft' => $filePath,
                    'surat_masuk_id' => $validated['surat_masuk_id'] ?? null,
                    'status' => 'menunggu_upload_final',
                    'created_by' => $user->id,
                    'dinomori_by' => $user->id,
                    'dinomori_at' => now(),
                ]);

                $this->recordLog(
                    $sk,
                    "Nomor agenda {$noUrutFmt}/{$tahun} ({$nomorSurat}) diambil mandiri — menunggu TTD manual & scan final"
                );

                return $sk;
            });

            return redirect()->route('surat-keluar.show', $suratKeluar)->with(
                'success',
                "Nomor surat berhasil diambil: {$suratKeluar->nomor_surat}. Silakan cetak & lakukan TTD manual, lalu unggah scan final."
            );
        }

        $status = $validated['aksi_simpan'] === 'ajukan' ? 'menunggu_penomoran' : 'draft';

        $suratKeluar = SuratKeluar::create([
            'kode_arsip_id' => $validated['kode_arsip_id'] ?? null,
            'tanggal_surat' => $validated['tanggal_surat'],
            'bidang_id' => $user->bidang_id,
            'pemohon_staff_id' => $validated['pemohon_staff_id'] ?? null,
            'tujuan_tipe' => $validated['tujuan_tipe'],
            'tujuan_surat' => $validated['tujuan_tipe'] === 'eksternal'
                ? ($validated['tujuan_surat'] ?? null)
                : (User::find($validated['tujuan_user_id'])?->name),
            'tujuan_user_id' => $validated['tujuan_tipe'] === 'internal' ? ($validated['tujuan_user_id'] ?? null) : null,
            'perihal' => $validated['perihal'],
            'isi' => $validated['isi'] ?? null,
            'file_draft' => $filePath,
            'surat_masuk_id' => $validated['surat_masuk_id'] ?? null,
            'status' => $status,
            'created_by' => $user->id,
        ]);

        $this->recordLog(
            $suratKeluar,
            $status === 'menunggu_penomoran'
                ? 'Draft dibuat & diajukan ke Administrasi Umum untuk penomoran'
                : 'Draft surat keluar disimpan'
        );

        if ($status === 'menunggu_penomoran') {
            $this->notifyRole(
                'arsiparis_umum',
                $suratKeluar,
                'Pengajuan Nomor Surat Keluar Baru',
                "Bidang {$user->bidang?->nama_bidang} mengajukan surat keluar untuk diberi kode klasifikasi & nomor agenda."
            );
        }

        return redirect()->route('surat-keluar.show', $suratKeluar)->with(
            'success',
            $status === 'menunggu_penomoran'
                ? 'Surat keluar berhasil diajukan ke Administrasi Umum untuk penomoran.'
                : 'Draft surat keluar berhasil disimpan.'
        );
    }

    public function show(SuratKeluar $suratKeluar)
    {
        $this->authorizeView($suratKeluar);

        $suratKeluar->load([
            'kodeArsip',
            'bidang',
            'pemohonStaff',
            'tujuanUser.bidang',
            'suratMasuk',
            'creator',
            'dinomoriBy',
            'ttdKabidBy',
            'verifikasiAjudanBy',
            'ttdPimpinanBy',
            'logs.user',
        ]);

        $user = Auth::user();
        $canEdit = $this->canEdit($user, $suratKeluar);
        $canNomor = $user->isArsiparisUmum() && $suratKeluar->status === 'menunggu_penomoran';
        $canTtdKabid = $user->isKabid()
            && (int) $user->bidang_id === (int) $suratKeluar->bidang_id
            && $suratKeluar->status === 'menunggu_ttd_kabid';
        $canVerifikasiAjudan = $user->isAjudan() && $suratKeluar->status === 'menunggu_verifikasi_ajudan';
        $canTtdPimpinan = $user->isPimpinan() && $suratKeluar->status === 'menunggu_ttd_pimpinan';
        $canDistribusi = $user->isArsiparisBidang()
            && (int) $user->bidang_id === (int) $suratKeluar->bidang_id
            && in_array($suratKeluar->status, ['ditandatangani', 'menunggu_upload_final'], true);
        $canBatalkan = $suratKeluar->status === 'menunggu_upload_final'
            && $suratKeluar->no_urut !== null
            && (
                $user->isArsiparisUmum()
                || ($user->isArsiparisBidang() && (int) $user->bidang_id === (int) $suratKeluar->bidang_id)
            );

        $kodeArsips = $canNomor ? KodeArsip::active()->orderBy('kode')->get() : collect();
        $previewNoUrut = null;
        $previewFormat = null;
        if ($canNomor) {
            $tahun = (int) ($suratKeluar->tanggal_surat?->format('Y') ?? now()->format('Y'));
            $previewNoUrut = SuratKeluar::nextNoUrut($tahun);
            $previewFormat = Setting::getValue('format_nomor_surat_keluar', '{kode_arsip}/{no_urut}/DKP/{tahun}');
        }

        $lewatAjudan = Setting::getBool('surat_keluar_lewat_ajudan', true);
        $modeSuratKeluar = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual');

        return view('surat_keluar.show', compact(
            'suratKeluar',
            'canEdit',
            'canNomor',
            'canTtdKabid',
            'canVerifikasiAjudan',
            'canTtdPimpinan',
            'canDistribusi',
            'canBatalkan',
            'kodeArsips',
            'previewNoUrut',
            'previewFormat',
            'lewatAjudan',
            'modeSuratKeluar'
        ));
    }

    public function edit(SuratKeluar $suratKeluar)
    {
        $user = $this->ensureArsiparisBidang();

        if (!$this->canEdit($user, $suratKeluar)) {
            abort(403, 'Surat keluar ini tidak dapat diubah pada status saat ini.');
        }

        $kodeArsips = KodeArsip::active()->orderBy('kode')->get();
        $staffBidang = User::where('bidang_id', $user->bidang_id)->orderBy('name')->get();
        $allUsers = User::with('bidang')->orderBy('name')->get();
        $suratMasuks = SuratMasuk::orderByDesc('tahun_agenda')->orderByDesc('no_urut')->limit(100)->get();
        $modeSuratKeluar = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual');

        return view('surat_keluar.edit', compact(
            'suratKeluar',
            'kodeArsips',
            'staffBidang',
            'allUsers',
            'suratMasuks',
            'modeSuratKeluar'
        ));
    }

    public function update(Request $request, SuratKeluar $suratKeluar)
    {
        $user = $this->ensureArsiparisBidang();

        if (!$this->canEdit($user, $suratKeluar)) {
            abort(403, 'Surat keluar ini tidak dapat diubah pada status saat ini.');
        }

        $isMandiri = Setting::getValue('mode_surat_keluar', 'mandiri_ttd_manual') === 'mandiri_ttd_manual';

        $validated = $request->validate([
            'kode_arsip_id' => ($isMandiri && $suratKeluar->no_urut === null && $request->input('aksi_simpan') === 'ajukan')
                ? 'required|exists:kode_arsips,id'
                : 'nullable|exists:kode_arsips,id',
            'tanggal_surat' => 'required|date',
            'pemohon_staff_id' => 'nullable|exists:users,id',
            'tujuan_tipe' => ['required', Rule::in(['eksternal', 'internal'])],
            'tujuan_surat' => 'nullable|string|max:255',
            'tujuan_user_id' => 'required_if:tujuan_tipe,internal|nullable|exists:users,id',
            'perihal' => 'required|string|max:255',
            'isi' => 'nullable|string',
            'file_draft' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'surat_masuk_id' => 'nullable|exists:surat_masuks,id',
            'aksi_simpan' => ['required', Rule::in(['draft', 'ajukan'])],
        ]);

        $filePath = $suratKeluar->file_draft;
        if ($request->hasFile('file_draft')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file_draft')->store('surat_keluar/draft', 'public');
        }

        // Direct self-numbering when submitting an unnumbered draft in mandiri mode
        if ($validated['aksi_simpan'] === 'ajukan' && $isMandiri && $suratKeluar->no_urut === null) {
            DB::transaction(function () use ($validated, $suratKeluar, $user, $filePath) {
                $tanggal = Carbon::parse($validated['tanggal_surat']);
                $tahun = (int) $tanggal->format('Y');

                SuratKeluar::withTrashed()
                    ->where('tahun_agenda', $tahun)
                    ->lockForUpdate()
                    ->get(['id']);

                $noUrut = SuratKeluar::nextNoUrut($tahun);
                $kodeArsip = KodeArsip::findOrFail($validated['kode_arsip_id']);
                $nomorSurat = Setting::formatNomorSuratKeluar($kodeArsip->kode, $noUrut, $tanggal);
                $noUrutFmt = str_pad((string) $noUrut, 3, '0', STR_PAD_LEFT);

                $suratKeluar->update([
                    'tahun_agenda' => $tahun,
                    'no_urut' => $noUrut,
                    'kode_arsip_id' => $kodeArsip->id,
                    'nomor_surat' => $nomorSurat,
                    'tanggal_surat' => $validated['tanggal_surat'],
                    'pemohon_staff_id' => $validated['pemohon_staff_id'] ?? null,
                    'tujuan_tipe' => $validated['tujuan_tipe'],
                    'tujuan_surat' => $validated['tujuan_tipe'] === 'eksternal'
                        ? ($validated['tujuan_surat'] ?? null)
                        : (User::find($validated['tujuan_user_id'])?->name),
                    'tujuan_user_id' => $validated['tujuan_tipe'] === 'internal' ? ($validated['tujuan_user_id'] ?? null) : null,
                    'perihal' => $validated['perihal'],
                    'isi' => $validated['isi'] ?? null,
                    'file_draft' => $filePath,
                    'surat_masuk_id' => $validated['surat_masuk_id'] ?? null,
                    'status' => 'menunggu_upload_final',
                    'alasan_tolak' => null,
                    'dinomori_by' => $user->id,
                    'dinomori_at' => now(),
                ]);

                $this->recordLog(
                    $suratKeluar,
                    "Nomor agenda {$noUrutFmt}/{$tahun} ({$nomorSurat}) diambil mandiri — menunggu TTD manual & scan final"
                );
            });

            return redirect()->route('surat-keluar.show', $suratKeluar)->with(
                'success',
                "Nomor surat berhasil diambil: {$suratKeluar->fresh()->nomor_surat}. Silakan cetak & lakukan TTD manual."
            );
        }

        $newStatus = $suratKeluar->status;
        if ($validated['aksi_simpan'] === 'ajukan') {
            // Preserve existing agenda number on revision!
            $newStatus = $suratKeluar->no_urut !== null
                ? 'menunggu_ttd_kabid'
                : 'menunggu_penomoran';
        }

        $suratKeluar->update([
            'kode_arsip_id' => $validated['kode_arsip_id'] ?? $suratKeluar->kode_arsip_id,
            'tanggal_surat' => $validated['tanggal_surat'],
            'pemohon_staff_id' => $validated['pemohon_staff_id'] ?? null,
            'tujuan_tipe' => $validated['tujuan_tipe'],
            'tujuan_surat' => $validated['tujuan_tipe'] === 'eksternal'
                ? ($validated['tujuan_surat'] ?? null)
                : (User::find($validated['tujuan_user_id'])?->name),
            'tujuan_user_id' => $validated['tujuan_tipe'] === 'internal' ? ($validated['tujuan_user_id'] ?? null) : null,
            'perihal' => $validated['perihal'],
            'isi' => $validated['isi'] ?? null,
            'file_draft' => $filePath,
            'surat_masuk_id' => $validated['surat_masuk_id'] ?? null,
            'status' => $newStatus,
            'alasan_tolak' => $validated['aksi_simpan'] === 'ajukan' ? null : $suratKeluar->alasan_tolak,
        ]);

        if ($newStatus === 'menunggu_penomoran') {
            $this->recordLog($suratKeluar, 'Draft diperbarui & diajukan ke Administrasi Umum untuk penomoran');
            $this->notifyRole(
                'arsiparis_umum',
                $suratKeluar,
                'Pengajuan Nomor Surat Keluar',
                'Terdapat surat keluar yang diajukan untuk diberi kode klasifikasi & nomor agenda.'
            );
        } elseif ($newStatus === 'menunggu_ttd_kabid') {
            $this->recordLog($suratKeluar, 'Revisi diperbarui & diajukan kembali ke Kepala Bidang (nomor agenda dipertahankan)');
            $this->notifyKabidBidang(
                $suratKeluar,
                'Revisi Surat Keluar Siap TTD Kabid',
                'Arsiparis Bidang telah memperbaiki surat keluar. Mohon tinjau kembali untuk TTD tingkat bidang.'
            );
        } else {
            $this->recordLog($suratKeluar, 'Draft surat keluar diperbarui');
        }

        return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat keluar berhasil diperbarui.');
    }

    public function destroy(SuratKeluar $suratKeluar)
    {
        $user = $this->ensureArsiparisBidang();

        if ((int) $user->bidang_id !== (int) $suratKeluar->bidang_id || $suratKeluar->status !== 'draft') {
            abort(403, 'Hanya draft surat keluar milik bidang Anda yang dapat dihapus.');
        }

        $this->recordLog($suratKeluar, 'Draft surat keluar dihapus');
        $suratKeluar->delete();

        return redirect()->route('surat-keluar.index')->with('success', 'Draft surat keluar berhasil dihapus.');
    }

    public function beriNomor(Request $request, SuratKeluar $suratKeluar)
    {
        if (!Auth::user()->isArsiparisUmum()) {
            abort(403, 'Hanya Arsiparis Umum yang dapat memberikan nomor surat keluar.');
        }

        if ($suratKeluar->status !== 'menunggu_penomoran') {
            return back()->with('error', 'Surat ini tidak dalam status menunggu penomoran.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['nomor', 'revisi'])],
            'kode_arsip_id' => 'required_if:keputusan,nomor|nullable|exists:kode_arsips,id',
            'nomor_surat_manual' => 'nullable|string|max:255',
            'alasan_tolak' => 'required_if:keputusan,revisi|nullable|string|max:1000',
        ]);

        if ($validated['keputusan'] === 'revisi') {
            $suratKeluar->update([
                'status' => 'revisi',
                'alasan_tolak' => $validated['alasan_tolak'],
            ]);
            $this->recordLog($suratKeluar, 'Dikembalikan untuk revisi oleh Administrasi Umum', $validated['alasan_tolak']);
            $this->notifyCreator($suratKeluar, 'Surat Keluar Perlu Revisi', 'Administrasi Umum mengembalikan surat untuk revisi: ' . $validated['alasan_tolak']);

            return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat dikembalikan ke Arsiparis Bidang untuk revisi.');
        }

        DB::transaction(function () use ($validated, $suratKeluar) {
            $kodeArsip = KodeArsip::findOrFail($validated['kode_arsip_id']);
            $tanggal = $suratKeluar->tanggal_surat ?? now();
            $tahun = (int) Carbon::parse($tanggal)->format('Y');
            $noUrut = SuratKeluar::nextNoUrut($tahun);

            $nomorSurat = !empty($validated['nomor_surat_manual'])
                ? trim($validated['nomor_surat_manual'])
                : Setting::formatNomorSuratKeluar($kodeArsip->kode, $noUrut, Carbon::parse($tanggal));

            $suratKeluar->update([
                'tahun_agenda' => $tahun,
                'no_urut' => $noUrut,
                'kode_arsip_id' => $kodeArsip->id,
                'nomor_surat' => $nomorSurat,
                'status' => 'menunggu_ttd_kabid',
                'alasan_tolak' => null,
                'dinomori_by' => Auth::id(),
                'dinomori_at' => now(),
            ]);

            $noUrutFmt = str_pad((string) $noUrut, 3, '0', STR_PAD_LEFT);
            $this->recordLog(
                $suratKeluar,
                "Diberi nomor agenda {$noUrutFmt}/{$tahun} ({$nomorSurat}) & diteruskan ke Kepala Bidang"
            );
        });

        $this->notifyKabidBidang(
            $suratKeluar->fresh(),
            'Surat Keluar Menunggu TTD Kepala Bidang',
            "Surat keluar {$suratKeluar->fresh()->nomor_surat} telah diberi nomor agenda oleh Admin Umum dan menunggu TTD Anda."
        );

        return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Nomor surat berhasil diberikan dan diteruskan ke Kepala Bidang.');
    }

    public function ttdKabid(Request $request, SuratKeluar $suratKeluar)
    {
        $user = Auth::user();

        if (!$user->isKabid() || (int) $user->bidang_id !== (int) $suratKeluar->bidang_id) {
            abort(403, 'Hanya Kepala Bidang dari bidang pengaju yang dapat menandatangani tahap ini.');
        }

        if ($suratKeluar->status !== 'menunggu_ttd_kabid') {
            return back()->with('error', 'Surat ini tidak dalam status menunggu TTD Kabid.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'revisi'])],
            'alasan_tolak' => 'required_if:keputusan,revisi|nullable|string|max:1000',
            'catatan' => 'nullable|string|max:1000',
        ]);

        if ($validated['keputusan'] === 'revisi') {
            $suratKeluar->update([
                'status' => 'revisi',
                'alasan_tolak' => $validated['alasan_tolak'],
            ]);
            $this->recordLog($suratKeluar, 'Kepala Bidang meminta revisi', $validated['alasan_tolak']);
            $this->notifyCreator($suratKeluar, 'Surat Keluar Perlu Revisi (Kabid)', $validated['alasan_tolak']);

            return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat dikembalikan untuk revisi.');
        }

        $lewatAjudan = Setting::getBool('surat_keluar_lewat_ajudan', true);
        $nextStatus = $lewatAjudan ? 'menunggu_verifikasi_ajudan' : 'menunggu_ttd_pimpinan';

        $suratKeluar->update([
            'status' => $nextStatus,
            'alasan_tolak' => null,
            'ttd_kabid_by' => $user->id,
            'ttd_kabid_at' => now(),
        ]);

        $aksi = $lewatAjudan
            ? 'Ditandatangani Kepala Bidang & diteruskan ke Ajudan'
            : 'Ditandatangani Kepala Bidang & langsung diteruskan ke Kepala Dinas';

        $this->recordLog($suratKeluar, $aksi, $validated['catatan'] ?? null);

        $this->notifyRole(
            $lewatAjudan ? 'ajudan' : 'pimpinan',
            $suratKeluar,
            $lewatAjudan ? 'Surat Keluar Menunggu Verifikasi Ajudan' : 'Surat Keluar Menunggu TTD Kepala Dinas',
            "Surat keluar {$suratKeluar->nomor_surat} telah ditandatangani Kepala Bidang."
        );

        return redirect()->route('surat-keluar.show', $suratKeluar)->with(
            'success',
            $lewatAjudan ? 'Disetujui & diteruskan ke Ajudan.' : 'Disetujui & langsung diteruskan ke Kepala Dinas.'
        );
    }

    public function verifikasiAjudan(Request $request, SuratKeluar $suratKeluar)
    {
        if (!Auth::user()->isAjudan()) {
            abort(403, 'Hanya Ajudan yang dapat memverifikasi pengajuan surat keluar.');
        }

        if ($suratKeluar->status !== 'menunggu_verifikasi_ajudan') {
            return back()->with('error', 'Surat ini tidak dalam status menunggu verifikasi Ajudan.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'revisi'])],
            'alasan_tolak' => 'required_if:keputusan,revisi|nullable|string|max:1000',
            'catatan' => 'nullable|string|max:1000',
        ]);

        if ($validated['keputusan'] === 'revisi') {
            $suratKeluar->update([
                'status' => 'revisi',
                'alasan_tolak' => $validated['alasan_tolak'],
            ]);
            $this->recordLog($suratKeluar, 'Ajudan meminta revisi', $validated['alasan_tolak']);
            $this->notifyCreator($suratKeluar, 'Surat Keluar Perlu Revisi (Ajudan)', $validated['alasan_tolak']);

            return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat dikembalikan untuk revisi.');
        }

        $suratKeluar->update([
            'status' => 'menunggu_ttd_pimpinan',
            'verifikasi_ajudan_by' => Auth::id(),
            'verifikasi_ajudan_at' => now(),
        ]);

        $this->recordLog($suratKeluar, 'Diverifikasi Ajudan & diteruskan ke Kepala Dinas', $validated['catatan'] ?? null);
        $this->notifyRole(
            'pimpinan',
            $suratKeluar,
            'Surat Keluar Menunggu TTD Kepala Dinas',
            "Ajudan telah memverifikasi surat keluar {$suratKeluar->nomor_surat}. Siap untuk ditandatangani."
        );

        return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat diteruskan ke Kepala Dinas untuk TTD akhir.');
    }

    public function ttdPimpinan(Request $request, SuratKeluar $suratKeluar)
    {
        if (!Auth::user()->isPimpinan()) {
            abort(403, 'Hanya Kepala Dinas (Pimpinan) yang dapat memberikan TTD akhir.');
        }

        if ($suratKeluar->status !== 'menunggu_ttd_pimpinan') {
            return back()->with('error', 'Surat ini tidak dalam status menunggu TTD Kepala Dinas.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'revisi'])],
            'alasan_tolak' => 'required_if:keputusan,revisi|nullable|string|max:1000',
            'catatan' => 'nullable|string|max:1000',
        ]);

        if ($validated['keputusan'] === 'revisi') {
            $suratKeluar->update([
                'status' => 'revisi',
                'alasan_tolak' => $validated['alasan_tolak'],
            ]);
            $this->recordLog($suratKeluar, 'Kepala Dinas meminta revisi', $validated['alasan_tolak']);
            $this->notifyCreator($suratKeluar, 'Surat Keluar Perlu Revisi (Kepala Dinas)', $validated['alasan_tolak']);

            return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat dikembalikan untuk revisi.');
        }

        $suratKeluar->update([
            'status' => 'ditandatangani',
            'ttd_pimpinan_by' => Auth::id(),
            'ttd_pimpinan_at' => now(),
        ]);

        $this->recordLog($suratKeluar, 'Ditandatangani Kepala Dinas & dikembalikan ke Bidang', $validated['catatan'] ?? null);
        $this->notifyCreator(
            $suratKeluar,
            'Surat Keluar Sudah Ditandatangani Kadis',
            "Surat keluar {$suratKeluar->nomor_surat} sudah ditandatangani Kepala Dinas. Silakan unggah scan final dan distribusikan."
        );

        return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat berhasil ditandatangani & dikembalikan ke Arsiparis Bidang.');
    }

    public function distribusi(Request $request, SuratKeluar $suratKeluar)
    {
        $user = $this->ensureArsiparisBidang();

        if ((int) $user->bidang_id !== (int) $suratKeluar->bidang_id) {
            abort(403, 'Hanya Arsiparis Bidang pengaju yang dapat mendistribusikan surat ini.');
        }

        if (!in_array($suratKeluar->status, ['ditandatangani', 'menunggu_upload_final'], true)) {
            return back()->with('error', 'Surat belum siap didistribusikan.');
        }

        $isManualTtd = $suratKeluar->status === 'menunggu_upload_final';

        $validated = $request->validate([
            'tanggal_kirim' => 'required|date',
            'file_final' => $isManualTtd
                ? 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240'
                : 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'tujuan_surat' => 'nullable|string|max:255',
        ]);

        $filePath = $suratKeluar->file_final;
        if ($request->hasFile('file_final')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file_final')->store('surat_keluar/final', 'public');
        }

        $suratKeluar->update([
            'tanggal_kirim' => $validated['tanggal_kirim'],
            'file_final' => $filePath,
            'tujuan_surat' => !empty($validated['tujuan_surat']) ? $validated['tujuan_surat'] : $suratKeluar->tujuan_surat,
            'status' => 'terkirim',
        ]);

        $this->recordLog(
            $suratKeluar,
            $isManualTtd
                ? 'Scan final bertanda tangan manual diunggah & surat dikirim'
                : 'Surat keluar didistribusikan / dikirim',
            'Tujuan: ' . ($suratKeluar->tujuan_surat ?: '-')
        );

        if ($suratKeluar->tujuan_tipe === 'internal' && $suratKeluar->tujuanUser) {
            $this->sendNotification(
                $suratKeluar->tujuanUser->email,
                $suratKeluar,
                'Surat Keluar Internal untuk Anda',
                "Surat keluar {$suratKeluar->nomor_surat} telah dikirim kepada Anda."
            );
        }

        return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Surat keluar berhasil didistribusikan dan tercatat di Buku Agenda.');
    }

    public function batalkan(Request $request, SuratKeluar $suratKeluar)
    {
        $user = Auth::user();
        $allowed = $user->isArsiparisUmum()
            || ($user->isArsiparisBidang() && (int) $user->bidang_id === (int) $suratKeluar->bidang_id);

        if (!$allowed) {
            abort(403, 'Anda tidak berhak membatalkan nomor surat keluar ini.');
        }

        if ($suratKeluar->status !== 'menunggu_upload_final' || $suratKeluar->no_urut === null) {
            return back()->with('error', 'Hanya nomor yang diambil mandiri dan belum terkirim yang dapat dibatalkan.');
        }

        $validated = $request->validate([
            'alasan_tolak' => 'required|string|max:1000',
        ]);

        $suratKeluar->update([
            'status' => 'dibatalkan',
            'alasan_tolak' => $validated['alasan_tolak'],
        ]);

        $this->recordLog(
            $suratKeluar,
            "Nomor agenda {$suratKeluar->no_urut_format}/{$suratKeluar->tahun_agenda} dibatalkan (nomor tetap tersimpan di buku agenda)",
            $validated['alasan_tolak']
        );

        return redirect()->route('surat-keluar.show', $suratKeluar)->with('success', 'Nomor surat telah ditandai dibatalkan. Nomor urut tetap tercatat agar tidak terjadi celah agenda.');
    }

    public function download(SuratKeluar $suratKeluar, string $tipe)
    {
        $this->authorizeView($suratKeluar);

        $path = $tipe === 'final' ? $suratKeluar->file_final : $suratKeluar->file_draft;

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas surat keluar tidak ditemukan.');
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $prefix = $tipe === 'final' ? 'Final' : 'Draft';
        $no = $suratKeluar->no_urut !== null ? $suratKeluar->no_urut_format : $suratKeluar->id;
        $slug = Str::slug($suratKeluar->perihal) ?: 'surat';

        return response()->download(Storage::disk('public')->path($path), "SuratKeluar_{$prefix}_{$no}_{$slug}.{$ext}");
    }

    private function ensureArsiparisBidang(): User
    {
        $user = Auth::user();
        if (!$user->isArsiparisBidang()) {
            abort(403, 'Hanya Arsiparis Bidang yang dapat melakukan aksi ini.');
        }

        return $user;
    }

    private function canEdit(User $user, SuratKeluar $suratKeluar): bool
    {
        return $user->isArsiparisBidang()
            && (int) $user->bidang_id === (int) $suratKeluar->bidang_id
            && in_array($suratKeluar->status, ['draft', 'revisi'], true);
    }

    private function authorizeView(SuratKeluar $suratKeluar): void
    {
        $user = Auth::user();

        if (in_array($user->role, self::CENTRAL_ROLES, true)) {
            return;
        }

        if (in_array($user->role, ['arsiparis_bidang', 'kabid'], true) && (int) $user->bidang_id === (int) $suratKeluar->bidang_id) {
            return;
        }

        if ((int) $suratKeluar->pemohon_staff_id === (int) $user->id) {
            return;
        }

        if ((int) $suratKeluar->tujuan_user_id === (int) $user->id && $suratKeluar->status === 'terkirim') {
            return;
        }

        abort(403, 'Anda tidak memiliki hak untuk mengakses surat keluar ini.');
    }

    private function recordLog(SuratKeluar $suratKeluar, string $aksi, ?string $catatan = null): void
    {
        SuratLog::create([
            'loggable_type' => SuratKeluar::class,
            'loggable_id' => $suratKeluar->id,
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'catatan' => $catatan,
            'created_at' => now(),
        ]);
    }

    private function notifyRole(string $role, SuratKeluar $suratKeluar, string $judul, string $pesan): void
    {
        foreach (User::where('role', $role)->pluck('email')->filter() as $email) {
            $this->sendNotification($email, $suratKeluar, $judul, $pesan);
        }
    }

    private function notifyKabidBidang(SuratKeluar $suratKeluar, string $judul, string $pesan): void
    {
        $emails = User::where('role', 'kabid')->where('bidang_id', $suratKeluar->bidang_id)->pluck('email')->filter();
        foreach ($emails as $email) {
            $this->sendNotification($email, $suratKeluar, $judul, $pesan);
        }
    }

    private function notifyCreator(SuratKeluar $suratKeluar, string $judul, string $pesan): void
    {
        if ($suratKeluar->creator?->email) {
            $this->sendNotification($suratKeluar->creator->email, $suratKeluar, $judul, $pesan);
        }
    }

    private function sendNotification(string $email, SuratKeluar $suratKeluar, string $judul, string $pesan): void
    {
        try {
            Mail::to($email)->send(new SuratKeluarWorkflowNotification($suratKeluar, $judul, $pesan));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi surat keluar: ' . $e->getMessage());
        }
    }
}
