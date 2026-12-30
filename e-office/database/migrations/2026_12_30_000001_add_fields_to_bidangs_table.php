<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bidangs', function (Blueprint $table) {
            $table->string('kode_singkat', 20)->nullable()->after('nama_bidang');
            $table->boolean('is_tujuan_disposisi')->default(false)->after('kode_singkat');
        });
    }

    public function down(): void
    {
        Schema::table('bidangs', function (Blueprint $table) {
            $table->dropColumn(['kode_singkat', 'is_tujuan_disposisi']);
        });
    }
};
