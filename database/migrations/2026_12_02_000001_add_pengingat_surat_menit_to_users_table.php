<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan "Pengingat" di profil pengguna: seberapa sering (menit) pengingat
 * surat yang belum dibalas diulang selama dashboard terbuka. 0 = tidak diulang.
 * Default 10 menit (sama dengan perilaku pengingat sebelum ada pengaturan ini).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('pengingat_surat_menit')->default(10)->after('notif_push_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pengingat_surat_menit');
        });
    }
};
