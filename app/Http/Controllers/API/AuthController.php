<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\APIResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): APIResponse
    {
        $user  = User::create($request->validated());
        $token = $user->createToken('api-token')->plainTextToken;

        return api_success([
            'user'  => new UserResource($user),
            'token' => $token,
        ], 'User registered successfully', 201);
    }

    public function login(LoginRequest $request): APIResponse
    {
        if (!Auth::attempt($request->validated())) {
            return api_error('Invalid credentials', 401, errorCode: 'INVALID_CREDENTIALS');
        }

        $user  = Auth::user();
        $token = $user->createToken('api-token')->plainTextToken;

        return api_success([
            'user'  => new UserResource($user),
            'token' => $token,
        ], 'Logged in successfully');
    }

    public function logout(Request $request): APIResponse
    {
        /** @var \Laravel\Sanctum\PersonalAccessToken $token */
        $token = $request->user()->currentAccessToken();
        $token->delete();

        return api_success(null, 'Logged out successfully');
    }
}