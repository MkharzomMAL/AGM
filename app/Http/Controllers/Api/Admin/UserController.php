<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Store a new user created by an Admin.
     */
    public function store(Request $request)
    {
        // 1. Validate the incoming data
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => ['required', 'confirmed', Password::min(8)],
                'phone' => 'required|string|max:20|unique:user_profiles,phone',
                'role' => 'required|string|exists:roles,name',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        // 2. Use a database transaction
        try {
            $user = DB::transaction(function () use ($validatedData) {
                
                // 3. Create the core User
                $user = User::create([
                    'name' => $validatedData['name'],
                    'email' => $validatedData['email'],
                    'password' => Hash::make($validatedData['password']),
                ]);

                // 4. Create the UserProfile (with phone)
                $user->profile()->create([
                    'phone' => $validatedData['phone'],
                ]);

                // 5. Assign the specified role
                $user->assignRole($validatedData['role']);

                return $user;
            });

            // 6. Send the email verification link
            event(new Registered($user));

            // 7. Return the new user data
            return response()->json([
                'message' => 'User created successfully. A verification email has been sent.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->profile->phone,
                    'roles' => $user->getRoleNames(),
                ]
            ], 201); // 201 Created

        } catch (\Exception $e) {
            // Handle any database or other errors
            return response()->json([
                'message' => 'User creation failed. Please try again later.',
                'error' => $e->getMessage() // For debugging
            ], 500);
        }
    }
}
