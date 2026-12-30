<?php

use App\Models\Bidang;
use App\Models\KodeArsip;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

test('seeders populate bidangs, kode arsip, settings, and all 8 roles idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Bidang::tujuanDisposisi()->count())->toBe(9);
    expect(KodeArsip::where('kode', '800.11.4')->exists())->toBeTrue();
    expect(Setting::getBool('surat_keluar_lewat_ajudan'))->toBeTrue();

    foreach (array_keys(User::ROLES) as $role) {
        expect(User::where('role', $role)->exists())->toBeTrue();
    }
});

test('setting formats nomor surat keluar with tokens', function () {
    $formatted = Setting::formatNomorSuratKeluar(
        '800.11.4',
        1072,
        Carbon::create(2026, 12, 21),
        '{kode_arsip}/{no_urut}/DKP/{bulan_romawi}/{tahun}'
    );

    expect($formatted)->toBe('800.11.4/1072/DKP/XII/2026');

    $formatted3 = Setting::formatNomorSuratKeluar(
        '800',
        1,
        Carbon::create(2026, 12, 21),
        '{kode_arsip}/{no_urut_3}/DKP/{tahun}'
    );

    expect($formatted3)->toBe('800/001/DKP/2026');
});

test('admin can access dashboard, kode arsip crud, and settings update', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('role', 'admin')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk();

    $this->actingAs($admin)
        ->post(route('kode-arsip.store'), [
            'kode' => '700.1',
            'nama_klasifikasi' => 'Pengawasan',
            'deskripsi' => 'Uji coba',
            'is_active' => 1,
        ])
        ->assertRedirect(route('kode-arsip.index'));

    expect(KodeArsip::where('kode', '700.1')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'nama_instansi' => 'DKP Provinsi Sumatera Selatan',
            'format_nomor_surat_keluar' => '{kode_arsip}/{no_urut_4}/DKP/{tahun}',
            'mode_surat_keluar' => 'verifikasi_berjenjang',
        ])
        ->assertRedirect(route('settings.index'));

    expect(Setting::getValue('format_nomor_surat_keluar'))->toBe('{kode_arsip}/{no_urut_4}/DKP/{tahun}');
    expect(Setting::getValue('mode_surat_keluar'))->toBe('verifikasi_berjenjang');
    expect(Setting::getBool('surat_keluar_lewat_ajudan'))->toBeFalse();
});

test('non admin cannot access kode arsip or settings routes', function () {
    $this->seed(DatabaseSeeder::class);
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();

    $this->actingAs($arsiparis)
        ->get(route('kode-arsip.index'))
        ->assertForbidden();

    $this->actingAs($arsiparis)
        ->get(route('settings.index'))
        ->assertForbidden();

    $this->actingAs($arsiparis)
        ->get(route('dashboard'))
        ->assertOk();
});
