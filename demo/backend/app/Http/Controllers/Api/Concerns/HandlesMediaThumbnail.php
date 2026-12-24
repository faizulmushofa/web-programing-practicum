<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait HandlesMediaThumbnail
{
    private function mediaDisk(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    /**
     * Ekstrak data tervalidasi; jika ada file thumbnail, simpan ke disk media
     * (default 'public', atau 's3' untuk Supabase Storage) dan tulis path-nya ke url_image.
     *
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function extractMediaDataWithThumbnail(FormRequest $request): array
    {
        $data = Arr::except($request->validated(), ['thumbnail']);
        $storedPath = null;

        if ($request->hasFile('thumbnail')) {
            $storedPath = $request->file('thumbnail')->store('thumbnails', $this->mediaDisk());
            $data['url_image'] = $storedPath;
        }

        return [$data, $storedPath];
    }

    private function deleteLocalThumbnail(?string $urlOrPath): void
    {
        if (! $urlOrPath || Str::startsWith($urlOrPath, ['http://', 'https://'])) {
            return;
        }

        Storage::disk($this->mediaDisk())->delete($urlOrPath);
    }
}
