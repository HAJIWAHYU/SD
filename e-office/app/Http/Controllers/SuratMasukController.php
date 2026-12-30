<?php

namespace App\Http\Controllers;

use App\Mail\SuratMasukWorkflowNotification;
use App\Models\KodeArsip;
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

class SuratMasukController extends Controller
{
    private const CENTRAL_ROLES = ['admin', 'arsiparis_umum', 'ajudan', 'pimpinan'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $isCentral = in_array($user->role, self::CENTRAL_ROLES, true);

        $search = $request->input('search');
        $status = $request->input('status');
        $sifat = $request->input('sifat');
        $kodeArsipId = $request->input('kode_arsip_id');
        $tahun = $request->input('tahun');

        $baseQuery = SuratMasuk::query()
            ->when(!$isCentral, function ($query) use ($user) {
                $query->whereNotNull('diteruskan_unit_at')
                    ->whereHas('disposisis.penerimas', function ($qp) use ($user) {
                        $qp->where('user_id', $user->id)
                            ->when($user->bidang_id, function ($qb) use ($user) {
                                $qb->orWhere(function ($qbi) use ($user) {
                                    $qbi->where('bidang_id', $user->bidang_id)
                                        ->whereNull('user_id');
                                });
                            });
                    });
            });

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'menunggu_ajudan' => (clone $baseQuery)->where('status', 'menunggu_verifikasi_ajudan')->count(),
            'menunggu_disposisi' => (clone $baseQuery)->where('status', 'menunggu_disposisi')->count(),
            'ditolak' => (clone $baseQuery)->whereIn('status', ['ditolak_umum', 'ditolak_ajudan'])->count(),
            'aktif' => (clone $baseQuery)->whereIn('status', ['sudah_didisposisi', 'diteruskan_unit', 'diterima_unit', 'diproses'])->count(),
            'selesai' => (clone $baseQuery)->whereIn('status', ['selesai', 'diarsipkan'])->count(),
        ];

