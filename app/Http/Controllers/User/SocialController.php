<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Social;
use App\Models\User;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SocialController extends Controller
{
    public function __construct(private MediaStorageService $media) {}

    public function index(): View
    {
        return view('user.socials.index');
    }

    public function getPosts(): JsonResponse
    {
        $posts = Social::with('user:user_id,name,foto_profile')
            ->withCount('comments')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($post) {
                return [
                    'id' => $post->social_id,
                    'deskripsi' => $post->deskripsi,
                    'gambar' => $post->gambar,
                    'langkah' => $post->langkah,
                    'jarak' => $post->jarak,
                    'kalori' => $post->kalori,
                    'comments_count' => $post->comments_count,
                    'nama_user' => $post->user?->name ?? 'User',
                    'foto_profile' => $post->user?->foto_profile,
                    'user_id' => $post->user_id,
                    'created_at' => $post->created_at?->diffForHumans(),
                    'is_mine' => $post->user_id === auth()->id(),
                ];
            });

        return response()->json(['success' => true, 'data' => $posts]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'langkah' => ['nullable', 'integer', 'min:0'],
            'jarak' => ['nullable', 'numeric', 'min:0'],
            'kalori' => ['nullable', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $gambarName = null;
        if ($request->hasFile('gambar')) {
            $gambarName = $this->media->storeSocialImage($request->file('gambar'));
        }

        $post = Social::create([
            'user_id' => auth()->id(),
            'deskripsi' => $request->input('deskripsi'),
            'gambar' => $gambarName,
            'langkah' => $request->input('langkah', 0),
            'jarak' => $request->input('jarak', 0),
            'kalori' => $request->input('kalori', 0),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dibuat!',
            'data' => [
                'id' => $post->social_id,
                'deskripsi' => $post->deskripsi,
                'gambar' => $post->gambar,
                'langkah' => $post->langkah,
                'jarak' => $post->jarak,
                'kalori' => $post->kalori,
                'comments_count' => 0,
                'nama_user' => auth()->user()->name,
                'user_id' => auth()->id(),
                'created_at' => $post->created_at?->diffForHumans(),
                'is_mine' => true,
            ],
        ], 201);
    }

    public function destroy(int $id): JsonResponse
    {
        $post = Social::find($id);

        if (! $post) {
            return response()->json(['success' => false, 'message' => 'Post tidak ditemukan.'], 404);
        }

        if ($post->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak menghapus post ini.'], 403);
        }

        $this->media->deleteSocialImage($post->gambar);
        $post->delete();

        return response()->json(['success' => true, 'message' => 'Post berhasil dihapus.']);
    }

    public function getComments(int $socialId): JsonResponse
    {
        $comments = Comment::where('social_id', $socialId)
            ->with('user:user_id,name')
            ->orderBy('created_at')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->comment_id,
                'nama_user' => $c->user?->name ?? 'User',
                'komentar' => $c->komentar,
                'created_at' => $c->created_at?->diffForHumans(),
                'is_mine' => (int) $c->user_id === (int) auth()->id(),
            ]);

        return response()->json(['success' => true, 'data' => $comments]);
    }

    public function postComment(Request $request): JsonResponse
    {
        $request->validate([
            'social_id' => ['required', 'integer', 'exists:socials,social_id'],
            'komentar' => ['required', 'string', 'max:500'],
        ]);

        $comment = Comment::create([
            'social_id' => $request->input('social_id'),
            'user_id' => auth()->id(),
            'komentar' => $request->input('komentar'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil ditambahkan.',
            'data' => [
                'id' => $comment->comment_id,
                'nama_user' => auth()->user()->name,
                'komentar' => $comment->komentar,
                'created_at' => $comment->created_at?->diffForHumans(),
                'is_mine' => true,
            ],
        ], 201);
    }

    public function destroyComment(int $id): JsonResponse
    {
        $comment = Comment::find($id);

        if (! $comment) {
            return response()->json(['success' => false, 'message' => 'Komentar tidak ditemukan.'], 404);
        }

        if ((int) $comment->user_id !== (int) auth()->id()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak menghapus komentar ini.'], 403);
        }

        $comment->delete();

        return response()->json(['success' => true, 'message' => 'Komentar berhasil dihapus.']);
    }

    public function leaderboard(): JsonResponse
    {
        $users = User::where('role', 'user')
            ->where('status', 'active')
            ->orderByDesc('poin')
            ->limit(10)
            ->get(['user_id', 'name', 'poin', 'foto_profile']);

        return response()->json(['success' => true, 'data' => $users]);
    }
}
