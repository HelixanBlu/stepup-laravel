<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan 3NF lanjutan:
 *
 * 1. comments.nama_user dihapus — melanggar 3NF karena bergantung transitif:
 *    comment_id → user_id → nama_user. Nama user sudah ada di tabel users
 *    dan dapat diambil via JOIN. Pola ini identik dengan nama_reward yang
 *    sudah dihapus sebelumnya.
 *
 * 2. users.nama dihapus — redundan dengan users.name. Kedua kolom menyimpan
 *    nama yang sama untuk entitas yang sama (user_id). Seluruh data di kolom
 *    nama bernilai NULL karena aplikasi selalu mengisi name, bukan nama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            if (Schema::hasColumn('comments', 'nama_user')) {
                $table->dropColumn('nama_user');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'nama')) {
                $table->dropColumn('nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            if (! Schema::hasColumn('comments', 'nama_user')) {
                $table->string('nama_user', 100)->default('User')->after('user_id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nama')) {
                $table->string('nama')->nullable()->after('name');
            }
        });
    }
};
