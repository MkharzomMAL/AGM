<?php
namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Verified;

class EmailVerificationController extends Controller
{
    // This handles the link clicked in the email
    public function verify(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        // --- Failure Case ---
        // Check if the hash is valid
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            // Redirect to the failure URL
            return redirect('http://43.216.133.194:3002/failed_verify');
        }

        // --- Success Cases ---
        if ($user->hasVerifiedEmail()) {
            // If already verified, redirect to success URL with a status message
            return redirect('http://43.216.133.194:3002/verify?status=already-verified');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        // On successful verification, redirect to the success URL
        return redirect('http://43.216.133.194:3002/verify?status=success');
    }

    // This allows a logged-in (but unverified) user to request a new link
    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.'], 400);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.'], 200);
    }
}
