<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\ClientProfile;
use App\Models\DriverProfile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
    /**
     * Handle a login request to the application.
     *
     * Authenticates based on 'role_type'
     * - 'client' or 'driver' login with 'phone'
     * - 'internal' logins with 'name'
     */
    public function login(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'login_field' => 'required|string',
                'password' => 'required|string',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        $user = User::where('phone', $validatedData['login_field'])->first();

        if (!$user || !Hash::check($validatedData['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        // Create secure cookie
        $cookie = cookie(
            'auth_token',
            $token,
            60 * 24,
            '/',
            null,
            true,
            true,
            false,
            'Strict'
        );

        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Your email is not verified.',
                'data' => [
                    'email_not_verified' => true
                ]
            ], 403)->cookie($cookie);
        }

        return response()->json([
            'message' => 'Login successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames(),
                    // 'token_for_testing' => $token
                ],
            ],
        ])->cookie($cookie);
    }

    /**
     * Handle a logout request to the application.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        $cookie = cookie()->forget('auth_token');

        return response()->json([
            'message' => 'Successfully logged out'
        ])->withCookie($cookie);
    }

}
