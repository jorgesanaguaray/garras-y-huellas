<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function __invoke(string $path)
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_\/.\-]+$/D', $path) && !str_contains($path, '..'), 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);
        abort_unless(in_array($disk->mimeType($path), ['image/jpeg','image/png','image/webp','image/gif','image/avif'], true), 404);
        return $disk->response($path, null, ['Cache-Control'=>'private, max-age=300', 'X-Content-Type-Options'=>'nosniff']);
    }
}
