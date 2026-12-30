<?php

namespace App\Http\Controllers;

use App\Mail\SuratMasukWorkflowNotification;
use App\Models\Bidang;
use App\Models\Disposisi;
use App\Models\DisposisiPenerima;
use App\Models\SuratLog;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DisposisiController extends Controller
{
    private const CENTRAL_ROLES = ['admin', 'arsiparis_umum', 'ajudan', 'pimpinan'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = $request->input('tab', 'menunggu');

        $query = DisposisiPenerima::query()
            ->with([
                'disposisi.suratMasuk.kodeArsip',
                'disposisi.pengirim',
                'bidang',
                'user',
                'diterimaOleh',
            ]);

        if (in_array($user->role, self::CENTRAL_ROLES, true)) {
            if ($user->role === 'pimpinan') {
                $query->whereHas('disposisi', fn ($q) => $q->where('pengirim_id', $user->id));
            }
        } elseif ($user->isKabid()) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere(function ($qb) use ($user) {
                        $qb->where('bidang_id', $user->bidang_id)
                            ->whereNull('user_id')
                            ->whereHas('disposisi.suratMasuk', fn ($qs) => $qs->whereNotNull('diteruskan_unit_at'));
                    });
            });
        } else {
            $query->where('user_id', $user->id);
        }

        $counts = [
            'menunggu' => (clone $query)->where('status', 'menunggu_terima')->count(),
            'aktif' => (clone $query)->whereIn('status', ['diterima', 'diproses'])->count(),
            'diteruskan' => (clone $query)->where('status', 'diteruskan')->count(),
            'selesai' => (clone $query)->where('status', 'selesai')->count(),
            'semua' => (clone $query)->count(),
        ];

        $penerimas = (clone $query)
            ->when($tab === 'menunggu', fn ($q) => $q->where('status', 'menunggu_terima'))
            ->when($tab === 'aktif', fn ($q) => $q->whereIn('status', ['diterima', 'diproses']))
            ->when($tab === 'diteruskan', fn ($q) => $q->where('status', 'diteruskan'))
            ->when($tab === 'selesai', fn ($q) => $q->where('status', 'selesai'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('disposisi.index', compact('penerimas', 'counts', 'tab'));
    }

    public function storePimpinan(Request $request, SuratMasuk $suratMasuk)
    {
        if (!Auth::user()->isPimpinan()) {
            abort(403, 'Hanya Kepala Dinas (Pimpinan) yang dapat memberikan disposisi awal.');
        }

        if ($suratMasuk->status !== 'menunggu_disposisi') {
            return redirect()->route('surat-masuk.show', $suratMasuk)
                ->with('error', 'Surat ini tidak dalam status menunggu disposisi pimpinan.');
        }

        $validated = $request->validate([
            'bidang_ids' => 'required|array|min:1',
            'bidang_ids.*' => 'exists:bidangs,id',
            'instruksi' => 'required|array|min:1',
            'instruksi.*' => Rule::in(array_keys(Disposisi::INSTRUKSI_OPTIONS)),
            'catatan' => 'nullable|string|max:2000',
            'tanggal_disposisi' => 'required|date',
        ]);

        DB::transaction(function () use ($validated, $suratMasuk) {
            $disposisi = Disposisi::create([
                'surat_masuk_id' => $suratMasuk->id,
                'parent_id' => null,
                'pengirim_id' => Auth::id(),
                'level' => 'pimpinan',
                'instruksi' => array_values($validated['instruksi']),
                'catatan' => $validated['catatan'] ?? null,
                'tanggal_disposisi' => $validated['tanggal_disposisi'],
            ]);

            foreach (array_unique($validated['bidang_ids']) as $bidangId) {
                DisposisiPenerima::create([
                    'disposisi_id' => $disposisi->id,
                    'bidang_id' => $bidangId,
                    'user_id' => null,
                    'status' => 'menunggu_terima',
                ]);
            }

            $suratMasuk->update(['status' => 'sudah_didisposisi']);

            $namaBidangs = Bidang::whereIn('id', $validated['bidang_ids'])->pluck('nama_bidang')->implode(', ');
            $this->recordLog(
                $suratMasuk,
                'Disposisi diberikan oleh Kepala Dinas',
                'Tujuan: ' . $namaBidangs . (!empty($validated['catatan']) ? ' | Catatan: ' . $validated['catatan'] : '')
            );
        });

        $this->notifyRole(
            'ajudan',
            $suratMasuk,
            'Disposisi Pimpinan Selesai',
            'Kepala Dinas telah memberikan disposisi. Silakan kembalikan surat dan lembar disposisi ke Administrasi Umum.'
        );

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', 'Disposisi berhasil disimpan dan diteruskan kembali ke Ajudan.');
    }

    public function kembalikanKeAdmin(SuratMasuk $suratMasuk)
    {
        if (!Auth::user()->isAjudan()) {
            abort(403, 'Hanya Ajudan yang dapat mengembalikan hasil disposisi ke Administrasi Umum.');
        }

        $rootDisposisi = $suratMasuk->disposisis()->whereNull('parent_id')->latest()->first();

        if ($suratMasuk->status !== 'sudah_didisposisi' || !$rootDisposisi) {
            return redirect()->route('surat-masuk.show', $suratMasuk)
                ->with('error', 'Surat belum didisposisi oleh pimpinan.');
        }

        if ($rootDisposisi->dikembalikan_ke_admin_at) {
            return redirect()->route('surat-masuk.show', $suratMasuk)
                ->with('error', 'Disposisi sudah dikembalikan ke Administrasi Umum sebelumnya.');
        }

        $rootDisposisi->update(['dikembalikan_ke_admin_at' => now()]);
        $this->recordLog($suratMasuk, 'Ajudan mengembalikan surat & disposisi ke Administrasi Umum');

        $this->notifyRole(
            'arsiparis_umum',
            $suratMasuk,
            'Disposisi Kembali ke Administrasi Umum',
            'Ajudan telah menyerahkan kembali hasil disposisi pimpinan. Silakan kirimkan ke bidang/unit tujuan.'
        );

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', 'Surat & lembar disposisi berhasil dikembalikan ke Administrasi Umum.');
    }

    public function kirimKeUnit(SuratMasuk $suratMasuk)
    {
        if (!Auth::user()->isArsiparisUmum()) {
            abort(403, 'Hanya Arsiparis Umum yang dapat mendistribusikan disposisi ke unit tujuan.');
        }

        $rootDisposisi = $suratMasuk->disposisis()->whereNull('parent_id')->latest()->first();

        if (!$rootDisposisi || !$rootDisposisi->dikembalikan_ke_admin_at) {
            return redirect()->route('surat-masuk.show', $suratMasuk)
                ->with('error', 'Surat belum dikembalikan oleh Ajudan ke Administrasi Umum.');
        }

        if ($suratMasuk->diteruskan_unit_at) {
            return redirect()->route('surat-masuk.show', $suratMasuk)
                ->with('error', 'Surat sudah dikirim ke unit tujuan.');
        }

        $suratMasuk->update([
            'status' => 'diteruskan_unit',
            'diteruskan_unit_at' => now(),
        ]);

        $bidangIds = $rootDisposisi->penerimas()->pluck('bidang_id')->filter()->unique();
        $namaBidangs = Bidang::whereIn('id', $bidangIds)->pluck('nama_bidang')->implode(', ');

        $this->recordLog(
            $suratMasuk,
            'Diteruskan ke unit tujuan oleh Administrasi Umum',
            'Menunggu konfirmasi terima digital dari: ' . $namaBidangs
        );

        $kabidEmails = User::where('role', 'kabid')
            ->whereIn('bidang_id', $bidangIds)
            ->pluck('email')
            ->filter();

        foreach ($kabidEmails as $email) {
            $this->sendNotification(
                $email,
                $suratMasuk,
                'Disposisi Baru untuk Bidang Anda',
                'Administrasi Umum telah meneruskan surat masuk beserta lembar disposisi pimpinan kepada bidang Anda. Silakan konfirmasi terima digital.'
            );
        }

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', 'Surat & disposisi berhasil dikirim ke unit tujuan.');
    }

    public function terima(DisposisiPenerima $penerima)
    {
        $user = Auth::user();
        $penerima->load('disposisi.suratMasuk');

        if (!$this->canActAsRecipient($user, $penerima)) {
            abort(403, 'Anda tidak berhak mengonfirmasi terima disposisi ini.');
        }

        if (!$penerima->disposisi->suratMasuk->diteruskan_unit_at) {
            return back()->with('error', 'Surat belum diteruskan oleh Administrasi Umum.');
        }

        if ($penerima->status !== 'menunggu_terima') {
            return back()->with('error', 'Disposisi ini sudah dikonfirmasi sebelumnya.');
        }

        $penerima->update([
            'status' => 'diterima',
            'is_read' => true,
            'read_at' => now(),
            'diterima_oleh' => $user->id,
            'diterima_at' => now(),
        ]);

        $suratMasuk = $penerima->disposisi->suratMasuk;
        if ($suratMasuk->status === 'diteruskan_unit') {
            $suratMasuk->update(['status' => 'diterima_unit']);
        }

        $label = $penerima->bidang?->nama_bidang ?? $user->name;
        $this->recordLog($suratMasuk, "Konfirmasi terima digital oleh {$label}");

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', 'Tanda terima digital berhasil dicatat.');
    }

    public function teruskan(Request $request, DisposisiPenerima $penerima)
    {
        $user = Auth::user();
        $penerima->load('disposisi.suratMasuk');

        if (!$this->canActAsRecipient($user, $penerima)) {
            abort(403, 'Anda tidak berhak meneruskan disposisi ini.');
        }

        if (!$user->isKabid() && !$user->isKasi()) {
            abort(403, 'Hanya Kabid atau Kasi yang dapat meneruskan disposisi.');
        }

        if (!in_array($penerima->status, ['diterima', 'diproses'], true)) {
            return back()->with('error', 'Konfirmasi terima terlebih dahulu sebelum meneruskan disposisi.');
        }

        $validated = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'instruksi' => 'nullable|array',
            'instruksi.*' => Rule::in(array_keys(Disposisi::INSTRUKSI_OPTIONS)),
            'catatan' => 'nullable|string|max:2000',
        ]);

        $allowedRoles = $user->isKabid() ? ['kasi', 'staff'] : ['staff'];
        $targets = User::whereIn('id', $validated['user_ids'])
            ->whereIn('role', $allowedRoles)
            ->when($user->bidang_id, fn ($q) => $q->where('bidang_id', $user->bidang_id))
            ->get();

        if ($targets->isEmpty()) {
            return back()->withErrors(['user_ids' => 'Pilih penerima yang valid dalam bidang Anda.'])->withInput();
        }

        $suratMasuk = $penerima->disposisi->suratMasuk;

        DB::transaction(function () use ($validated, $user, $penerima, $targets, $suratMasuk) {
            $childDisposisi = Disposisi::create([
                'surat_masuk_id' => $suratMasuk->id,
                'parent_id' => $penerima->disposisi_id,
                'pengirim_id' => $user->id,
                'level' => $user->role,
                'instruksi' => array_values($validated['instruksi'] ?? []),
                'catatan' => $validated['catatan'] ?? null,
                'tanggal_disposisi' => now()->toDateString(),
            ]);

            foreach ($targets as $target) {
                DisposisiPenerima::create([
                    'disposisi_id' => $childDisposisi->id,
                    'bidang_id' => $target->bidang_id,
                    'user_id' => $target->id,
                    'status' => 'menunggu_terima',
                ]);
            }

            $penerima->update(['status' => 'diteruskan']);
            $suratMasuk->update(['status' => 'diproses']);

            $names = $targets->pluck('name')->implode(', ');
            $this->recordLog(
                $suratMasuk,
                "Disposisi lanjutan dari {$user->role_label} kepada {$names}",
                $validated['catatan'] ?? null
            );
        });

        foreach ($targets as $target) {
            $this->sendNotification(
                $target->email,
                $suratMasuk,
                'Disposisi Lanjutan untuk Anda',
                "{$user->name} ({$user->role_label}) meneruskan arahan disposisi kepada Anda."
            );
        }

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', 'Disposisi lanjutan berhasil dikirim.');
    }

    public function tindakLanjut(Request $request, DisposisiPenerima $penerima)
    {
        $user = Auth::user();
        $penerima->load('disposisi.suratMasuk');

        if (!$this->canActAsRecipient($user, $penerima)) {
            abort(403, 'Anda tidak berhak mengisi tindak lanjut untuk disposisi ini.');
        }

        if (!in_array($penerima->status, ['diterima', 'diproses'], true)) {
            return back()->with('error', 'Konfirmasi terima terlebih dahulu sebelum mengisi tindak lanjut.');
        }

        $validated = $request->validate([
            'status_tindak_lanjut' => ['required', Rule::in(['diproses', 'selesai'])],
            'catatan_tindak_lanjut' => 'required|string|max:2000',
            'file_bukti' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
        ]);

        $filePath = $penerima->file_bukti;
        if ($request->hasFile('file_bukti')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file_bukti')->store('disposisi_bukti', 'public');
        }

        $isDone = $validated['status_tindak_lanjut'] === 'selesai';

        $penerima->update([
            'status' => $validated['status_tindak_lanjut'],
            'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'],
            'file_bukti' => $filePath,
            'selesai_at' => $isDone ? now() : null,
        ]);

        $suratMasuk = $penerima->disposisi->suratMasuk;
        $this->recalculateSuratStatus($suratMasuk);

        $aksi = $isDone
            ? "Tindak lanjut selesai oleh {$user->name}"
            : "Pembaruan progres tindak lanjut oleh {$user->name}";

        $this->recordLog($suratMasuk, $aksi, $validated['catatan_tindak_lanjut']);

        if ($suratMasuk->fresh()->status === 'selesai') {
            $this->notifyRole(
                'arsiparis_umum',
                $suratMasuk,
                'Tindak Lanjut Surat Masuk Selesai',
                'Seluruh unit tujuan telah menyelesaikan tindak lanjut surat ini. Surat siap diarsipkan.'
            );
        }

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', $isDone ? 'Tindak lanjut berhasil diselesaikan.' : 'Progres tindak lanjut berhasil disimpan.');
    }

    public function downloadBukti(DisposisiPenerima $penerima)
    {
        $user = Auth::user();
        $penerima->load('disposisi.suratMasuk');
        $suratMasuk = $penerima->disposisi->suratMasuk;

        $allowed = in_array($user->role, self::CENTRAL_ROLES, true)
            || $this->canActAsRecipient($user, $penerima)
            || ($user->isKabid() && $penerima->bidang_id === $user->bidang_id);

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki hak mengunduh bukti tindak lanjut ini.');
        }

        if (!$penerima->file_bukti || !Storage::disk('public')->exists($penerima->file_bukti)) {
            abort(404, 'Berkas bukti tindak lanjut tidak ditemukan.');
        }

        $extension = pathinfo($penerima->file_bukti, PATHINFO_EXTENSION) ?: 'pdf';
        $fileName = 'Bukti_' . $suratMasuk->no_urut_format . '_' . Str::slug($penerima->diterimaOleh?->name ?? 'staff') . '.' . $extension;

        return response()->download(Storage::disk('public')->path($penerima->file_bukti), $fileName);
    }

    public function arsipkan(SuratMasuk $suratMasuk)
    {
        if (!Auth::user()->isArsiparisUmum()) {
            abort(403, 'Hanya Arsiparis Umum yang dapat mengarsipkan surat masuk.');
        }

        if ($suratMasuk->status !== 'selesai') {
            return back()->with('error', 'Hanya surat berstatus Selesai yang dapat diarsipkan.');
        }

        $suratMasuk->update(['status' => 'diarsipkan']);
        $this->recordLog($suratMasuk, 'Surat masuk diarsipkan oleh Administrasi Umum');

        return redirect()->route('surat-masuk.show', $suratMasuk)
            ->with('success', 'Surat masuk berhasil diarsipkan.');
    }

    public function lembarDisposisi(SuratMasuk $suratMasuk)
    {
        $user = Auth::user();

        if (!in_array($user->role, self::CENTRAL_ROLES, true)) {
            $hasAccess = $suratMasuk->diteruskan_unit_at !== null && $suratMasuk->disposisis()
                ->whereHas('penerimas', function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->when($user->bidang_id, fn ($qb) => $qb->orWhere('bidang_id', $user->bidang_id));
                })
                ->exists();

            if (!$hasAccess) {
                abort(403, 'Anda tidak memiliki hak mencetak lembar disposisi ini.');
            }
        }

        $suratMasuk->load([
            'kodeArsip',
            'disposisis.pengirim',
            'disposisis.penerimas.bidang',
            'disposisis.penerimas.user',
            'disposisis.penerimas.diterimaOleh',
        ]);

        $rootDisposisi = $suratMasuk->disposisis->firstWhere('parent_id', null);
        $tujuanBidangs = Bidang::tujuanDisposisi()->orderBy('id')->get();
        $selectedBidangIds = $rootDisposisi
            ? $rootDisposisi->penerimas->pluck('bidang_id')->filter()->all()
            : [];
        $selectedInstruksi = $rootDisposisi ? ($rootDisposisi->instruksi ?? []) : [];

        return view('surat_masuk.lembar_disposisi', compact(
            'suratMasuk',
            'rootDisposisi',
            'tujuanBidangs',
            'selectedBidangIds',
            'selectedInstruksi'
        ));
    }

    private function canActAsRecipient(User $user, DisposisiPenerima $penerima): bool
    {
        if ($penerima->user_id !== null) {
            return (int) $penerima->user_id === (int) $user->id;
        }

        return $user->isKabid()
            && $user->bidang_id !== null
            && (int) $penerima->bidang_id === (int) $user->bidang_id;
    }

    private function recalculateSuratStatus(SuratMasuk $suratMasuk): void
    {
        $allPenerimas = DisposisiPenerima::whereHas('disposisi', fn ($q) => $q->where('surat_masuk_id', $suratMasuk->id))->get();
        $leafPenerimas = $allPenerimas->where('status', '!=', 'diteruskan');

        if ($leafPenerimas->isNotEmpty() && $leafPenerimas->every(fn ($p) => $p->status === 'selesai')) {
            $suratMasuk->update(['status' => 'selesai']);
        } else {
            $suratMasuk->update(['status' => 'diproses']);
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
            Log::warning('Gagal mengirim email notifikasi disposisi: ' . $e->getMessage());
        }
    }
}
