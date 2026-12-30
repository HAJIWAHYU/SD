<?php

use App\Models\KodeArsip;
use App\Models\Setting;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Setting::setValue('mode_surat_keluar', 'verifikasi_berjenjang');
    Mail::fake();
    Storage::fake('public');
});

test('full outgoing mail flow with ajudan enabled and internal distribution', function () {
    $arsiparisUmum = User::where('role', 'arsiparis_umum')->firstOrFail();
    $arsiparisPrl = User::where('email', 'arsiparis.prl@dkp.test')->firstOrFail();
    $kabidPrl = User::where('email', 'kabid.prl@dkp.test')->firstOrFail();
    $ajudan = User::where('role', 'ajudan')->firstOrFail();
    $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
    $staffPrl = User::where('email', 'staff.prl@dkp.test')->firstOrFail();
    $kode = KodeArsip::where('kode', '500.5')->firstOrFail();

    // Optional reply link to a SuratMasuk
    $this->actingAs($arsiparisUmum)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Dit Polairud',
        'tanggal_diterima' => '2026-12-16',
        'sifat' => 'segera',
        'perihal' => 'Permohonan Pelimpahan',
        'hasil_pemeriksaan' => 'lolos',
    ]);
    $sm = SuratMasuk::firstOrFail();

    // 1. Arsiparis Bidang creates & submits draft
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'tanggal_surat' => '2026-12-21',
        'tujuan_tipe' => 'internal',
        'tujuan_user_id' => $staffPrl->id,
        'perihal' => 'Surat Pelimpahan Penanganan Perkara',
        'isi' => 'Mohon dilaksanakan sesuai ketentuan.',
        'file_draft' => UploadedFile::fake()->create('draft.pdf', 80, 'application/pdf'),
        'surat_masuk_id' => $sm->id,
        'aksi_simpan' => 'ajukan',
    ])->assertRedirect();

    $sk = SuratKeluar::firstOrFail();
    expect($sk->status)->toBe('menunggu_penomoran');
    expect($sk->no_urut)->toBeNull();

    // Staff cannot see before terkirim
    $this->actingAs($staffPrl)->get(route('surat-keluar.show', $sk))->assertForbidden();

    // 2. Arsiparis Umum assigns kode arsip & automatic nomor surat
    $this->actingAs($arsiparisUmum)->post(route('surat-keluar.beri-nomor', $sk), [
        'keputusan' => 'nomor',
        'kode_arsip_id' => $kode->id,
    ])->assertRedirect();

    $sk->refresh();
    expect($sk->no_urut)->toBe(1);
    expect($sk->nomor_surat)->toBe('500.5/1/DKP/2026');
    expect($sk->status)->toBe('menunggu_ttd_kabid');

    // 3. Kabid approves -> goes to ajudan (default setting = true)
    $this->actingAs($kabidPrl)->post(route('surat-keluar.ttd-kabid', $sk), [
        'keputusan' => 'setujui',
    ])->assertRedirect();
    expect($sk->fresh()->status)->toBe('menunggu_verifikasi_ajudan');

    // 4. Ajudan verifies -> goes to pimpinan
    $this->actingAs($ajudan)->post(route('surat-keluar.verifikasi-ajudan', $sk), [
        'keputusan' => 'setujui',
    ])->assertRedirect();
    expect($sk->fresh()->status)->toBe('menunggu_ttd_pimpinan');

    // 5. Pimpinan signs -> returns to bidang
    $this->actingAs($pimpinan)->post(route('surat-keluar.ttd-pimpinan', $sk), [
        'keputusan' => 'setujui',
    ])->assertRedirect();
    expect($sk->fresh()->status)->toBe('ditandatangani');

    // 6. Arsiparis Bidang uploads signed final scan & distributes
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.distribusi', $sk), [
        'tanggal_kirim' => '2026-12-22',
        'file_final' => UploadedFile::fake()->create('final.pdf', 100, 'application/pdf'),
    ])->assertRedirect();

    $sk->refresh();
    expect($sk->status)->toBe('terkirim');
    Storage::disk('public')->assertExists($sk->file_final);

    // Internal recipient can now view it & Surat Masuk shows the reply
    $this->actingAs($staffPrl)->get(route('surat-keluar.show', $sk))->assertOk();
    $this->actingAs($arsiparisUmum)
        ->get(route('surat-masuk.show', $sm))
        ->assertOk()
        ->assertSee('500.5/1/DKP/2026');
});

