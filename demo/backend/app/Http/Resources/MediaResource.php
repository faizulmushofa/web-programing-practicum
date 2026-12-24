<?php

namespace App\Http\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'url_image' => $this->resolveUrlImage(),
            'rating' => $this->rating,
            'episodes' => $this->episodes,
            'status' => $this->status,
            'users' => UserResource::collection($this->whenLoaded('users')),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }

    private function resolveUrlImage(): ?string
    {
        if (! $this->url_image) {
            return null;
        }

        if (Str::startsWith($this->url_image, ['http://', 'https://'])) {
            return $this->url_image;
        }

        return Storage::disk((string) config('filesystems.media_disk', 'public'))->url($this->url_image);
    }
}
