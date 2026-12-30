<?php

use App\Models\KodeArsip;
use App\Models\Setting;
use App\Models\SuratKeluar;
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

test('default mode is mandiri_ttd_manual and bidang gets number immediately without admin umum', function () {
    expect(Setting::getValue('mode_surat_keluar'))->toBe('mandiri_ttd_manual');

    $arsiparisPrl = User::where('email', 'arsiparis.prl@dkp.test')->firstOrFail();
    $kode = KodeArsip::where('kode', '800')->firstOrFail();

    // Missing kode arsip should fail validation when taking a number directly
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'tanggal_surat' => '2026-12-25',
        'tujuan_tipe' => 'eksternal',
        'tujuan_surat' => 'BKD Sumsel',
        'perihal' => 'Surat WFH Jumat',
        'aksi_simpan' => 'ajukan',
    ])->assertSessionHasErrors('kode_arsip_id');

    // With kode arsip -> number is issued immediately!
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'kode_arsip_id' => $kode->id,
        'tanggal_surat' => '2026-12-25',
        'tujuan_tipe' => 'eksternal',
        'tujuan_surat' => 'BKD Sumsel',
        'perihal' => 'Surat WFH Jumat',
        'aksi_simpan' => 'ajukan',
    ])->assertRedirect();

    $sk = SuratKeluar::firstOrFail();
    expect($sk->no_urut)->toBe(1);
    expect($sk->no_urut_format)->toBe('001');
    expect($sk->nomor_surat)->toBe('800/1/DKP/2026');
    expect($sk->status)->toBe('menunggu_upload_final');
    expect($sk->dinomori_by)->toBe($arsiparisPrl->id);

    // Requires final signed scan upload in manual TTD mode
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.distribusi', $sk), [
        'tanggal_kirim' => '2026-12-25',
    ])->assertSessionHasErrors('file_final');

    // Uploading final signed scan completes and archives the letter
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.distribusi', $sk), [
        'tanggal_kirim' => '2026-12-25',
        'file_final' => UploadedFile::fake()->create('signed.pdf', 100, 'application/pdf'),
    ])->assertRedirect();

    expect($sk->fresh()->status)->toBe('terkirim');
    Storage::disk('public')->assertExists($sk->fresh()->file_final);
});

test('cancelling a self-numbered outgoing letter keeps sequence number intact and never reuses it', function () {
    $arsiparisPrl = User::where('email', 'arsiparis.prl@dkp.test')->firstOrFail();
    $arsiparisUmum = User::where('role', 'arsiparis_umum')->firstOrFail();
    $kode = KodeArsip::where('kode', '500.5')->firstOrFail();

    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'kode_arsip_id' => $kode->id,
        'tanggal_surat' => '2026-12-25',
        'tujuan_tipe' => 'eksternal',
        'perihal' => 'Nomor Salah Ambil',
        'aksi_simpan' => 'ajukan',
    ]);
    $sk1 = SuratKeluar::firstOrFail();
    expect($sk1->no_urut)->toBe(1);

    // Cancel requires reason
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.batalkan', $sk1), [])
        ->assertSessionHasErrors('alasan_tolak');

    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.batalkan', $sk1), [
        'alasan_tolak' => 'Salah kode klasifikasi.',
    ])->assertRedirect();

    $sk1->refresh();
    expect($sk1->status)->toBe('dibatalkan');
    expect($sk1->no_urut)->toBe(1);

    // Next letter gets 002 (never reuses cancelled 001!)
    $this->actingAs($arsiparisPrl)->post(route('surat-keluar.store'), [
        'kode_arsip_id' => $kode->id,
        'tanggal_surat' => '2026-12-25',
        'tujuan_tipe' => 'eksternal',
        'perihal' => 'Surat Pengganti',
        'aksi_simpan' => 'ajukan',
    ]);
    $sk2 = SuratKeluar::where('id', '!=', $sk1->id)->firstOrFail();
    expect($sk2->no_urut)->toBe(2);
    expect($sk2->no_urut_format)->toBe('002');

    // Printed Buku Agenda shows DIBATALKAN clearly
    $this->actingAs($arsiparisUmum)
        ->get(route('laporan.cetak-keluar', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('001')
        ->assertSee('DIBATALKAN')
        ->assertSee('002');
});