test('outgoing mail skips ajudan when setting disabled and preserves agenda number on revision', function () {
    Setting::setValue('surat_keluar_lewat_ajudan', '0');

    $arsiparisUmum = User::where('role', 'arsiparis_umum')->firstOrFail();
    $arsiparisPrl = User::where('email', 'arsiparis.prl@dkp.test')->firstOrFail();
    $kabidPrl = User::where('email', 'kabid.prl@dkp.test')->firstOrFail();
    $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
    $kode = KodeArsip::where('kode', '800')->firstOrFail();

    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'tanggal_surat' => '2026-12-21',
        'tujuan_tipe' => 'eksternal',
        'tujuan_surat' => 'BKD Prov. Sumsel',
        'perihal' => 'Surat Pengantar',
        'aksi_simpan' => 'ajukan',
    ]);
    $sk = SuratKeluar::firstOrFail();

    $this->actingAs($arsiparisUmum)->post(route('surat-keluar.beri-nomor', $sk), [
        'keputusan' => 'nomor',
        'kode_arsip_id' => $kode->id,
    ]);
    $nomorAwal = $sk->fresh()->nomor_surat;

    // Kabid requests revision
    $this->actingAs($kabidPrl)->post(route('surat-keluar.ttd-kabid', $sk), [
        'keputusan' => 'revisi',
        'alasan_tolak' => 'Perbaiki ejaan tujuan.',
    ]);
    expect($sk->fresh()->status)->toBe('revisi');

    // Arsiparis Bidang resubmits -> keeps agenda number & goes straight back to Kabid
    $this->actingAs($arsiparisPrl)->put(route('surat-keluar.update', $sk), [
        'tanggal_surat' => '2026-12-21',
        'tujuan_tipe' => 'eksternal',
        'tujuan_surat' => 'BKD Provinsi Sumatera Selatan',
        'perihal' => 'Surat Pengantar',
        'aksi_simpan' => 'ajukan',
    ]);

    $sk->refresh();
    expect($sk->status)->toBe('menunggu_ttd_kabid');
    expect($sk->nomor_surat)->toBe($nomorAwal);

    // Kabid approves -> skips Ajudan straight to Pimpinan
    $this->actingAs($kabidPrl)->post(route('surat-keluar.ttd-kabid', $sk), ['keputusan' => 'setujui']);
    expect($sk->fresh()->status)->toBe('menunggu_ttd_pimpinan');

    // Pimpinan signs
    $this->actingAs($pimpinan)->post(route('surat-keluar.ttd-pimpinan', $sk), ['keputusan' => 'setujui']);
    expect($sk->fresh()->status)->toBe('ditandatangani');
});

test('non authorized roles cannot perform restricted outgoing mail actions', function () {
    $staffPrl = User::where('email', 'staff.prl@dkp.test')->firstOrFail();
    $arsiparisPrl = User::where('email', 'arsiparis.prl@dkp.test')->firstOrFail();

    $this->actingAs($staffPrl)->get(route('surat-keluar.create'))->assertForbidden();

    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'tanggal_surat' => '2026-12-21',
        'tujuan_tipe' => 'eksternal',
        'perihal' => 'Uji Izin',
        'aksi_simpan' => 'ajukan',
    ]);
    $sk = SuratKeluar::firstOrFail();

    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.beri-nomor', $sk), [
        'keputusan' => 'nomor',
        'kode_arsip_id' => KodeArsip::first()->id,
    ])->assertForbidden();
});
