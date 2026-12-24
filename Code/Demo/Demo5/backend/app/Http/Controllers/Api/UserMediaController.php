<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserMediaController extends Controller
{
    public function index(User $user): AnonymousResourceCollection
    {
        $this->ensureOwnerOrAdmin($user);

        return MediaResource::collection($user->media()->with('users')->paginate(10));
    }

    public function attach(User $user, Media $media): JsonResponse
    {
        $this->ensureOwnerOrAdmin($user);

        if ($user->media()->where('media_id', $media->id)->exists()) {
            return response()->json(['message' => 'Media sudah ada di koleksi user'], 409);
        }

        $user->media()->attach($media->id);

        return response()->json(['message' => 'Media berhasil ditambahkan ke koleksi user'], 201);
    }

    public function detach(User $user, Media $media): JsonResponse
    {
        $this->ensureOwnerOrAdmin($user);

        $user->media()->detach($media->id);

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi user'], 200);
    }

    private function ensureOwnerOrAdmin(User $user): void
    {
        $authUser = auth('api')->user();

        if ($authUser?->isAdmin()) {
            return;
        }

        abort_if($authUser?->id !== $user->id, 403, 'Forbidden');
    }
}
