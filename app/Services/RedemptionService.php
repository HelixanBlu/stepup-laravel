<?php

namespace App\Services;

use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RedemptionService
{
    public const ERROR_OUT_OF_STOCK = 'out_of_stock';

    public const ERROR_INSUFFICIENT_POINTS = 'insufficient_points';

    /**
     * Redeem a reward for the user.
     *
     * Both the stock check and the point deduction happen inside a single
     * transaction with row-level locks so concurrent requests cannot race
     * past the guard conditions and produce negative stock or points.
     *
     * @return array{redemption: Redemption|null, error: string|null}
     */
    public function redeem(User $user, Reward $reward): array
    {
        return DB::transaction(function () use ($user, $reward): array {
            // Acquire row-level locks in a consistent order (User first, then
            // Reward) to avoid deadlocks when multiple redemptions run in
            // parallel.
            $lockedUser = User::where('user_id', $user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedReward = Reward::where('reward_id', $reward->reward_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReward->stok <= 0) {
                return ['redemption' => null, 'error' => self::ERROR_OUT_OF_STOCK];
            }

            if ($lockedUser->poin < $lockedReward->poin) {
                return ['redemption' => null, 'error' => self::ERROR_INSUFFICIENT_POINTS];
            }

            $lockedUser->decrement('poin', $lockedReward->poin);
            $lockedReward->decrement('stok');

            $redemption = Redemption::create([
                'user_id' => $lockedUser->user_id,
                'reward_id' => $lockedReward->reward_id,
                'poin_digunakan' => $lockedReward->poin,
            ]);

            // Sync the caller's in-memory instances so they reflect the new
            // values when the caller calls ->fresh() after redeem().
            $user->poin = $lockedUser->fresh()->poin;
            $reward->stok = $lockedReward->fresh()->stok;

            return ['redemption' => $redemption, 'error' => null];
        });
    }
}
