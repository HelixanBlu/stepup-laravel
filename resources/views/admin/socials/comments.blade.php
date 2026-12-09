<x-layouts.admin title="Komentar Post">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.socials.index') }}"
               class="mb-2 inline-flex items-center gap-1 text-sm text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
                ← Kembali ke Socials Feed
            </a>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Komentar Post</h2>
            <p class="mt-0.5 text-sm text-gray-500">
                Postingan oleh <span class="font-medium">{{ $social->user?->name ?? 'User' }}</span>
                • {{ $social->created_at?->diffForHumans() }}
            </p>
        </div>
    </div>

    {{-- Preview Post --}}
    <div class="mb-6 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="flex-1 min-w-0">
                @if($social->deskripsi)
                    <p class="text-sm text-gray-700 dark:text-gray-300 mb-3">{{ $social->deskripsi }}</p>
                @endif
                <div class="flex flex-wrap gap-4 text-xs text-gray-500">
                    @if($social->langkah)
                        <span>👟 {{ number_format($social->langkah) }} langkah</span>
                    @endif
                    @if($social->jarak)
                        <span>📍 {{ $social->jarak }} km</span>
                    @endif
                    @if($social->kalori)
                        <span>🔥 {{ $social->kalori }} kalori</span>
                    @endif
                </div>
            </div>
            @if($social->gambar)
                <img src="{{ asset('uploads/socials/'.$social->gambar) }}"
                     alt="foto aktivitas"
                     class="w-20 h-20 rounded-lg object-cover shrink-0">
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-green-700 dark:text-green-400">
            {{ session('success') }}
        </div>
    @endif

    {{-- Daftar Komentar --}}
    @if($comments->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-10 text-center">
            <p class="text-sm text-gray-500">Belum ada komentar pada postingan ini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($comments as $comment)
                <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-5 py-4 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-semibold text-sm text-gray-900 dark:text-white">
                                    {{ $comment->user?->name ?? 'User' }}
                                </span>
                                <span class="text-xs text-gray-400">•</span>
                                <span class="text-xs text-gray-400">{{ $comment->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $comment->komentar }}</p>
                        </div>
                        <form method="POST"
                              action="{{ route('admin.socials.comments.destroy', [$social, $comment]) }}"
                              onsubmit="return confirm('Hapus komentar ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="shrink-0 rounded-md bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 transition-colors">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
