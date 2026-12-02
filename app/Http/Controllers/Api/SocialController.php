<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Social;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class SocialController extends Controller
{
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

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
            'deskripsi' => ['nullable', 'string'],
            'langkah' => ['nullable', 'integer', 'min:0'],
            'jarak' => ['nullable', 'numeric', 'min:0'],
            'kalori' => ['nullable', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $fileName = time().'-'.$file->getClientOriginalName();
            $file->move(public_path('uploads/socials'), $fileName);
            $validated['gambar'] = $fileName;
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

        $validated = $request->validate([
            'deskripsi' => ['nullable', 'string'],
            'langkah' => ['nullable', 'integer', 'min:0'],
            'jarak' => ['nullable', 'numeric', 'min:0'],
            'kalori' => ['nullable', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $fileName = time().'-'.$file->getClientOriginalName();
            $uploadPath = public_path('uploads/socials');

            if ($post->gambar && File::exists($uploadPath.'/'.$post->gambar)) {
                File::delete($uploadPath.'/'.$post->gambar);
            }

            $file->move($uploadPath, $fileName);
            $validated['gambar'] = $fileName;
        }

        $post->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Post berhasil diperbarui',
            'data' => $post->fresh(),
        ]);
    }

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

        if ($post->gambar) {
            $path = public_path('uploads/socials/'.$post->gambar);
            if (File::exists($path)) {
                File::delete($path);
            }
        }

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

    public function postComment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'social_id' => ['required', 'integer', 'exists:socials,social_id'],
            'user_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'komentar' => ['required', 'string'],
        ]);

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

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus',
        ]);
    }
}
