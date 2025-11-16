<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password as PasswordRules;
use App\Models\User;

class ForgotPasswordController extends Controller
{
    /**
     * Handle a "forgot password" request (Step 1).
     * Sends a reset link to the user's email.
     */
    public function sendResetLink(Request $request)
    {
        // 1. Validate the email
        try {
            $request->validate(['email' => 'required|email|exists:users,email']);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        // 2. Send the reset link
        $status = Password::sendResetLink($request->only('email'));

        // 3. Check the status and return a response
        if ($status == Password::RESET_LINK_SENT) {
            return response()->json([
                'message' => 'Password reset link sent to your email.'
            ], 200);
        }

        // 'Password::INVALID_USER' is the main failure case here
        return response()->json([
            'message' => 'Unable to send reset link. User not found.'
        ], 404);
    }

    /**
     * Handle a "reset password" request (Step 2).
     * Resets the user's password using the token.
     */
    public function resetPassword(Request $request)
    {
        // 1. Validate all inputs
        try {
            $request->validate([
                'token' => 'required|string',
                'email' => 'required|email|exists:users,email',
                'password' => ['required', 'confirmed', PasswordRules::min(8)->mixedCase()->numbers()],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        // 2. Attempt to reset the password
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, $password) {
                // This callback function updates the user's password
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->save();
                
                // You could also delete all their old tokens here
                // $user->tokens()->delete(); 
            }
        );

        // 3. Check the status and return a response
        if ($status == Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Password has been reset successfully.'
            ], 200);
        }

        // 'Password::INVALID_TOKEN' is the main failure case
        return response()->json([
            'message' => 'Invalid or expired password reset token.'
        ], 422);
    }
}
