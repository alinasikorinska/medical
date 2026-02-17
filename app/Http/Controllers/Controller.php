<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function avatarDisk(): string
    {
        return (string) config('filesystems.avatar_disk', 'public');
    }
}
