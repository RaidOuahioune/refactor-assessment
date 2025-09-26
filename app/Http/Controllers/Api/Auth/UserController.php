<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Token\DeleteUserTokenAction;
use App\Actions\Token\GetUserTokensAction;
use App\Actions\User\ChangeUserPasswordAction;
use App\Actions\User\DeleteUserAccountAction;
use App\Actions\User\UpdateUserProfileAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ChangePasswordRequest;
use App\Http\Requests\User\DeleteAccountRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\Auth\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function update(UpdateProfileRequest $request, UpdateUserProfileAction $action): JsonResponse
    {
        $data = array_filter($request->validated());
        $result = $action($request, $data);

        return response()->json([
            'message' => $result['message'],
            'user' => new UserResource($result['user']),
        ]);
    }

    public function changePassword(ChangePasswordRequest $request, ChangeUserPasswordAction $action): JsonResponse
    {
        $result = $action($request, $request->validated());

        return response()->json($result);
    }

    public function destroy(DeleteAccountRequest $request, DeleteUserAccountAction $action): JsonResponse
    {
        $result = $action($request, $request->validated());

        return response()->json($result);
    }

    public function tokens(Request $request, GetUserTokensAction $action): JsonResponse
    {
        $result = $action($request);

        return response()->json($result);
    }

    public function deleteToken(Request $request, string $tokenId, DeleteUserTokenAction $action): JsonResponse
    {
        $result = $action($request, $tokenId);

        if (isset($result['status']) && $result['status'] === 404) {
            return response()->json(['message' => $result['message']], 404);
        }

        return response()->json($result);
    }
}
