<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_logs', function (Blueprint $table) {
            $table->string('aksi', 255)->change();
        });
    }

    public function down(): void
    {
        Schema::table('surat_logs', function (Blueprint $table) {
            $table->string('aksi', 80)->change();
        });
    }
};
