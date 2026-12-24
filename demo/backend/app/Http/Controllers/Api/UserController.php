<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::with('role')->paginate(10));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $roleId = $data['role_id'] ?? null;
        unset($data['role_id']);

        $user = new User($data);

        if ($roleId) {
            $user->forceFill(['role_id' => $roleId]);
        }

        $user->save();

        return (new UserResource($user->load('role')))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('role'));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();
        $roleId = $data['role_id'] ?? null;
        unset($data['role_id']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->fill($data);

        if ($roleId) {
            $user->forceFill(['role_id' => $roleId]);
        }

        $user->save();

        return new UserResource($user->load('role'));
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json(['message' => 'User berhasil dihapus'], 200);
    }
}
