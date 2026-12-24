<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait HandlesMediaThumbnail
{
    /**
     * Ekstrak data tervalidasi; jika ada file thumbnail, simpan ke disk public
     * dan tulis path-nya ke kolom url_image.
     *
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function extractMediaDataWithThumbnail(FormRequest $request): array
    {
        $data = Arr::except($request->validated(), ['thumbnail']);
        $storedPath = null;

        if ($request->hasFile('thumbnail')) {
            $storedPath = $request->file('thumbnail')->store('thumbnails', 'public');
            $data['url_image'] = $storedPath;
        }

        return [$data, $storedPath];
    }

    private function deleteLocalThumbnail(?string $urlOrPath): void
    {
        if (! $urlOrPath || Str::startsWith($urlOrPath, ['http://', 'https://'])) {
            return;
        }

        Storage::disk('public')->delete($urlOrPath);
    }
}

