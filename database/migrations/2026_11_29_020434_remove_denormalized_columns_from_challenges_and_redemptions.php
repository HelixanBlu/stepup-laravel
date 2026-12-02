<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan 3NF:
 *
 * 1. challenges.participant_count dihapus — nilainya bisa dihitung langsung
 *    dari COUNT(challenge_participants.challenge_id), sehingga menyimpannya
 *    di sini menciptakan data denormalisasi yang rawan tidak sinkron.
 *
 * 2. redemptions.nama_reward dihapus — nama reward sudah ada di tabel rewards
 *    dan dapat di-JOIN kapanpun. Menyimpan salinannya di sini melanggar 3NF
 *    karena nama_reward bergantung pada reward_id (transitive dependency),
 *    bukan pada redemption_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            if (Schema::hasColumn('challenges', 'participant_count')) {
                $table->dropColumn('participant_count');
            }
        });

        Schema::table('redemptions', function (Blueprint $table) {
            if (Schema::hasColumn('redemptions', 'nama_reward')) {
                $table->dropColumn('nama_reward');
            }
        });
    }

    public function down(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            if (! Schema::hasColumn('challenges', 'participant_count')) {
                $table->integer('participant_count')->default(0)->after('badge_reward');
            }
        });

        Schema::table('redemptions', function (Blueprint $table) {
            if (! Schema::hasColumn('redemptions', 'nama_reward')) {
                $table->string('nama_reward')->after('poin_digunakan');
            }
        });
    }
};
