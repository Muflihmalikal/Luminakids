<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kelas');
            $table->decimal('biaya', 12, 2);
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->unsignedInteger('durasi');
            $table->unsignedInteger('jumlah_soal')->default(0);
            $table->string('link_grup')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->boolean('hasil_dipublikasikan')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kategori');
    }
};
