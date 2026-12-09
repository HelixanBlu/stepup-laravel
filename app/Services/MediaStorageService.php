<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Centralises file upload and deletion for rewards, challenges, and socials.
 *
 * Storage strategy (backward-compatible with existing DB data):
 *  - Rewards   → public/uploads/{unique-name}         (served via asset())
 *  - Socials   → public/uploads/socials/{unique-name} (served via asset())
 *  - Challenges → storage/app/public/challenges/…     (served via Storage::url())
 *
 * Legacy paths that were created before this service existed are handled
 * gracefully in every delete helper.
 */
class MediaStorageService
{
    // ----------------------------------------------------------------
    // Rewards
    // ----------------------------------------------------------------

    /**
     * Store a reward image and return the filename (no subdirectory).
     * Optionally delete the previous file if provided.
     */
    public function storeRewardImage(UploadedFile $file, ?string $oldFilename = null): string
    {
        $dir = public_path('uploads');
        File::ensureDirectoryExists($dir);

        if ($oldFilename) {
            $this->deleteRewardImage($oldFilename);
        }

        $filename = $this->uniqueFilename($file);
        $file->move($dir, $filename);

        return $filename;
    }

    /**
     * Delete a reward image by filename.
     */
    public function deleteRewardImage(?string $filename): void
    {
        if (! $filename) {
            return;
        }

        $path = public_path('uploads/'.$filename);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    // ----------------------------------------------------------------
    // Socials
    // ----------------------------------------------------------------

    /**
     * Store a social post image and return the filename (no subdirectory).
     * The full path on disk is public/uploads/socials/{filename}.
     * Optionally delete the previous file if provided.
     */
    public function storeSocialImage(UploadedFile $file, ?string $oldFilename = null): string
    {
        $dir = public_path('uploads/socials');
        File::ensureDirectoryExists($dir);

        if ($oldFilename) {
            $this->deleteSocialImage($oldFilename);
        }

        $filename = $this->uniqueFilename($file);
        $file->move($dir, $filename);

        return $filename;
    }

    /**
     * Delete a social image by filename.
     * Falls back to Storage::disk('public') for any legacy records that
     * may have been stored there before the unified path was adopted.
     */
    public function deleteSocialImage(?string $filename): void
    {
        if (! $filename) {
            return;
        }

        // Primary location: public/uploads/socials/
        $primaryPath = public_path('uploads/socials/'.$filename);
        if (File::exists($primaryPath)) {
            File::delete($primaryPath);

            return;
        }

        // Legacy fallback: storage/app/public/ (old Admin path)
        if (Storage::disk('public')->exists($filename)) {
            Storage::disk('public')->delete($filename);
        }
    }

    // ----------------------------------------------------------------
    // Challenges (banner images)
    // ----------------------------------------------------------------

    /**
     * Store a challenge banner using Laravel's public disk and return the
     * relative storage path (e.g. "challenges/filename.jpg").
     * Optionally delete the previous file if provided.
     */
    public function storeChallengeBanner(UploadedFile $file, ?string $oldPath = null): string
    {
        if ($oldPath) {
            $this->deleteChallengeBanner($oldPath);
        }

        return $file->store('challenges', 'public');
    }

    /**
     * Delete a challenge banner.
     * Falls back to public/uploads/{path} for data created by the old
     * Api\ChallengeController before this service was introduced.
     */
    public function deleteChallengeBanner(?string $path): void
    {
        if (! $path) {
            return;
        }

        // Primary location: storage/app/public/challenges/…
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);

            return;
        }

        // Legacy fallback: public/uploads/{filename}
        $legacyPath = public_path('uploads/'.$path);
        if (File::exists($legacyPath)) {
            File::delete($legacyPath);
        }
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    /**
     * Generate a unique filename: {timestamp}-{random8}.{ext}
     */
    private function uniqueFilename(UploadedFile $file): string
    {
        $ext = $file->getClientOriginalExtension();

        return time().'-'.Str::random(8).'.'.$ext;
    }
}
