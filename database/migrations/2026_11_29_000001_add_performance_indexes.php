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
        Schema::table('pengguna', function (Blueprint $table) {
            $table->index(['role', 'status_verifikasi'], 'idx_pengguna_role_verif');
            $table->index('aktif', 'idx_pengguna_aktif');
            $table->index('created_at', 'idx_pengguna_created_at');
        });

        Schema::table('kos', function (Blueprint $table) {
            $table->index('created_at', 'idx_kos_created_at');
            $table->index(['latitude', 'longitude'], 'idx_kos_coords');
        });

        Schema::table('kamar', function (Blueprint $table) {
            $table->index(['kos_id', 'status'], 'idx_kamar_kos_status');
        });

        Schema::table('pemesanan', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_pemesanan_status_created');
            $table->index(['pengguna_id', 'status'], 'idx_pemesanan_user_status');
            $table->index(['kos_id', 'status'], 'idx_pemesanan_kos_status');
            $table->index(['kamar_id', 'status'], 'idx_pemesanan_kamar_status');
            $table->index('tanggal_selesai', 'idx_pemesanan_tanggal_selesai');
            $table->index('durasi_tipe', 'idx_pemesanan_durasi_tipe');
            $table->index('created_at', 'idx_pemesanan_created_at');
        });

        Schema::table('ulasan', function (Blueprint $table) {
            $table->index(['kos_id', 'created_at'], 'idx_ulasan_kos_created');
        });

        Schema::table('hero_banners', function (Blueprint $table) {
            $table->index(['is_active', 'urutan'], 'idx_hero_banners_active_urutan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropIndex('idx_pengguna_role_verif');
            $table->dropIndex('idx_pengguna_aktif');
            $table->dropIndex('idx_pengguna_created_at');
        });

        Schema::table('kos', function (Blueprint $table) {
            $table->dropIndex('idx_kos_created_at');
            $table->dropIndex('idx_kos_coords');
        });

        Schema::table('kamar', function (Blueprint $table) {
            $table->dropIndex('idx_kamar_kos_status');
        });

        Schema::table('pemesanan', function (Blueprint $table) {
            $table->dropIndex('idx_pemesanan_status_created');
            $table->dropIndex('idx_pemesanan_user_status');
            $table->dropIndex('idx_pemesanan_kos_status');
            $table->dropIndex('idx_pemesanan_kamar_status');
            $table->dropIndex('idx_pemesanan_tanggal_selesai');
            $table->dropIndex('idx_pemesanan_durasi_tipe');
            $table->dropIndex('idx_pemesanan_created_at');
        });

        Schema::table('ulasan', function (Blueprint $table) {
            $table->dropIndex('idx_ulasan_kos_created');
        });

        Schema::table('hero_banners', function (Blueprint $table) {
            $table->dropIndex('idx_hero_banners_active_urutan');
        });
    }
};
