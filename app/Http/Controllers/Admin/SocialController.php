<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Social;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SocialController extends Controller
{
    public function index(Request $request): View
    {
        $posts = Social::query()
            ->with('user:user_id,name')
            ->withCount('comments')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('deskripsi', 'like', '%'.$request->string('search')->trim().'%');
            })
            ->orderByDesc('social_id')
            ->get();

        return view('admin.socials.index', compact('posts'));
    }

    public function destroy(Social $social): RedirectResponse
    {
        if ($social->gambar) {
            Storage::disk('public')->delete($social->gambar);
        }

        $social->delete();

        return redirect()->route('admin.socials.index')
            ->with('success', 'Post Socials berhasil dihapus.');
    }
}