        $suratMasuks = (clone $baseQuery)
            ->with(['kodeArsip', 'creator', 'ajudan', 'disposisis.penerimas.bidang'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('no_urut', 'like', '%' . $search . '%')
                        ->orWhere('nomor_surat', 'like', '%' . $search . '%')
                        ->orWhere('surat_dari', 'like', '%' . $search . '%')
                        ->orWhere('perihal', 'like', '%' . $search . '%')
                        ->orWhereHas('kodeArsip', function ($qk) use ($search) {
                            $qk->where('kode', 'like', '%' . $search . '%')
                                ->orWhere('nama_klasifikasi', 'like', '%' . $search . '%');
                        });
                });
            })
            ->when($status, function ($query, $status) {
                if ($status === 'ditolak') {
                    return $query->whereIn('status', ['ditolak_umum', 'ditolak_ajudan']);
                }

                return $query->where('status', $status);
            })
            ->when($sifat, fn ($query, $sifat) => $query->where('sifat', $sifat))
            ->when($kodeArsipId, fn ($query, $kodeArsipId) => $query->where('kode_arsip_id', $kodeArsipId))
            ->when($tahun, fn ($query, $tahun) => $query->where('tahun_agenda', $tahun))
            ->orderByDesc('tahun_agenda')
            ->orderByDesc('no_urut')
            ->paginate(15)
            ->withQueryString();

        $kodeArsips = KodeArsip::orderBy('kode')->get();
        $tahuns = SuratMasuk::select('tahun_agenda')
            ->distinct()
            ->orderByDesc('tahun_agenda')
            ->pluck('tahun_agenda');

        return view('surat_masuk.index', compact(
            'suratMasuks',
            'kodeArsips',
            'tahuns',
            'summary',
            'isCentral'
        ));
    }

    public function create()
    {
        $this->ensureArsiparisUmum();

        $kodeArsips = KodeArsip::active()->orderBy('kode')->get();
        $defaultTahun = (int) now()->format('Y');
        $previewNoUrut = SuratMasuk::nextNoUrut($defaultTahun);

        return view('surat_masuk.create', compact('kodeArsips', 'defaultTahun', 'previewNoUrut'));
    }

    public function store(Request $request)
    {
        $this->ensureArsiparisUmum();

        $validated = $request->validate([
            'kode_arsip_id' => 'nullable|exists:kode_arsips,id',
            'surat_dari' => 'required|string|max:255',
            'nomor_surat' => 'nullable|string|max:255',
            'tanggal_surat' => 'nullable|date',
            'tanggal_diterima' => 'required|date',
            'waktu_diterima' => 'nullable|date_format:H:i',
            'sifat' => ['required', Rule::in(array_keys(SuratMasuk::SIFAT_LABELS))],
            'perihal' => 'required|string|max:255',
            'ringkasan' => 'nullable|string',
            'file_surat' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'hasil_pemeriksaan' => ['required', Rule::in(['lolos', 'tolak'])],
            'alasan_tolak' => 'required_if:hasil_pemeriksaan,tolak|nullable|string|max:1000',
        ]);

        $tahunAgenda = (int) Carbon::parse($validated['tanggal_diterima'])->format('Y');
        $status = $validated['hasil_pemeriksaan'] === 'lolos'
            ? 'menunggu_verifikasi_ajudan'
            : 'ditolak_umum';

        $filePath = null;
        if ($request->hasFile('file_surat')) {
            $filePath = $request->file('file_surat')->store('surat_masuk', 'public');
        }

        $suratMasuk = DB::transaction(function () use ($validated, $tahunAgenda, $status, $filePath) {
            $noUrut = SuratMasuk::nextNoUrut($tahunAgenda);

            $surat = SuratMasuk::create([
                'tahun_agenda' => $tahunAgenda,
                'no_urut' => $noUrut,
                'kode_arsip_id' => $validated['kode_arsip_id'] ?? null,
                'surat_dari' => $validated['surat_dari'],
                'nomor_surat' => $validated['nomor_surat'] ?? null,
                'tanggal_surat' => $validated['tanggal_surat'] ?? null,
                'tanggal_diterima' => $validated['tanggal_diterima'],
                'waktu_diterima' => $validated['waktu_diterima'] ?? null,
                'sifat' => $validated['sifat'],
                'perihal' => $validated['perihal'],
                'ringkasan' => $validated['ringkasan'] ?? null,
                'file_surat' => $filePath,
                'status' => $status,
                'alasan_tolak' => $status === 'ditolak_umum' ? ($validated['alasan_tolak'] ?? null) : null,
                'created_by' => Auth::id(),
            ]);

            $aksi = $status === 'menunggu_verifikasi_ajudan'
                ? 'Dicatat & diteruskan ke Ajudan'
                : 'Ditolak pada pemeriksaan Administrasi Umum';

            $this->recordLog(
                $surat,
                $aksi,
                $status === 'ditolak_umum' ? ($validated['alasan_tolak'] ?? null) : null
            );

            return $surat;
        });

        if ($status === 'menunggu_verifikasi_ajudan') {
            $this->notifyRole(
                'ajudan',
                $suratMasuk,
                'Surat Masuk Baru Menunggu Verifikasi',
                'Administrasi Umum telah mencatat surat masuk baru dan meneruskannya untuk pemeriksaan Anda.'
            );
        }

        $message = $status === 'menunggu_verifikasi_ajudan'
            ? "Surat masuk {$suratMasuk->no_urut_format} berhasil dicatat dan diteruskan ke Ajudan."
            : "Surat masuk {$suratMasuk->no_urut_format} dicatat dengan status ditolak pada pemeriksaan awal.";

        return redirect()->route('surat-masuk.show', $suratMasuk)->with('success', $message);
    }

    public function show(SuratMasuk $suratMasuk)
    {
        $this->authorizeView($suratMasuk);

        $suratMasuk->load([
            'kodeArsip',
            'creator.bidang',
            'ajudan',
            'disposisis.pengirim',
            'disposisis.penerimas.bidang',
            'disposisis.penerimas.user',
            'disposisis.penerimas.diterimaOleh',
            'logs.user',
            'suratKeluarBalasan',
        ]);

        $user = Auth::user();
        $canEdit = $this->canEditOrDelete($suratMasuk);
        $canVerifyAjudan = $user->isAjudan() && $suratMasuk->status === 'menunggu_verifikasi_ajudan';
        $rootDisposisi = $suratMasuk->disposisis->firstWhere('parent_id', null);

        $canDisposisiPimpinan = $user->isPimpinan() && $suratMasuk->status === 'menunggu_disposisi';
        $canKembalikanAdmin = $user->isAjudan()
            && $suratMasuk->status === 'sudah_didisposisi'
            && $rootDisposisi !== null
            && $rootDisposisi->dikembalikan_ke_admin_at === null;
        $canKirimUnit = $user->isArsiparisUmum()
            && $rootDisposisi !== null
            && $rootDisposisi->dikembalikan_ke_admin_at !== null
            && $suratMasuk->diteruskan_unit_at === null;
        $canArsipkan = $user->isArsiparisUmum() && $suratMasuk->status === 'selesai';

        $tujuanBidangs = $canDisposisiPimpinan
            ? \App\Models\Bidang::tujuanDisposisi()->orderBy('id')->get()
            : collect();

        $myPenerimas = $suratMasuk->disposisis
            ->flatMap->penerimas
            ->filter(function ($p) use ($user) {
                if ($p->user_id !== null) {
                    return (int) $p->user_id === (int) $user->id;
                }

                return $user->isKabid()
                    && $user->bidang_id !== null
                    && (int) $p->bidang_id === (int) $user->bidang_id;
            })
            ->values();

        $forwardTargets = collect();
        if (($user->isKabid() || $user->isKasi()) && $user->bidang_id) {
            $roles = $user->isKabid() ? ['kasi', 'staff'] : ['staff'];
            $forwardTargets = User::where('bidang_id', $user->bidang_id)
                ->whereIn('role', $roles)
                ->orderByRaw("CASE WHEN role = 'kasi' THEN 1 ELSE 2 END ASC")
                ->orderBy('name')
                ->get();
        }

        return view('surat_masuk.show', compact(
            'suratMasuk',
            'canEdit',
            'canVerifyAjudan',
            'rootDisposisi',
            'canDisposisiPimpinan',
            'canKembalikanAdmin',
            'canKirimUnit',
            'canArsipkan',
            'tujuanBidangs',
            'myPenerimas',
            'forwardTargets'
        ));
    }

    public function edit(SuratMasuk $suratMasuk)
    {
        $this->ensureArsiparisUmum();

        if (!$this->canEditOrDelete($suratMasuk)) {
            abort(403, 'Surat yang sudah diverifikasi Ajudan tidak dapat diubah lagi.');
        }

        $kodeArsips = KodeArsip::orderBy('kode')->get();

        return view('surat_masuk.edit', compact('suratMasuk', 'kodeArsips'));
    }

    public function update(Request $request, SuratMasuk $suratMasuk)
    {
        $this->ensureArsiparisUmum();

        if (!$this->canEditOrDelete($suratMasuk)) {
            abort(403, 'Surat yang sudah diverifikasi Ajudan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'kode_arsip_id' => 'nullable|exists:kode_arsips,id',
            'surat_dari' => 'required|string|max:255',
            'nomor_surat' => 'nullable|string|max:255',
            'tanggal_surat' => 'nullable|date',
            'tanggal_diterima' => 'required|date',
            'waktu_diterima' => 'nullable|date_format:H:i',
            'sifat' => ['required', Rule::in(array_keys(SuratMasuk::SIFAT_LABELS))],
            'perihal' => 'required|string|max:255',
            'ringkasan' => 'nullable|string',
            'file_surat' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'hasil_pemeriksaan' => ['required', Rule::in(['lolos', 'tolak'])],
            'alasan_tolak' => 'required_if:hasil_pemeriksaan,tolak|nullable|string|max:1000',
        ]);

        $newStatus = $validated['hasil_pemeriksaan'] === 'lolos'
            ? 'menunggu_verifikasi_ajudan'
            : 'ditolak_umum';
        $oldStatus = $suratMasuk->status;

        $filePath = $suratMasuk->file_surat;
        if ($request->hasFile('file_surat')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file_surat')->store('surat_masuk', 'public');
        }

        $suratMasuk->update([
            'kode_arsip_id' => $validated['kode_arsip_id'] ?? null,
            'surat_dari' => $validated['surat_dari'],
            'nomor_surat' => $validated['nomor_surat'] ?? null,
            'tanggal_surat' => $validated['tanggal_surat'] ?? null,
            'tanggal_diterima' => $validated['tanggal_diterima'],
            'waktu_diterima' => $validated['waktu_diterima'] ?? null,
            'sifat' => $validated['sifat'],
            'perihal' => $validated['perihal'],
            'ringkasan' => $validated['ringkasan'] ?? null,
            'file_surat' => $filePath,
            'status' => $newStatus,
            'alasan_tolak' => $newStatus === 'ditolak_umum' ? ($validated['alasan_tolak'] ?? null) : null,
        ]);

        $aksi = ($oldStatus === 'ditolak_umum' && $newStatus === 'menunggu_verifikasi_ajudan')
            ? 'Diperbaiki & diteruskan ulang ke Ajudan'
            : 'Data surat masuk diperbarui';

        $this->recordLog(
            $suratMasuk,
            $aksi,
            $newStatus === 'ditolak_umum' ? ($validated['alasan_tolak'] ?? null) : null
        );

        if ($oldStatus === 'ditolak_umum' && $newStatus === 'menunggu_verifikasi_ajudan') {
            $this->notifyRole(
                'ajudan',
                $suratMasuk,
                'Surat Masuk Diperbaiki & Menunggu Verifikasi',
                'Administrasi Umum telah memperbaiki surat masuk dan meneruskannya kembali untuk verifikasi Anda.'
            );
        }

        return redirect()->route('surat-masuk.show', $suratMasuk)->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    public function destroy(SuratMasuk $suratMasuk)
    {
        $this->ensureArsiparisUmum();

        if (!$this->canEditOrDelete($suratMasuk)) {
            abort(403, 'Surat yang sudah diverifikasi Ajudan tidak dapat dihapus.');
        }

        $this->recordLog($suratMasuk, 'Surat masuk dihapus (arsip lunak)');
        $suratMasuk->delete();

        return redirect()->route('surat-masuk.index')->with('success', 'Surat masuk berhasil dihapus.');
    }

    public function download(SuratMasuk $suratMasuk)
    {
        $this->authorizeView($suratMasuk);

        if (!$suratMasuk->file_surat || !Storage::disk('public')->exists($suratMasuk->file_surat)) {
            abort(404, 'Berkas surat tidak ditemukan.');
        }

        $filePath = Storage::disk('public')->path($suratMasuk->file_surat);
        $extension = pathinfo($suratMasuk->file_surat, PATHINFO_EXTENSION) ?: 'pdf';
        $slug = Str::slug($suratMasuk->perihal) ?: 'lampiran';
        $fileName = "SuratMasuk_{$suratMasuk->tahun_agenda}_{$suratMasuk->no_urut_format}_{$slug}.{$extension}";

        return response()->download($filePath, $fileName);
    }

    public function verifikasiAjudan(Request $request, SuratMasuk $suratMasuk)
    {
        if (!Auth::user()->isAjudan()) {
            abort(403, 'Hanya Ajudan yang dapat memverifikasi surat masuk.');
        }

        if ($suratMasuk->status !== 'menunggu_verifikasi_ajudan') {
            return redirect()->route('surat-masuk.show', $suratMasuk)
                ->with('error', 'Surat ini tidak dalam status menunggu verifikasi Ajudan.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'tolak'])],
            'alasan_tolak' => 'required_if:keputusan,tolak|nullable|string|max:1000',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $newStatus = $validated['keputusan'] === 'setujui'
            ? 'menunggu_disposisi'
            : 'ditolak_ajudan';

        $suratMasuk->update([
            'status' => $newStatus,
            'alasan_tolak' => $newStatus === 'ditolak_ajudan' ? ($validated['alasan_tolak'] ?? null) : null,
            'ajudan_id' => Auth::id(),
            'ajudan_verified_at' => now(),
        ]);

        $aksi = $newStatus === 'menunggu_disposisi'
            ? 'Diverifikasi Ajudan & diteruskan ke Kepala Dinas'
            : 'Ditolak oleh Ajudan';

        $catatan = $newStatus === 'ditolak_ajudan'
            ? ($validated['alasan_tolak'] ?? null)
            : ($validated['catatan'] ?? null);

        $this->recordLog($suratMasuk, $aksi, $catatan);

        if ($newStatus === 'menunggu_disposisi') {
            $this->notifyRole(
                'pimpinan',
                $suratMasuk,
                'Surat Masuk Siap Didisposisikan',
                'Ajudan telah memeriksa surat masuk dan meneruskannya untuk mendapatkan arahan disposisi Anda.'
            );
        } else {
            $creator = $suratMasuk->creator;
            if ($creator) {
                $this->sendNotification(
                    $creator->email,
                    $suratMasuk,
                    'Surat Masuk Ditolak Ajudan',
                    'Surat masuk ' . $suratMasuk->no_urut_format . ' ditolak oleh Ajudan dengan alasan: ' . ($validated['alasan_tolak'] ?? '-')
                );
            }
        }

        $message = $newStatus === 'menunggu_disposisi'
            ? 'Surat berhasil diverifikasi dan diteruskan ke Kepala Dinas untuk disposisi.'
            : 'Surat telah ditolak oleh Ajudan.';

        return redirect()->route('surat-masuk.show', $suratMasuk)->with('success', $message);
    }

    private function ensureArsiparisUmum(): void
    {
        if (!Auth::user()->isArsiparisUmum()) {
            abort(403, 'Hanya Arsiparis Umum (Administrasi Umum) yang dapat mengelola registrasi surat masuk.');
        }
    }

    private function canEditOrDelete(SuratMasuk $suratMasuk): bool
    {
        return Auth::user()->isArsiparisUmum()
            && in_array($suratMasuk->status, ['menunggu_verifikasi_ajudan', 'ditolak_umum'], true);
    }

    private function authorizeView(SuratMasuk $suratMasuk): void
    {
        $user = Auth::user();

        if (in_array($user->role, self::CENTRAL_ROLES, true)) {
            return;
        }

        $hasAccess = $suratMasuk->diteruskan_unit_at !== null && $suratMasuk->disposisis()
            ->whereHas('penerimas', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->when($user->bidang_id, function ($qb) use ($user) {
                        $qb->orWhere(function ($qbi) use ($user) {
                            $qbi->where('bidang_id', $user->bidang_id)
                                ->whereNull('user_id');
                        });
                    });
            })
            ->exists();

        if (!$hasAccess) {
            abort(403, 'Anda tidak memiliki hak untuk mengakses surat masuk ini.');
        }
    }

    private function recordLog(SuratMasuk $suratMasuk, string $aksi, ?string $catatan = null): void
    {
        SuratLog::create([
            'loggable_type' => SuratMasuk::class,
            'loggable_id' => $suratMasuk->id,
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'catatan' => $catatan,
            'created_at' => now(),
        ]);
    }

    private function notifyRole(string $role, SuratMasuk $suratMasuk, string $judul, string $pesan): void
    {
        $recipients = User::where('role', $role)->pluck('email')->filter();

        foreach ($recipients as $email) {
            $this->sendNotification($email, $suratMasuk, $judul, $pesan);
        }
    }

    private function sendNotification(string $email, SuratMasuk $suratMasuk, string $judul, string $pesan): void
    {
        try {
            Mail::to($email)->send(new SuratMasukWorkflowNotification($suratMasuk, $judul, $pesan));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi surat masuk: ' . $e->getMessage());
        }
    }
}
