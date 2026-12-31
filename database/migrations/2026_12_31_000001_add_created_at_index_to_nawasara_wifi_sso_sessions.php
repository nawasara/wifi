<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman Sesi Login menghitung login hari ini dan 30 hari terakhir pada
 * setiap muat. Tanpa indeks created_at, kedua hitungan itu memindai seluruh
 * tabel, dan tabelnya bertambah satu baris per login warga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nawasara_wifi_sso_sessions', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('nawasara_wifi_sso_sessions', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
