<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PublicStorageMirror
{
    /**
     * Salin berkas ke public/storage hanya bila public/storage adalah direktori fisik terpisah (bukan symlink).
     */
    public static function mirror(string $relativeStoragePath): void
    {
        try {
            $cleanPath = ltrim($relativeStoragePath, '/');
            if ($cleanPath === '') {
                return;
            }

            $publicStorageRoot = public_path('storage');
            if (is_link($publicStorageRoot) || ! is_dir($publicStorageRoot)) {
                return;
            }

            $realPublic = realpath($publicStorageRoot);
            $realStorage = realpath(storage_path('app/public'));
            if ($realPublic === false || $realPublic === $realStorage) {
                return;
            }

            $sourcePath = Storage::disk('public')->path($cleanPath);
            if (! is_file($sourcePath)) {
                return;
            }

            $targetPath = $publicStorageRoot.'/'.$cleanPath;
            if (realpath(dirname($targetPath)) === realpath(dirname($sourcePath))) {
                return;
            }

            File::ensureDirectoryExists(dirname($targetPath), 0755, true);
            @File::copy($sourcePath, $targetPath);
        } catch (\Throwable) {
            // Abaikan error mirror: berkas utama sudah tersimpan di Storage::disk('public')
            // dan dapat diakses lewat symlink atau fallback route /storage/{path}.
        }
    }

    /**
     * Hapus berkas dari Storage::disk('public') dan dari public/storage bila direktori fisik terpisah.
     */
    public static function delete(?string $relativeStoragePath): void
    {
        if (empty($relativeStoragePath)) {
            return;
        }

        $cleanPath = ltrim(str_replace('storage/', '', $relativeStoragePath), '/');
        if ($cleanPath === '') {
            return;
        }

        try {
            Storage::disk('public')->delete($cleanPath);
        } catch (\Throwable) {
            // Ignore storage delete error
        }

        try {
            $publicStorageRoot = public_path('storage');
            if (! is_link($publicStorageRoot) && is_dir($publicStorageRoot)) {
                $publicPath = $publicStorageRoot.'/'.$cleanPath;
                if (File::exists($publicPath)) {
                    @File::delete($publicPath);
                }
            }
        } catch (\Throwable) {
            // Ignore public mirror delete error
        }
    }
}
