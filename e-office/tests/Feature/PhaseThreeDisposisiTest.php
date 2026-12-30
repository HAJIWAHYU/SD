<?php

use App\Models\Bidang;
use App\Models\Disposisi;
use App\Models\DisposisiPenerima;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    Storage::fake('public');
});

test('full tiered disposition flow works end to end from pimpinan to staff and archive', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $ajudan = User::where('role', 'ajudan')->firstOrFail();
    $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
    $kabidPrl = User::where('email', 'kabid.prl@dkp.test')->firstOrFail();
    $kasiPrl = User::where('email', 'kasi.prl@dkp.test')->firstOrFail();
    $staffPrl = User::where('email', 'staff.prl@dkp.test')->firstOrFail();
    $prl = Bidang::where('kode_singkat', 'PRL')->firstOrFail();

    // 1. Arsiparis Umum catat surat masuk
    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Dit Polairud',
        'nomor_surat' => 'B/427/XII/2026',
        'tanggal_surat' => '2026-12-16',
        'tanggal_diterima' => '2026-12-17',
        'waktu_diterima' => '09:15',
        'sifat' => 'segera',
        'perihal' => 'Pelimpahan Perkara Perikanan',
        'hasil_pemeriksaan' => 'lolos',
    ])->assertRedirect();

    $sm = SuratMasuk::firstOrFail();

    // 2. Ajudan verifikasi & teruskan ke pimpinan
    $this->actingAs($ajudan)->post(route('surat-masuk.verifikasi-ajudan', $sm), [
        'keputusan' => 'setujui',
    ])->assertRedirect();

    // 3. Pimpinan beri disposisi multi-instruksi ke PRL
    $this->actingAs($pimpinan)->post(route('surat-masuk.disposisi.store', $sm), [
        'bidang_ids' => [$prl->id],
        'instruksi' => ['acc_laksanakan', 'koordinasi_konfirmasi'],
        'catatan' => 'Segera tindak lanjuti sesuai ketentuan.',
        'tanggal_disposisi' => '2026-12-17',
    ])->assertRedirect();

    expect($sm->fresh()->status)->toBe('sudah_didisposisi');

    // Kabid belum boleh lihat sebelum dikirim Admin Umum
    $this->actingAs($kabidPrl)->get(route('surat-masuk.show', $sm))->assertForbidden();

    // 4. Ajudan kembalikan ke Administrasi Umum
    $this->actingAs($ajudan)->post(route('surat-masuk.kembalikan-admin', $sm))->assertRedirect();
    expect($sm->disposisis()->first()->dikembalikan_ke_admin_at)->not->toBeNull();

    // 5. Arsiparis Umum kirim ke unit tujuan
    $this->actingAs($arsiparis)->post(route('surat-masuk.kirim-unit', $sm))->assertRedirect();
    expect($sm->fresh()->status)->toBe('diteruskan_unit');

    // Cetak lembar disposisi resmi bisa dibuka
    $this->actingAs($kabidPrl)
        ->get(route('surat-masuk.lembar-disposisi', $sm))
        ->assertOk()
        ->assertSee('Lembar Disposisi')
        ->assertSee('Segera tindak lanjuti sesuai ketentuan.')
        ->assertSee('ACC / Laksanakan');

    // 6. Kabid konfirmasi terima digital
    $penerimaBidang = DisposisiPenerima::where('bidang_id', $prl->id)->whereNull('user_id')->firstOrFail();
    $this->actingAs($kabidPrl)->post(route('disposisi-penerima.terima', $penerimaBidang))->assertRedirect();
    expect($penerimaBidang->fresh()->diterima_at)->not->toBeNull();
    expect($sm->fresh()->status)->toBe('diterima_unit');

    // 7. Kabid teruskan ke Kasi
    $this->actingAs($kabidPrl)->post(route('disposisi-penerima.teruskan', $penerimaBidang), [
        'user_ids' => [$kasiPrl->id],
        'catatan' => 'Mohon koordinasikan dengan staff.',
    ])->assertRedirect();

    expect($penerimaBidang->fresh()->status)->toBe('diteruskan');
    expect($sm->fresh()->status)->toBe('diproses');

    // 8. Kasi konfirmasi terima & teruskan ke Staff
    $penerimaKasi = DisposisiPenerima::where('user_id', $kasiPrl->id)->firstOrFail();
    $this->actingAs($kasiPrl)->post(route('disposisi-penerima.terima', $penerimaKasi))->assertRedirect();
    $this->actingAs($kasiPrl)->post(route('disposisi-penerima.teruskan', $penerimaKasi), [
        'user_ids' => [$staffPrl->id],
        'catatan' => 'Susun berita acara.',
    ])->assertRedirect();

    // 9. Staff terima & selesaikan tindak lanjut dengan bukti file
    $penerimaStaff = DisposisiPenerima::where('user_id', $staffPrl->id)->firstOrFail();
    $this->actingAs($staffPrl)->post(route('disposisi-penerima.terima', $penerimaStaff))->assertRedirect();
    $this->actingAs($staffPrl)->post(route('disposisi-penerima.tindak-lanjut', $penerimaStaff), [
        'status_tindak_lanjut' => 'selesai',
        'catatan_tindak_lanjut' => 'Berita acara pelimpahan sudah dibuat.',
        'file_bukti' => UploadedFile::fake()->create('bukti.pdf', 80, 'application/pdf'),
    ])->assertRedirect();

    $penerimaStaff->refresh();
    expect($penerimaStaff->status)->toBe('selesai');
    expect($penerimaStaff->file_bukti)->not->toBeNull();
    Storage::disk('public')->assertExists($penerimaStaff->file_bukti);
    expect($sm->fresh()->status)->toBe('selesai');

    // 10. Arsiparis arsipkan surat masuk
    $this->actingAs($arsiparis)->post(route('surat-masuk.arsipkan', $sm))->assertRedirect();
    expect($sm->fresh()->status)->toBe('diarsipkan');

    // Disposisi inbox renders cleanly
    $this->actingAs($staffPrl)->get(route('disposisi.index', ['tab' => 'selesai']))
        ->assertOk()
        ->assertSee('Pelimpahan Perkara Perikanan');
});

