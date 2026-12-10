<?php

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use App\Support\MediaLibrary;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManagedMediaController extends Controller
{
    public function show(string $uuid): BinaryFileResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        abort_unless(MediaLibrary::isPublic($asset), 404);

        return $this->response($asset, false);
    }

    public function preview(string $uuid): BinaryFileResponse
    {
        $asset = MediaAsset::withTrashed()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('view', $asset);

        return $this->response($asset, true);
    }

    private function response(MediaAsset $asset, bool $private): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($asset->path), 404);

        return response()->file(Storage::disk('local')->path($asset->path), ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => $private ? 'no-store, private' : 'no-cache, must-revalidate']);
    }
}
