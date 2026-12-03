<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris per login WiFi lewat SSO warga (Google via realm ponorogo-citizen).
 *
 * Tabel internal (bigint, bukan UUID): id-nya tidak pernah keluar. Halaman
 * status warga memakai `status_token` acak, bukan id.
 *
 * Alurnya (spike "router menarik", sebelum RADIUS):
 *   pending   → warga selesai login Google, router belum mengambilnya
 *   delivered → router sudah menarik skrip login, kata sandi dihapus
 *   active    → router mengirim statistik pemakaian untuk sesi ini
 *
 * Yang SENGAJA tidak dicatat: situs yang dibuka. Statistik hanya durasi dan
 * volume data per sesi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nawasara_wifi_sso_sessions', function (Blueprint $table) {
            $table->id();

            // Titik WiFi (kunci di config nawasara-wifi.sso.routers) dan perangkat.
            $table->string('router', 32);
            $table->string('mac', 17);
            $table->string('ip', 45);

            // Identitas warga dari Keycloak. citizen_profile_id tanpa FK:
            // nawasara/citizen opsional bagi paket ini.
            $table->string('keycloak_sub', 64)->index();
            $table->string('email')->nullable();
            $table->string('name')->nullable();
            $table->unsignedBigInteger('citizen_profile_id')->nullable()->index();

            // Kredensial Hotspot sekali pakai. Kata sandi terenkripsi dan
            // dikosongkan begitu router mengambilnya.
            $table->string('hotspot_user', 32)->index();
            $table->text('hotspot_password')->nullable();

            $table->string('status', 16)->default('pending');
            $table->string('status_token', 64)->unique();

            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();

            // Dari /ip hotspot active, sudut pandang router:
            // bytes_in = diterima dari perangkat (unggah warga),
            // bytes_out = dikirim ke perangkat (unduh warga).
            $table->unsignedBigInteger('bytes_in')->default(0);
            $table->unsignedBigInteger('bytes_out')->default(0);
            $table->unsignedInteger('uptime_seconds')->default(0);

            $table->timestamps();

            $table->index(['router', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nawasara_wifi_sso_sessions');
    }
};
