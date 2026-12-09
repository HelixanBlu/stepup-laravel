<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Services\ChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChallengeController extends Controller
{
    public function __construct(private ChallengeService $challenges) {}

    public function index(): View
    {
        $userId = auth()->id();

        $challenges = Challenge::where('status', '!=', 'draft')
            ->withCount('participants')
            ->with(['participants' => fn ($q) => $q->where('user_id', $userId)])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($challenge) {
                $participation = $challenge->participants->first();
                $challenge->is_joined = $participation !== null;
                $challenge->current_progress = $participation?->current_progress ?? 0;
                $challenge->completion_status = $participation?->completion_status ?? null;
                $challenge->progress_percent = $challenge->goal_value > 0
                    ? min(100, round(($challenge->current_progress / $challenge->goal_value) * 100))
                    : 0;

                return $challenge;
            });

        return view('user.challenges.index', compact('challenges'));
    }

    public function join(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_id' => ['required', 'integer', 'exists:challenges,challenge_id'],
        ]);

        $result = $this->challenges->join(
            (int) $request->input('challenge_id'),
            (int) auth()->id()
        );

        if ($result['error'] === ChallengeService::ERROR_ALREADY_JOINED) {
            return response()->json(['success' => false, 'message' => 'Anda sudah bergabung dengan challenge ini.'], 409);
        }

        return response()->json(['success' => true, 'message' => 'Berhasil bergabung dengan challenge!']);
    }

    public function unjoin(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_id' => ['required', 'integer', 'exists:challenges,challenge_id'],
        ]);

        $result = $this->challenges->unjoin(
            (int) $request->input('challenge_id'),
            (int) auth()->id()
        );

        if ($result['error'] === ChallengeService::ERROR_NOT_JOINED) {
            return response()->json(['success' => false, 'message' => 'Anda belum bergabung dengan challenge ini.'], 404);
        }

        if ($result['error'] === ChallengeService::ERROR_CANNOT_UNJOIN_COMPLETED) {
            return response()->json(['success' => false, 'message' => 'Challenge yang sudah selesai tidak bisa dibatalkan.'], 422);
        }

        return response()->json(['success' => true, 'message' => 'Berhasil membatalkan keikutsertaan challenge.']);
    }

    public function logProgress(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_id' => ['required', 'integer', 'exists:challenges,challenge_id'],
            'progress_value' => ['required', 'integer', 'min:1'],
        ]);

        $result = $this->challenges->logProgress(
            challengeId: (int) $request->input('challenge_id'),
            userId: (int) auth()->id(),
            value: (int) $request->input('progress_value'),
            incremental: true
        );

        if ($result['error'] === ChallengeService::ERROR_NOT_JOINED) {
            return response()->json(['success' => false, 'message' => 'Anda belum bergabung dengan challenge ini.'], 404);
        }

        if ($result['error'] === ChallengeService::ERROR_ALREADY_COMPLETED) {
            return response()->json(['success' => false, 'message' => 'Challenge sudah selesai.'], 422);
        }

        $participant = $result['participant'];
        $justCompleted = $result['justCompleted'];
        $rewardPoints = $result['pointsAwarded'];

        $progressPercent = $participant->challenge->goal_value > 0
            ? round(($participant->current_progress / $participant->challenge->goal_value) * 100)
            : 0;

        return response()->json([
            'success' => true,
            'message' => $justCompleted
                ? "🎉 Challenge selesai! Anda mendapat {$rewardPoints} poin."
                : 'Progress berhasil diperbarui.',
            'data' => [
                'current_progress' => $participant->current_progress,
                'goal_value' => $participant->challenge->goal_value,
                'progress_percent' => $progressPercent,
                'completion_status' => $participant->completion_status,
                'reward_points' => $rewardPoints,
                'just_completed' => $justCompleted,
                'sisa_poin' => $justCompleted ? auth()->user()->fresh()->poin : null,
            ],
        ]);
    }
}
