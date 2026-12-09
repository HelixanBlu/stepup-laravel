<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Social;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SocialController extends Controller
{
    public function __construct(private MediaStorageService $media) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();

        $posts = Social::query()
            ->with('user:user_id,name')
            ->withCount('comments')
            ->when($search !== '', function ($query) use ($search) {
                // socials.deskripsi is a text/CLOB column; use a driver-aware
                // approach so it works on both Oracle (no LIKE on CLOB) and
                // SQLite (used during testing).
                if ($query->getConnection()->getDriverName() === 'oracle') {
                    $query->whereRaw(
                        'DBMS_LOB.INSTR(LOWER(deskripsi), ?) > 0',
                        [mb_strtolower($search)]
                    );
                } else {
                    $query->whereRaw(
                        'LOWER(deskripsi) LIKE ?',
                        ['%'.mb_strtolower($search).'%']
                    );
                }
            })
            ->orderByDesc('social_id')
            ->get();

        return view('admin.socials.index', compact('posts'));
    }

    public function showComments(Social $social): View
    {
        $comments = $social->comments()
            ->with('user:user_id,name')
            ->orderBy('created_at')
            ->get();

        return view('admin.socials.comments', compact('social', 'comments'));
    }

    public function destroyComment(Social $social, Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()->route('admin.socials.comments', $social)
            ->with('success', 'Komentar berhasil dihapus.');
    }

    public function destroy(Social $social): RedirectResponse
    {
        $this->media->deleteSocialImage($social->gambar);
        $social->delete();

        return redirect()->route('admin.socials.index')
            ->with('success', 'Post Socials berhasil dihapus.');
    }
}
