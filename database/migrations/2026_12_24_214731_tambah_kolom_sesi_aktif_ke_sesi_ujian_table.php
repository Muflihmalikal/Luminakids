<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table) {
            $table->dateTime('batas_selesai')->nullable()->after('mulai');
            $table->unsignedBigInteger('sesi_aktif_peserta_id')->nullable()->unique()->after('status');
            $table->string('token_sesi_hash', 64)->nullable()->after('sesi_aktif_peserta_id');
        });
    }

    public function down(): void
    {
        Schema::table('sesi_ujian', function (Blueprint $table) {
            $table->dropUnique(['sesi_aktif_peserta_id']);
            $table->dropColumn(['batas_selesai', 'sesi_aktif_peserta_id', 'token_sesi_hash']);
        });
    }
};