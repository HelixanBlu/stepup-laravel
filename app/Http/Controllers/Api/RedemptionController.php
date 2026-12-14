<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use App\Services\RedemptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RedemptionController extends Controller
{
    public function __construct(private RedemptionService $redemptions) {}

    /**
     * Redeem a reward for the authenticated user.
     *
     * POST /api/rewards/redeem  (auth:sanctum)
     * Body: { "reward_id": 1 }
     */
    public function redeem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reward_id' => ['required', 'integer', 'exists:rewards,reward_id'],
        ]);

        $user = $request->user();
        $reward = Reward::find($validated['reward_id']);

        $result = $this->redemptions->redeem($user, $reward);

        if ($result['error'] === RedemptionService::ERROR_OUT_OF_STOCK) {
            return response()->json([
                'success' => false,
                'message' => 'Stok reward habis',
            ], 422);
        }

        if ($result['error'] === RedemptionService::ERROR_INSUFFICIENT_POINTS) {
            return response()->json([
                'success' => false,
                'message' => 'Poin tidak mencukupi',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reward berhasil di-redeem',
            'data' => [
                'redemption' => $result['redemption'],
                'sisa_poin' => $user->fresh()->poin,
            ],
        ], 201);
    }

    /**
     * History of redemptions for a user.
     * Only the account owner or an admin may access this.
     *
     * GET /api/users/{user}/redemptions  (auth:sanctum)
     */
    public function history(Request $request, int $userId): JsonResponse
    {
        $authUser = $request->user();

        // Ownership check: only the account owner or admin may read history.
        if ($authUser->user_id !== $userId && $authUser->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke riwayat user lain',
            ], 403);
        }

        $user = User::find($userId);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => "User dengan ID {$userId} tidak ditemukan",
            ], 404);
        }

        $redemptions = Redemption::where('user_id', $userId)
            ->with('reward:reward_id,name_reward,gambar')
            ->orderByDesc('tanggal_redeem')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat redeem berhasil diambil',
            'total' => $redemptions->count(),
            'data' => $redemptions,
        ]);
    }
}
