<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disposisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuks')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('disposisis')->cascadeOnDelete();
            $table->foreignId('pengirim_id')->constrained('users')->restrictOnDelete();
            $table->string('level', 20); // pimpinan, kabid, kasi
            $table->json('instruksi')->nullable();
            $table->text('catatan')->nullable();
            $table->date('tanggal_disposisi');
            $table->timestamp('dikembalikan_ke_admin_at')->nullable();
            $table->timestamps();

            $table->index(['surat_masuk_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposisis');
    }
};
