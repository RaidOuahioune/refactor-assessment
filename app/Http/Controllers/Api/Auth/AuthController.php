<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\LoginUserAction;
use App\Actions\Auth\LogoutAllUserAction;
use App\Actions\Auth\LogoutUserAction;
use App\Actions\Auth\RegisterUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        $result = $action($request->validated());

        return response()->json($result, 201);
    }

    public function login(LoginRequest $request, LoginUserAction $action): JsonResponse
    {
        $result = $action($request->validated());

        return response()->json($result);
    }

    public function logout(Request $request, LogoutUserAction $action): JsonResponse
    {
        $result = $action($request);

        return response()->json($result);
    }

    public function logoutAll(Request $request, LogoutAllUserAction $action): JsonResponse
    {
        $result = $action($request);

        return response()->json($result);
    }
}
