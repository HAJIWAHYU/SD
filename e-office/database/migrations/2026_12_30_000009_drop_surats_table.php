<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('surats');
    }

    public function down(): void
    {
        Schema::create('surats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengirim_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('penerima_id')->constrained('users')->onDelete('cascade');
            $table->string('perihal');
            $table->text('isi');
            $table->string('file')->nullable();
            $table->boolean('is_read')->default(false);
            $table->string('surat_dari')->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->string('no_agenda')->nullable();
            $table->string('sifat')->nullable();
            $table->timestamps();
        });
    }
};
