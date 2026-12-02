<?php

namespace Database\Seeders;

use App\Models\Redemption;
use App\Models\User;
use Illuminate\Database\Seeder;

class RedemptionSeeder extends Seeder
{
    public function run(): void
    {
        $userIds = User::where('role', 'user')->pluck('user_id');

        /**
         * Skenario untuk soal 1 (poin < total_dibelanjakan):
         * - Andi  (poin=1250): belanja 500+300 = 800   → aman
         * - Budi  (poin=870):  belanja 500+800 = 1300  → ANOMALI (870 < 1300) ✓
         * - Citra (poin=2300): belanja 300+500 = 800   → aman
         * - Dina  (poin=500):  belanja 300+800 = 1100  → ANOMALI (500 < 1100) ✓
         * - Eko   (poin=3100): belanja 1500+500 = 2000 → aman
         *
         * nama_reward TIDAK disimpan di sini (3NF) — ambil via JOIN ke tabel rewards.
         *
         * @var array<int, array{user_id: int, reward_id: int, poin_digunakan: int}>
         */
        $redemptions = [
            // Andi — total 800 (aman)
            ['user_id' => $userIds[0], 'reward_id' => 1, 'poin_digunakan' => 500],
            ['user_id' => $userIds[0], 'reward_id' => 2, 'poin_digunakan' => 300],

            // Budi — total 1300 (anomali: poin 870 < 1300)
            ['user_id' => $userIds[1], 'reward_id' => 1, 'poin_digunakan' => 500],
            ['user_id' => $userIds[1], 'reward_id' => 6, 'poin_digunakan' => 800],

            // Citra — total 800 (aman)
            ['user_id' => $userIds[2], 'reward_id' => 2, 'poin_digunakan' => 300],
            ['user_id' => $userIds[2], 'reward_id' => 1, 'poin_digunakan' => 500],

            // Dina — total 1100 (anomali: poin 500 < 1100)
            ['user_id' => $userIds[3], 'reward_id' => 2, 'poin_digunakan' => 300],
            ['user_id' => $userIds[3], 'reward_id' => 6, 'poin_digunakan' => 800],

            // Eko — total 2000 (aman)
            ['user_id' => $userIds[4], 'reward_id' => 5, 'poin_digunakan' => 1500],
            ['user_id' => $userIds[4], 'reward_id' => 1, 'poin_digunakan' => 500],
        ];

        foreach ($redemptions as $data) {
            Redemption::create($data);
        }
    }
}
