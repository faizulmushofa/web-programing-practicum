<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesMediaThumbnail;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;

class CreatorContentController extends Controller
{
    use HandlesMediaThumbnail;

    public function index(): AnonymousResourceCollection
    {
        $query = Media::query()->whereNotNull('user_id');

        if (!$this->isAdmin()) {
            $query->where('user_id', auth('api')->id());
        }

        return MediaResource::collection($query->latest()->paginate(10));
    }


    public function store(StoreMediaRequest $request): JsonResponse
    {
        [$data, $storedPath] = $this->extractMediaDataWithThumbnail($request);
        $data['user_id'] = auth('api')->id();

        try {
            $content = Media::create($data);
        } catch (Throwable $exception) {
            $this->deleteLocalThumbnail($storedPath);

            throw $exception;
        }

        return (new MediaResource($content))->response()->setStatusCode(201);
    }

    public function show(Media $content): MediaResource
    {
        $this->ensureOwner($content);

        return new MediaResource($content);
    }

    public function update(UpdateMediaRequest $request, Media $content): MediaResource
    {
        $this->ensureOwner($content);

        $oldCover = $content->url_image;
        [$data, $newPath] = $this->extractMediaDataWithThumbnail($request);

        try {
            $content->update($data);
        } catch (Throwable $exception) {
            $this->deleteLocalThumbnail($newPath);

            throw $exception;
        }

        if ($newPath || (array_key_exists('url_image', $data) && $data['url_image'] !== $oldCover)) {
            $this->deleteLocalThumbnail($oldCover);
        }

        return new MediaResource($content);
    }

    public function destroy(Media $content): JsonResponse
    {
        $this->ensureOwner($content);

        $cover = $content->url_image;
        $content->delete();
        $this->deleteLocalThumbnail($cover);

        return response()->json(['message' => 'Content deleted successfully']);
    }


    private function isAdmin(): bool
    {
        return auth('api')->user()?->isAdmin() ?? false;
    }


    private function ensureOwner(Media $content): void
    {
        abort_if($content->user_id === null, 404, 'Data tidak ditemukan');

        if ($this->isAdmin()) {
            return;
        }

        abort_if($content->user_id !== auth('api')->id(), 403, 'Forbidden');
    }
}
