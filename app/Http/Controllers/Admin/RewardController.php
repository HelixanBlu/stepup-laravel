<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RewardController extends Controller
{
    public function __construct(private MediaStorageService $media) {}

    public function index(): View
    {
        $rewards = Reward::orderBy('reward_id', 'desc')->get();

        return view('admin.rewards.index', compact('rewards'));
    }

    public function create(): View
    {
        return view('admin.rewards.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_reward' => 'required|string|max:255',
            'description' => 'required|string',
            'poin' => 'required|integer|min:0',
            'stok' => 'nullable|integer|min:0',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $gambarName = null;
        if ($request->hasFile('gambar')) {
            $gambarName = $this->media->storeRewardImage($request->file('gambar'));
        }

        Reward::create([
            'name_reward' => $validated['name_reward'],
            'description' => $validated['description'],
            'poin' => $validated['poin'],
            'stok' => $validated['stok'] ?? 0,
            'gambar' => $gambarName,
        ]);

        return redirect()->route('admin.rewards.index')
            ->with('success', 'Reward berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $reward = Reward::findOrFail($id);

        return view('admin.rewards.edit', compact('reward'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $reward = Reward::findOrFail($id);

        $validated = $request->validate([
            'name_reward' => 'required|string|max:255',
            'description' => 'required|string',
            'poin' => 'required|integer|min:0',
            'stok' => 'nullable|integer|min:0',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('gambar')) {
            $reward->gambar = $this->media->storeRewardImage($request->file('gambar'), $reward->gambar);
        }

        $reward->name_reward = $validated['name_reward'];
        $reward->description = $validated['description'];
        $reward->poin = $validated['poin'];
        $reward->stok = $validated['stok'] ?? 0;
        $reward->save();

        return redirect()->route('admin.rewards.index')
            ->with('success', 'Reward berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $reward = Reward::findOrFail($id);

        $this->media->deleteRewardImage($reward->gambar);
        $reward->delete();

        return redirect()->route('admin.rewards.index')
            ->with('success', 'Reward berhasil dihapus.');
    }
}
