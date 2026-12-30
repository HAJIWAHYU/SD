<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_keluars', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun_agenda')->nullable();
            $table->unsignedInteger('no_urut')->nullable();
            $table->foreignId('kode_arsip_id')->nullable()->constrained('kode_arsips')->nullOnDelete();
            $table->string('nomor_surat')->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->date('tanggal_kirim')->nullable();
            $table->foreignId('bidang_id')->constrained('bidangs')->restrictOnDelete();
            $table->foreignId('pemohon_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tujuan_tipe', 20)->default('eksternal'); // eksternal, internal
            $table->string('tujuan_surat')->nullable();
            $table->foreignId('tujuan_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('perihal');
            $table->text('isi')->nullable();
            $table->string('file_draft')->nullable();
            $table->string('file_final')->nullable();
            $table->foreignId('surat_masuk_id')->nullable()->constrained('surat_masuks')->nullOnDelete();
            $table->string('status', 40)->default('draft');
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('dinomori_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dinomori_at')->nullable();
            $table->foreignId('ttd_kabid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ttd_kabid_at')->nullable();
            $table->foreignId('verifikasi_ajudan_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verifikasi_ajudan_at')->nullable();
            $table->foreignId('ttd_pimpinan_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ttd_pimpinan_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tahun_agenda', 'no_urut']);
            $table->index(['status', 'bidang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_keluars');
    }
};
