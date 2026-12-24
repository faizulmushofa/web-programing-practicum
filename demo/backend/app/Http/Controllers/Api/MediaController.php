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

class MediaController extends Controller
{
    use HandlesMediaThumbnail;

    public function index(): AnonymousResourceCollection
    {
        return MediaResource::collection(Media::latest('id')->paginate(10));
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        [$data, $storedPath] = $this->extractMediaDataWithThumbnail($request);

        try {
            $media = Media::create($data);
        } catch (Throwable $exception) {
            $this->deleteLocalThumbnail($storedPath);

            throw $exception;
        }

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('users'));
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $oldCover = $media->url_image;
        [$data, $newPath] = $this->extractMediaDataWithThumbnail($request);

        try {
            $media->update($data);
        } catch (Throwable $exception) {
            $this->deleteLocalThumbnail($newPath);

            throw $exception;
        }

        if ($newPath || (array_key_exists('url_image', $data) && $data['url_image'] !== $oldCover)) {
            $this->deleteLocalThumbnail($oldCover);
        }

        return new MediaResource($media);
    }

    public function destroy(Media $media): JsonResponse
    {
        $cover = $media->url_image;
        $media->delete();
        $this->deleteLocalThumbnail($cover);

        return response()->json(['message' => 'Media berhasil dihapus'], 200);
    }
}
