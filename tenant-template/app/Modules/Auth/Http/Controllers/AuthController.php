<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Lightweight health-check endpoint for Capacitor tenant host verification.
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'app' => config('app.name', 'M-Pesa SaaS'),
        ]);
    }

    /**
     * Authenticate user with email and password and issue a Sanctum token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::with(['role', 'branch'])
            ->where('email', $validated['email'])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $tokenName = $validated['device_name'] ?? 'spa-client';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    /**
     * Fast teller/staff authentication via 4-6 digit POS PIN.
     */
    public function pinLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required_without:email', 'nullable', 'uuid'],
            'email' => ['required_without:user_id', 'nullable', 'email'],
            'pos_pin' => ['required', 'digits_between:4,6'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $query = User::with(['role', 'branch']);

        if (!empty($validated['user_id'])) {
            $query->where('id', $validated['user_id']);
        } else {
            $query->where('email', $validated['email']);
        }

        $user = $query->first();

        if (!$user || empty($user->pos_pin) || !Hash::check((string) $validated['pos_pin'], (string) $user->pos_pin)) {
            return response()->json([
                'message' => 'Invalid POS PIN.',
            ], 401);
        }

        $tokenName = $validated['device_name'] ?? 'pos-pin-client';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    /**
     * Revoke the current Sanctum access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return the authenticated user with role and branch relationships loaded.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->load(['role', 'branch'])
        );
    }
}
