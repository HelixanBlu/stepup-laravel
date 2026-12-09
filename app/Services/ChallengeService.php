<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChallengeService
{
    public const ERROR_ALREADY_JOINED = 'already_joined';

    public const ERROR_NOT_JOINED = 'not_joined';

    public const ERROR_ALREADY_COMPLETED = 'already_completed';

    public const ERROR_CANNOT_UNJOIN_COMPLETED = 'cannot_unjoin_completed';

    /**
     * Join a challenge for a user.
     *
     * @return array{participant: ChallengeParticipant|null, error: string|null}
     */
    public function join(int $challengeId, int $userId): array
    {
        $exists = ChallengeParticipant::where('challenge_id', $challengeId)
            ->where('user_id', $userId)
            ->exists();

        if ($exists) {
            return ['participant' => null, 'error' => self::ERROR_ALREADY_JOINED];
        }

        $participant = ChallengeParticipant::create([
            'challenge_id' => $challengeId,
            'user_id' => $userId,
            'current_progress' => 0,
            'completion_status' => 'in_progress',
        ]);

        return ['participant' => $participant, 'error' => null];
    }

    /**
     * Unjoin a challenge for a user. Only allowed when status is still in_progress.
     *
     * @return array{error: string|null}
     */
    public function unjoin(int $challengeId, int $userId): array
    {
        $participant = ChallengeParticipant::where('challenge_id', $challengeId)
            ->where('user_id', $userId)
            ->first();

        if (! $participant) {
            return ['error' => self::ERROR_NOT_JOINED];
        }

        if ($participant->completion_status === 'completed') {
            return ['error' => self::ERROR_CANNOT_UNJOIN_COMPLETED];
        }

        $participant->delete();

        return ['error' => null];
    }

    /**
     * @param  bool  $incremental  true = add $value to current_progress (Web mode);
     *                             false = set current_progress to $value absolutely (API mode)
     * @return array{participant: ChallengeParticipant|null, justCompleted: bool, pointsAwarded: int, error: string|null}
     */
    public function logProgress(int $challengeId, int $userId, int $value, bool $incremental = true): array
    {
        return DB::transaction(function () use ($challengeId, $userId, $value, $incremental): array {
            $participant = ChallengeParticipant::where('challenge_id', $challengeId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $participant) {
                return [
                    'participant' => null,
                    'justCompleted' => false,
                    'pointsAwarded' => 0,
                    'error' => self::ERROR_NOT_JOINED,
                ];
            }

            if ($participant->completion_status === 'completed') {
                return [
                    'participant' => $participant,
                    'justCompleted' => false,
                    'pointsAwarded' => 0,
                    'error' => self::ERROR_ALREADY_COMPLETED,
                ];
            }

            $challenge = Challenge::find($challengeId);

            $newProgress = $incremental
                ? $participant->current_progress + $value
                : $value;

            $newProgress = min($newProgress, $challenge->goal_value);

            $justCompleted = false;
            $pointsAwarded = 0;

            if ($newProgress >= $challenge->goal_value) {
                $participant->completion_status = 'completed';
                $justCompleted = true;

                if ($challenge->reward_points > 0) {
                    User::where('user_id', $userId)
                        ->lockForUpdate()
                        ->firstOrFail()
                        ->increment('poin', $challenge->reward_points);
                    $pointsAwarded = $challenge->reward_points;
                }
            }

            $participant->current_progress = $newProgress;
            $participant->save();

            return [
                'participant' => $participant->fresh(),
                'justCompleted' => $justCompleted,
                'pointsAwarded' => $pointsAwarded,
                'error' => null,
            ];
        });
    }
}
