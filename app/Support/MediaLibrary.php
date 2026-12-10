<?php

namespace App\Support;

use App\Models\ContentRevision;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaLibrary
{
    public function upload(User $actor, UploadedFile $file, string $alt): MediaAsset
    {
        Gate::forUser($actor->refresh())->authorize('create', MediaAsset::class);
        validator(['file' => $file, 'alt' => $alt], ['file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'], 'alt' => ['required', 'string', 'max:300']])->validate();
        $ext = strtolower($file->getClientOriginalExtension());
        $info = @getimagesize($file->getRealPath());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 10000000 || max($info[0], $info[1]) > 6000) {
            throw ValidationException::withMessages(['file' => 'Use a valid JPEG, PNG or WebP image, up to 8 MB and 10 million pixels.']);
        }
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $image) {
            throw ValidationException::withMessages(['file' => 'The image could not be decoded.']);
        }
        try {
            $scale = min(1, 2400 / max($info[0], $info[1]));
            $width = max(1, (int) round($info[0] * $scale));
            $height = max(1, (int) round($info[1] * $scale));
            $canvas = imagecreatetruecolor($width, $height);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
            ob_start();
            $ok = imagewebp($canvas, null, 85);
            $bytes = ob_get_clean();
            imagedestroy($canvas);
            if (! $ok || ! $bytes) {
                throw ValidationException::withMessages(['file' => 'The image could not be processed.']);
            }
        } finally {
            imagedestroy($image);
        }
        $uuid = (string) Str::uuid();
        $path = 'managed-media/'.$uuid.'.webp';
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw ValidationException::withMessages(['file' => 'The image could not be saved. Check private storage and available space.']);
        }
        try {
            $asset = MediaAsset::create(['uuid' => $uuid, 'name' => mb_substr(basename($file->getClientOriginalName()), 0, 180), 'alt' => $alt, 'path' => $path, 'width' => $width, 'height' => $height, 'bytes' => strlen($bytes), 'uploaded_by' => $actor->id]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        AdminAudit::record('media.uploaded', $actor, null, ['media_id' => $asset->id]);

        return $asset;
    }

    public static function references(array $data): array
    {
        $ids = [];
        array_walk_recursive($data, function ($value) use (&$ids): void {
            if (is_string($value) && preg_match('/^media:([a-f0-9-]{36})$/D', $value, $m)) {
                $ids[] = $m[1];
            }
        });

        return array_values(array_unique($ids));
    }

    public function sync(Model $record, array $data, string $scope): void
    {
        $type = $record instanceof ContentRevision ? 'revision' : ContentManager::kind($record);
        $ids = self::references($data);
        $assets = MediaAsset::whereIn('uuid', $ids)->orderBy('id')->lockForUpdate()->get();
        if ($assets->count() !== count($ids)) {
            throw ValidationException::withMessages(['gallery' => 'One of the selected images is unavailable.']);
        }
        DB::table('media_usages')->where(['content_type' => $type, 'content_id' => $record->id, 'scope' => $scope])->delete();
        foreach ($assets as $asset) {
            DB::table('media_usages')->insert(['media_asset_id' => $asset->id, 'content_type' => $type, 'content_id' => $record->id, 'scope' => $scope]);
        }
    }

    public static function isPublic(MediaAsset $asset): bool
    {
        foreach (DB::table('media_usages')->where('media_asset_id', $asset->id)->where('scope', 'published')->get() as $usage) {
            $class = ContentManager::TYPES[$usage->content_type] ?? null;
            if ($class && $class::published()->whereKey($usage->content_id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function trash(User $actor, MediaAsset $asset): void
    {
        Gate::forUser($actor->refresh())->authorize('delete', $asset);
        DB::transaction(function () use ($actor, $asset): void {
            $asset = MediaAsset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            if (DB::table('media_usages')->where('media_asset_id', $asset->id)->exists()) {
                throw ValidationException::withMessages(['media' => 'This image is used by content or revision history. Replace its uses before removing it.']);
            }$asset->delete();
            AdminAudit::record('media.trashed', $actor, null, ['media_id' => $asset->id]);
        });
    }

    public function restore(User $actor, MediaAsset $asset): void
    {
        Gate::forUser($actor->refresh())->authorize('restore', $asset);
        $asset->restore();
        AdminAudit::record('media.restored', $actor, null, ['media_id' => $asset->id]);
    }

    public static function validReference(?string $value): bool
    {
        if (! $value) {
            return true;
        }
        if (preg_match('/^media:([a-f0-9-]{36})$/D', $value, $m)) {
            return MediaAsset::where('uuid', $m[1])->exists();
        }
        if (preg_match('/^photo-[a-zA-Z0-9-]+$/D', $value)) {
            return true;
        }
        if (preg_match('#^images/[a-zA-Z0-9/_\.-]+\.(jpg|jpeg|png|webp)$#D', $value) && ! str_contains($value, '..')) {
            return is_file(public_path($value));
        }

        return false;
    }
}
