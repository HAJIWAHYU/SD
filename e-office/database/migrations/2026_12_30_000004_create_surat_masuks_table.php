<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_masuks', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun_agenda');
            $table->unsignedInteger('no_urut');
            $table->foreignId('kode_arsip_id')->nullable()->constrained('kode_arsips')->nullOnDelete();
            $table->string('surat_dari');
            $table->string('nomor_surat')->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->date('tanggal_diterima');
            $table->time('waktu_diterima')->nullable();
            $table->string('sifat', 30)->default('biasa');
            $table->string('perihal');
            $table->text('ringkasan')->nullable();
            $table->string('file_surat')->nullable();
            $table->string('status', 40)->default('menunggu_verifikasi_ajudan');
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('ajudan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ajudan_verified_at')->nullable();
            $table->timestamp('diteruskan_unit_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tahun_agenda', 'no_urut']);
            $table->index(['status', 'tahun_agenda']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_masuks');
    }
};
