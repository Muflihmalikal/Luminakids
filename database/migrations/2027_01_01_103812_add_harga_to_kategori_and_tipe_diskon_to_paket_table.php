<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori', function (Blueprint $table) {
            if (! Schema::hasColumn('kategori', 'harga')) {
                $table->decimal('harga', 12, 2)->default(50000);
            }
        });

        Schema::table('paket', function (Blueprint $table) {
            if (! Schema::hasColumn('paket', 'tipe_diskon')) {
                $table->string('tipe_diskon', 20)->default('nominal')->after('nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kategori', function (Blueprint $table) {
            if (Schema::hasColumn('kategori', 'harga')) {
                $table->dropColumn('harga');
            }
        });

        Schema::table('paket', function (Blueprint $table) {
            if (Schema::hasColumn('paket', 'tipe_diskon')) {
                $table->dropColumn('tipe_diskon');
            }
        });
    }
};