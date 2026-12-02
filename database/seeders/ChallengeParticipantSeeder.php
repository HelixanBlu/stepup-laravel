<?php

namespace Database\Seeders;

use App\Models\ChallengeParticipant;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChallengeParticipantSeeder extends Seeder
{
    public function run(): void
    {
        $userIds = User::where('role', 'user')->pluck('user_id');

        /**
         * Distribusi status per challenge:
         *
         * challenge_id 1 (10K Steps Daily)   → 4 completed, 1 in_progress (90%) → soal 2 & soal 12 ✓
         * challenge_id 2 (Weekly 5K Run)      → 3 completed, 1 in_progress (80%) → soal 2 & soal 12 ✓
         * challenge_id 3 (Active Minutes)     → 2 completed, 0 in_progress       → soal 5 ✓
         * challenge_id 4 (Team Walk)          → 5 completed, 0 in_progress       → soal 5 ✓
         * challenge_id 5 (Campus Fitness)     → 0 completed, 1 in_progress (0%)  → soal 5 tidak masuk
         *
         * Soal 9 (join semua challenge active 1-4):
         *   Andi  → join challenge 1,2,3,4  ✓ semua active
         *   Budi  → join challenge 1,2,3,4  ✓ semua active
         *   Citra → join challenge 1,2,4     ✗ skip challenge 3
         *   Dina  → join challenge 1,2,4     ✗ skip challenge 3
         *   Eko   → join challenge 1,4       ✗ skip challenge 2,3
         *
         * Soal 12 (in_progress >= 80% goal):
         *   Eko   challenge 1: 9000/10000 = 90%  ✓
         *   Dina  challenge 2: 4/5       = 80%  ✓
         *
         * @var array<int, array{challenge_id: int, user_id: int, current_progress: int, completion_status: string}>
         */
        $participants = [
            // Challenge 1 — 4 completed, Eko in_progress 90%
            ['challenge_id' => 1, 'user_id' => $userIds[0], 'current_progress' => 10000, 'completion_status' => 'completed'],
            ['challenge_id' => 1, 'user_id' => $userIds[1], 'current_progress' => 10000, 'completion_status' => 'completed'],
            ['challenge_id' => 1, 'user_id' => $userIds[2], 'current_progress' => 10000, 'completion_status' => 'completed'],
            ['challenge_id' => 1, 'user_id' => $userIds[3], 'current_progress' => 10000, 'completion_status' => 'completed'],
            ['challenge_id' => 1, 'user_id' => $userIds[4], 'current_progress' => 9000,  'completion_status' => 'in_progress'],

            // Challenge 2 — 3 completed, Dina in_progress 80%
            ['challenge_id' => 2, 'user_id' => $userIds[0], 'current_progress' => 5, 'completion_status' => 'completed'],
            ['challenge_id' => 2, 'user_id' => $userIds[1], 'current_progress' => 5, 'completion_status' => 'completed'],
            ['challenge_id' => 2, 'user_id' => $userIds[2], 'current_progress' => 5, 'completion_status' => 'completed'],
            ['challenge_id' => 2, 'user_id' => $userIds[3], 'current_progress' => 4, 'completion_status' => 'in_progress'],

            // Challenge 3 — Andi & Budi, semua completed
            ['challenge_id' => 3, 'user_id' => $userIds[0], 'current_progress' => 300, 'completion_status' => 'completed'],
            ['challenge_id' => 3, 'user_id' => $userIds[1], 'current_progress' => 300, 'completion_status' => 'completed'],

            // Challenge 4 — semua 5 user, semua completed
            ['challenge_id' => 4, 'user_id' => $userIds[0], 'current_progress' => 50000, 'completion_status' => 'completed'],
            ['challenge_id' => 4, 'user_id' => $userIds[1], 'current_progress' => 50000, 'completion_status' => 'completed'],
            ['challenge_id' => 4, 'user_id' => $userIds[2], 'current_progress' => 50000, 'completion_status' => 'completed'],
            ['challenge_id' => 4, 'user_id' => $userIds[3], 'current_progress' => 50000, 'completion_status' => 'completed'],
            ['challenge_id' => 4, 'user_id' => $userIds[4], 'current_progress' => 50000, 'completion_status' => 'completed'],

            // Challenge 5 — draft, hanya Andi, 0%
            ['challenge_id' => 5, 'user_id' => $userIds[0], 'current_progress' => 0, 'completion_status' => 'in_progress'],
        ];

        foreach ($participants as $data) {
            ChallengeParticipant::create($data);
        }
    }
}
