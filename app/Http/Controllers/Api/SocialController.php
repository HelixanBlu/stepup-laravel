<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Social;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    public function __construct(private MediaStorageService $media) {}

    public function index(): JsonResponse
    {
        $posts = Social::with('user:user_id,name,foto_profile')
            ->withCount('comments')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($post) {
                $data = $post->toArray();
                $data['nama_user'] = $post->user?->name ?? 'User';
                $data['foto_profile'] = $post->user?->foto_profile;

                return $data;
            });

        return response()->json([
            'success' => true,
            'message' => 'Data socials berhasil diambil',
            'total' => $posts->count(),
            'data' => $posts,
        ]);
    }

    /**
     * Create a new post for the authenticated user.
     * user_id is taken from the token — not from the request body.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'deskripsi' => ['nullable', 'string'],
            'langkah' => ['nullable', 'integer', 'min:0'],
            'jarak' => ['nullable', 'numeric', 'min:0'],
            'kalori' => ['nullable', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $validated['user_id'] = $request->user()->user_id;

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $this->media->storeSocialImage($request->file('gambar'));
        }

        $post = Social::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Post berhasil dibuat',
            'data' => $post,
        ], 201);
    }

    public function show(int $socialId): JsonResponse
    {
        $post = Social::with(['user:user_id,name,foto_profile', 'comments'])->find($socialId);

        if (! $post) {
            return response()->json([
                'success' => false,
                'message' => "Post dengan ID {$socialId} tidak ditemukan",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail post berhasil diambil',
            'data' => $post,
        ]);
    }

    /**
     * Update a post. Only the post owner or admin may edit.
     */
    public function update(Request $request, int|string|null $id = null): JsonResponse
    {
        $id = $id ?? $request->input('social_id');
        $post = Social::find($id);

        if (! $post) {
            return response()->json([
                'success' => false,
                'message' => "Post dengan ID {$id} tidak ditemukan",
            ], 404);
        }

        $authUser = $request->user();
        if ($post->user_id !== $authUser->user_id && $authUser->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengedit post ini',
            ], 403);
        }

        $validated = $request->validate([
            'deskripsi' => ['nullable', 'string'],
            'langkah' => ['nullable', 'integer', 'min:0'],
            'jarak' => ['nullable', 'numeric', 'min:0'],
            'kalori' => ['nullable', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $this->media->storeSocialImage($request->file('gambar'), $post->gambar);
        }

        $post->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Post berhasil diperbarui',
            'data' => $post->fresh(),
        ]);
    }

    /**
     * Delete a post. Only the post owner or admin may delete.
     */
    public function destroy(Request $request, int|string|null $id = null): JsonResponse
    {
        $id = $id ?? $request->input('social_id');
        $post = Social::find($id);

        if (! $post) {
            return response()->json([
                'success' => false,
                'message' => "Post dengan ID {$id} tidak ditemukan",
            ], 404);
        }

        $authUser = $request->user();
        if ($post->user_id !== $authUser->user_id && $authUser->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk menghapus post ini',
            ], 403);
        }

        $this->media->deleteSocialImage($post->gambar);
        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post berhasil dihapus',
        ]);
    }

    public function getComments(int $socialId): JsonResponse
    {
        $comments = Comment::where('social_id', $socialId)
            ->with('user:user_id,name')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($c) => [
                'comment_id' => $c->comment_id,
                'social_id' => $c->social_id,
                'user_id' => $c->user_id,
                'nama_user' => $c->user?->name ?? 'User',
                'komentar' => $c->komentar,
                'created_at' => $c->created_at,
                'updated_at' => $c->updated_at,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil diambil',
            'total' => $comments->count(),
            'data' => $comments,
        ]);
    }

    /**
     * Post a comment. social_id from URL; user_id from token.
     */
    public function postComment(Request $request, int $community): JsonResponse
    {
        $validated = $request->validate([
            'komentar' => ['required', 'string'],
        ]);

        $validated['social_id'] = $community;
        $validated['user_id'] = $request->user()->user_id;

        $comment = Comment::create($validated);
        $comment->load('user:user_id,name');

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil ditambahkan',
            'data' => [
                'comment_id' => $comment->comment_id,
                'social_id' => $comment->social_id,
                'user_id' => $comment->user_id,
                'nama_user' => $comment->user?->name ?? 'User',
                'komentar' => $comment->komentar,
                'created_at' => $comment->created_at,
            ],
        ], 201);
    }

    /**
     * Delete a comment. Only the comment owner or admin may delete.
     */
    public function deleteComment(Request $request, int|string|null $id = null): JsonResponse
    {
        $id = $id ?? $request->input('id');
        $comment = Comment::find($id);

        if (! $comment) {
            return response()->json([
                'success' => false,
                'message' => "Komentar dengan ID {$id} tidak ditemukan",
            ], 404);
        }

        $authUser = $request->user();
        if ($comment->user_id !== $authUser->user_id && $authUser->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk menghapus komentar ini',
            ], 403);
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus',
        ]);
    }
}
