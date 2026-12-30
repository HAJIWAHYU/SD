<?php

use App\Mail\SuratMasukWorkflowNotification;
use App\Models\KodeArsip;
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

test('arsiparis umum can record incoming mail, auto number per year, attach file, and notify ajudan', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $kode = KodeArsip::where('kode', '500.5')->firstOrFail();

    $response = $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'kode_arsip_id' => $kode->id,
        'surat_dari' => 'Dit Polairud Polda Sumsel',
        'nomor_surat' => 'B/427/XII/2026/Dit Polairud',
        'tanggal_surat' => '2026-12-16',
        'tanggal_diterima' => '2026-12-17',
        'waktu_diterima' => '09:30',
        'sifat' => 'segera',
        'perihal' => 'Permohonan Pelimpahan Perkara',
        'ringkasan' => 'Pelimpahan perkara tindak pidana perikanan.',
        'file_surat' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        'hasil_pemeriksaan' => 'lolos',
    ]);

    $sm = SuratMasuk::firstOrFail();
    $response->assertRedirect(route('surat-masuk.show', $sm));

    expect($sm->tahun_agenda)->toBe(2026);
    expect($sm->no_urut)->toBe(1);
    expect($sm->no_urut_format)->toBe('001');
    expect($sm->status)->toBe('menunggu_verifikasi_ajudan');
    $this->actingAs($arsiparis)
        ->get(route('surat-masuk.show', $sm))
        ->assertOk()
        ->assertSee('No. Agenda 001 / 2026');
    expect($sm->file_surat)->not->toBeNull();
    expect($sm->logs()->count())->toBe(1);

    Storage::disk('public')->assertExists($sm->file_surat);
    Mail::assertSent(SuratMasukWorkflowNotification::class);

    // Year reset: incoming letter in 2027 restarts at no_urut 1
    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Setda SS',
        'tanggal_diterima' => '2027-01-05',
        'sifat' => 'biasa',
        'perihal' => 'Surat Awal Tahun',
        'hasil_pemeriksaan' => 'lolos',
    ])->assertRedirect();

    $sm2027 = SuratMasuk::where('tahun_agenda', 2027)->firstOrFail();
    expect($sm2027->no_urut)->toBe(1);
});

test('arsiparis umum can reject incoming mail on initial inspection', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();

    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Pengirim Tidak Lengkap',
        'tanggal_diterima' => '2026-12-20',
        'sifat' => 'biasa',
        'perihal' => 'Dokumen Salah Alamat',
        'hasil_pemeriksaan' => 'tolak',
        'alasan_tolak' => 'Surat ditujukan ke instansi lain.',
    ])->assertRedirect();

    $sm = SuratMasuk::firstOrFail();
    expect($sm->status)->toBe('ditolak_umum');
    expect($sm->alasan_tolak)->toBe('Surat ditujukan ke instansi lain.');
    Mail::assertNothingSent();
});

test('ajudan can verify and forward to pimpinan, locking metadata from arsiparis edits', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $ajudan = User::where('role', 'ajudan')->firstOrFail();

    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Setda SS',
        'tanggal_diterima' => '2026-12-16',
        'sifat' => 'sangat_segera',
        'perihal' => 'Undangan Upacara',
        'hasil_pemeriksaan' => 'lolos',
    ]);

    $sm = SuratMasuk::firstOrFail();
    Mail::fake();

    $this->actingAs($ajudan)->post(route('surat-masuk.verifikasi-ajudan', $sm), [
        'keputusan' => 'setujui',
        'catatan' => 'Sesuai dengan agenda pimpinan.',
    ])->assertRedirect(route('surat-masuk.show', $sm));

    $sm->refresh();
    expect($sm->status)->toBe('menunggu_disposisi');
    expect($sm->ajudan_id)->toBe($ajudan->id);
    expect($sm->ajudan_verified_at)->not->toBeNull();
    expect($sm->logs()->count())->toBe(2);
    Mail::assertSent(SuratMasukWorkflowNotification::class);

    // Locked after Ajudan verification
    $this->actingAs($arsiparis)
        ->get(route('surat-masuk.edit', $sm))
        ->assertForbidden();

    $this->actingAs($arsiparis)
        ->delete(route('surat-masuk.destroy', $sm))
        ->assertForbidden();
});

test('ajudan rejection requires reason and notifies creator', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $ajudan = User::where('role', 'ajudan')->firstOrFail();

    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Instansi X',
        'tanggal_diterima' => '2026-12-16',
        'sifat' => 'biasa',
        'perihal' => 'Lampiran Kurang',
        'hasil_pemeriksaan' => 'lolos',
    ]);

    $sm = SuratMasuk::firstOrFail();
    Mail::fake();

    $this->actingAs($ajudan)->post(route('surat-masuk.verifikasi-ajudan', $sm), [
        'keputusan' => 'tolak',
    ])->assertSessionHasErrors('alasan_tolak');

    $this->actingAs($ajudan)->post(route('surat-masuk.verifikasi-ajudan', $sm), [
        'keputusan' => 'tolak',
        'alasan_tolak' => 'Lampiran tidak terbaca.',
    ])->assertRedirect(route('surat-masuk.show', $sm));

    $sm->refresh();
    expect($sm->status)->toBe('ditolak_ajudan');
    Mail::assertSent(SuratMasukWorkflowNotification::class);
});

test('role permissions isolate undispatched incoming letters', function () {
    $arsiparis = User::where('role', 'arsiparis_umum')->firstOrFail();
    $kabid = User::where('role', 'kabid')->firstOrFail();
    $staff = User::where('role', 'staff')->firstOrFail();

    $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
        'surat_dari' => 'Rahasia Internal',
        'tanggal_diterima' => '2026-12-16',
        'sifat' => 'rahasia',
        'perihal' => 'Surat Khusus Pimpinan',
        'file_surat' => UploadedFile::fake()->create('rahasia.pdf', 50, 'application/pdf'),
        'hasil_pemeriksaan' => 'lolos',
    ]);

    $sm = SuratMasuk::firstOrFail();

    // Non-arsiparis cannot create
    $this->actingAs($kabid)->get(route('surat-masuk.create'))->assertForbidden();
    $this->actingAs($staff)->get(route('surat-masuk.create'))->assertForbidden();

    // Non-ajudan cannot verify
    $this->actingAs($arsiparis)->post(route('surat-masuk.verifikasi-ajudan', $sm), [
        'keputusan' => 'setujui',
    ])->assertForbidden();

    // Unit roles cannot view or download undispatched letter
    $this->actingAs($kabid)->get(route('surat-masuk.show', $sm))->assertForbidden();
    $this->actingAs($staff)->get(route('surat-masuk.show', $sm))->assertForbidden();
    $this->actingAs($staff)->get(route('surat-masuk.download', $sm))->assertForbidden();

    // List page works and hides undispatched letters from staff
    $this->actingAs($staff)
        ->get(route('surat-masuk.index'))
        ->assertOk()
        ->assertDontSee('Surat Khusus Pimpinan');
});
