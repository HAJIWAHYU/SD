<?php

use App\Models\Bidang;
use App\Models\KodeArsip;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
});

test('legacy surats table has been cleanly dropped', function () {
    expect(Schema::hasTable('surats'))->toBeFalse();
});

test('all role dashboards load cleanly without legacy dependencies', function () {
    foreach (array_keys(User::ROLES) as $role) {
        $user = User::where('role', $role)->firstOrFail();

        $response = $this->actingAs($user)->get(route('dashboard'));
        if (in_array($role, ['kabid', 'kasi'], true)) {
            $response->assertRedirect(route('kabid.dashboard'));
            $this->actingAs($user)->get(route('kabid.dashboard'))->assertOk();
        } else {
            $response->assertOk();
        }
    }
});

test('central roles can access laporan, print views, and csv exports while staff cannot', function () {
    $arsiparisUmum = User::where('role', 'arsiparis_umum')->firstOrFail();
    $arsiparisPrl = User::where('email', 'arsiparis.prl@dkp.test')->firstOrFail();
    $staff = User::where('role', 'staff')->firstOrFail();
    $kode = KodeArsip::where('kode', '800')->firstOrFail();
    $prl = Bidang::where('kode_singkat', 'PRL')->firstOrFail();

    SuratMasuk::create([
        'tahun_agenda' => 2026,
        'no_urut' => 764,
        'kode_arsip_id' => $kode->id,
        'surat_dari' => 'CV Cahaya Muara Sungai',
        'tanggal_diterima' => '2026-12-16',
        'sifat' => 'biasa',
        'perihal' => 'Permohonan Rekomendasi Kelayakan Pengolahan',
        'status' => 'menunggu_verifikasi_ajudan',
        'created_by' => $arsiparisUmum->id,
    ]);

    SuratKeluar::create([
        'tahun_agenda' => 2026,
        'no_urut' => 1071,
        'kode_arsip_id' => $kode->id,
        'nomor_surat' => '800/1071/DKP/2026',
        'tanggal_surat' => '2026-12-17',
        'tanggal_kirim' => '2026-12-17',
        'bidang_id' => $prl->id,
        'tujuan_tipe' => 'eksternal',
        'tujuan_surat' => 'CV Cahaya Muara Sungai',
        'perihal' => 'Rekomendasi Kelayakan Pengolahan',
        'status' => 'terkirim',
        'created_by' => $arsiparisPrl->id,
    ]);

    $this->actingAs($arsiparisUmum)->get(route('laporan.index'))->assertOk();

    $this->actingAs($arsiparisUmum)
        ->get(route('laporan.cetak-masuk', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('764')
        ->assertSee('Permohonan Rekomendasi Kelayakan Pengolahan');

    $this->actingAs($arsiparisUmum)
        ->get(route('laporan.cetak-keluar', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('1071')
        ->assertSee('Rekomendasi Kelayakan Pengolahan');

    $csvMasuk = $this->actingAs($arsiparisUmum)
        ->get(route('laporan.csv-masuk', ['tahun' => 2026]))
        ->assertOk();
    expect($csvMasuk->headers->get('content-type'))->toContain('text/csv');

    $csvKeluar = $this->actingAs($arsiparisUmum)
        ->get(route('laporan.csv-keluar', ['tahun' => 2026]))
        ->assertOk();
    expect($csvKeluar->headers->get('content-type'))->toContain('text/csv');

    $this->actingAs($staff)->get(route('laporan.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('laporan.cetak-masuk'))->assertForbidden();
});
