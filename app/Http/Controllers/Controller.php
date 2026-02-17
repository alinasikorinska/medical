<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    protected function avatarDisk(): string
    {
        return (string) config('filesystems.avatar_disk', 'public');
    }

    protected function storeAvatar(UploadedFile $file): array
    {
        try {
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $path = $file->storeAs('avatars', $filename, $this->avatarDisk());
            return ['path' => $path, 'error' => null];
        } catch (\Throwable $e) {
            return ['path' => null, 'error' => 'Profile picture could not be uploaded. Please try again later.'];
        }
    }

    protected function deleteAvatarIfExists(?string $path): void
    {
        if (!$path) {
            return;
        }

        try {
            $disk = Storage::disk($this->avatarDisk());
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        } catch (\Throwable $e) {
        }
    }
}
