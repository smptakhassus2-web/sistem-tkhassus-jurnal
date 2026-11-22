<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom ini sudah dibuat di migrasi awal (create_school_tables).
        // Dilewati agar instalasi baru dari nol tidak gagal.
        if (Schema::hasColumn('rombels', 'wali_kelas_id')) {
            return;
        }

        Schema::table('rombels', function (Blueprint $table) {
            $table->unsignedBigInteger('wali_kelas_id')->nullable()->after('kode');
            $table->foreign('wali_kelas_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('rombels', function (Blueprint $table) {
            $table->dropForeign(['wali_kelas_id']);
            $table->dropColumn('wali_kelas_id');
        });
    }
};