test('kabid can complete disposition directly without forwarding to staff', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $ajudan = User::where('role', 'ajudan')->firstOrFail();
    $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
    $kabidPrl = User::where('email', 'kabid.prl@dkp.test')->firstOrFail();
    $prl = Bidang::where('kode_singkat', 'PRL')->firstOrFail();

    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Setda SS',
        'tanggal_diterima' => '2026-12-18',
        'sifat' => 'biasa',
        'perihal' => 'Undangan Rapat Koordinasi',
        'hasil_pemeriksaan' => 'lolos',
    ]);
    $sm = SuratMasuk::firstOrFail();

    $this->actingAs($ajudan)->post(route('surat-masuk.verifikasi-ajudan', $sm), ['keputusan' => 'setujui']);
    $this->actingAs($pimpinan)->post(route('surat-masuk.disposisi.store', $sm), [
        'bidang_ids' => [$prl->id],
        'instruksi' => ['hadir_wakili'],
        'tanggal_disposisi' => '2026-12-18',
    ]);
    $this->actingAs($ajudan)->post(route('surat-masuk.kembalikan-admin', $sm));
    $this->actingAs($arsiparis)->post(route('surat-masuk.kirim-unit', $sm));

    $penerima = DisposisiPenerima::where('bidang_id', $prl->id)->firstOrFail();
    $this->actingAs($kabidPrl)->post(route('disposisi-penerima.terima', $penerima));
    $this->actingAs($kabidPrl)->post(route('disposisi-penerima.tindak-lanjut', $penerima), [
        'status_tindak_lanjut' => 'selesai',
        'catatan_tindak_lanjut' => 'Dihadiri langsung oleh Kabid.',
    ])->assertRedirect();

    expect($sm->fresh()->status)->toBe('selesai');
});

test('non pimpinan cannot create root disposition and multi target waits for all units', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $ajudan = User::where('role', 'ajudan')->firstOrFail();
    $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
    $kabidPrl = User::where('email', 'kabid.prl@dkp.test')->firstOrFail();
    $prl = Bidang::where('kode_singkat', 'PRL')->firstOrFail();
    $sek = Bidang::where('kode_singkat', 'SEK')->firstOrFail();

    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'BPK RI',
        'tanggal_diterima' => '2026-12-19',
        'sifat' => 'sangat_segera',
        'perihal' => 'Permintaan Data',
        'hasil_pemeriksaan' => 'lolos',
    ]);
    $sm = SuratMasuk::firstOrFail();

    $this->actingAs($ajudan)->post(route('surat-masuk.verifikasi-ajudan', $sm), ['keputusan' => 'setujui']);

    // Kabid cannot create pimpinan disposition
    $this->actingAs($kabidPrl)->post(route('surat-masuk.disposisi.store', $sm), [
        'bidang_ids' => [$prl->id],
        'instruksi' => ['file_simpan'],
        'tanggal_disposisi' => '2026-12-19',
    ])->assertForbidden();

    // Multi-bidang disposition
    $this->actingAs($pimpinan)->post(route('surat-masuk.disposisi.store', $sm), [
        'bidang_ids' => [$prl->id, $sek->id],
        'instruksi' => ['tanggapan_saran'],
        'tanggal_disposisi' => '2026-12-19',
    ]);
    $this->actingAs($ajudan)->post(route('surat-masuk.kembalikan-admin', $sm));
    $this->actingAs($arsiparis)->post(route('surat-masuk.kirim-unit', $sm));

    // Only PRL completes -> letter stays diproses because SEK hasn't finished
    $pPrl = DisposisiPenerima::where('bidang_id', $prl->id)->firstOrFail();
    $this->actingAs($kabidPrl)->post(route('disposisi-penerima.terima', $pPrl));
    $this->actingAs($kabidPrl)->post(route('disposisi-penerima.tindak-lanjut', $pPrl), [
        'status_tindak_lanjut' => 'selesai',
        'catatan_tindak_lanjut' => 'Data PRL sudah disiapkan.',
    ]);

    expect($sm->fresh()->status)->toBe('diproses');
});
