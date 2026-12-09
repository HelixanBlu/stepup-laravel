<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Services\ChallengeService;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChallengeController extends Controller
{
    public function __construct(
        private ChallengeService $challenges,
        private MediaStorageService $media,
    ) {}

    public function index(): JsonResponse
    {
        $challenges = Challenge::withCount([
            'participants',
            'participants as completed_count' => fn ($q) => $q->where('completion_status', 'completed'),
        ])->orderByDesc('created_at')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data challenges berhasil diambil',
            'total' => $challenges->count(),
            'data' => $challenges,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'challenge_type' => ['required', 'string', 'max:50'],
            'goal_type' => ['required', 'string', 'max:50'],
            'goal_value' => ['required', 'integer', 'min:1'],
            'reward_points' => ['nullable', 'integer', 'min:0'],
            'badge_reward' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string', 'max:50'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('banner_image')) {
            $validated['banner_image'] = $this->media->storeChallengeBanner($request->file('banner_image'));
        }

        $challenge = Challenge::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Challenge berhasil dibuat',
            'data' => $challenge,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $challenge = Challenge::withCount([
            'participants',
            'participants as completed_count' => fn ($q) => $q->where('completion_status', 'completed'),
        ])->find($id);

        if (! $challenge) {
            return response()->json([
                'success' => false,
                'message' => "Challenge dengan ID {$id} tidak ditemukan",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail challenge berhasil diambil',
            'data' => $challenge,
        ]);
    }

    public function update(Request $request, int|string|null $id = null): JsonResponse
    {
        $id = $id ?? $request->input('id');
        $challenge = Challenge::find($id);

        if (! $challenge) {
            return response()->json([
                'success' => false,
                'message' => "Challenge dengan ID {$id} tidak ditemukan",
            ], 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'challenge_type' => ['sometimes', 'required', 'string', 'max:50'],
            'goal_type' => ['sometimes', 'required', 'string', 'max:50'],
            'goal_value' => ['sometimes', 'required', 'integer', 'min:1'],
            'reward_points' => ['nullable', 'integer', 'min:0'],
            'badge_reward' => ['nullable', 'string', 'max:100'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date'],
            'status' => ['nullable', 'string', 'max:50'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('banner_image')) {
            $validated['banner_image'] = $this->media->storeChallengeBanner(
                $request->file('banner_image'),
                $challenge->banner_image
            );
        }

        $challenge->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Challenge berhasil diperbarui',
            'data' => $challenge->fresh(),
        ]);
    }

    public function destroy(Request $request, int|string|null $id = null): JsonResponse
    {
        $id = $id ?? $request->input('id');
        $challenge = Challenge::find($id);

        if (! $challenge) {
            return response()->json([
                'success' => false,
                'message' => "Challenge dengan ID {$id} tidak ditemukan",
            ], 404);
        }

        $bannerImage = $challenge->banner_image;
        $challenge->delete();
        $this->media->deleteChallengeBanner($bannerImage);

        return response()->json([
            'success' => true,
            'message' => 'Challenge berhasil dihapus',
        ]);
    }

    /**
     * User joins a challenge.
     */
    public function join(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'integer', 'exists:challenges,challenge_id'],
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
        ]);

        $result = $this->challenges->join(
            (int) $validated['challenge_id'],
            (int) $validated['user_id']
        );

        if ($result['error'] === ChallengeService::ERROR_ALREADY_JOINED) {
            return response()->json([
                'success' => false,
                'message' => 'User sudah bergabung dengan challenge ini',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil bergabung dengan challenge',
            'data' => $result['participant'],
        ], 201);
    }

    /**
     * Log progress on a challenge participation.
     */
    public function logProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'integer', 'exists:challenges,challenge_id'],
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
            'progress' => ['required', 'integer', 'min:0'],
        ]);

        $result = $this->challenges->logProgress(
            challengeId: (int) $validated['challenge_id'],
            userId: (int) $validated['user_id'],
            value: (int) $validated['progress'],
            incremental: false
        );

        if ($result['error'] === ChallengeService::ERROR_NOT_JOINED) {
            return response()->json([
                'success' => false,
                'message' => 'User belum bergabung dengan challenge ini',
            ], 404);
        }

        if ($result['error'] === ChallengeService::ERROR_ALREADY_COMPLETED) {
            return response()->json([
                'success' => true,
                'message' => 'Progress berhasil diperbarui',
                'data' => $result['participant'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Progress berhasil diperbarui',
            'data' => $result['participant'],
        ]);
    }
}
