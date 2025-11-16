<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    /**
     * Handle a registration request for a new Client.
     */
    public function registerClient(Request $request)
    {
        // 1. Validate the incoming data
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
                'phone' => 'required|string|max:20|unique:client_profiles,phone',
                'category_id' => 'required|integer|exists:client_categories,id',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        // 2. Use a database transaction to ensure all data is created or none is.
        try {
            $user = DB::transaction(function () use ($validatedData) {
                
                // 3. Create the core User
                $user = User::create([
                    'name' => $validatedData['name'],
                    'email' => $validatedData['email'],
                    'password' => Hash::make($validatedData['password']),
                ]);

                // 4. Create the ClientProfile (with category_id)
                $user->clientProfile()->create([
                    'category_id' => $validatedData['category_id'],
                    'phone' => $validatedData['phone'],
                ]);

                // 5. Assign the 'client' role (from Spatie)
                $user->assignRole('client');

                return $user;
            });

            // 6. Send the email verification link
            // This event is handled by Laravel automatically
            event(new Registered($user));

            // 7. Return a success response
            return response()->json([
                'message' => 'Registration successful. Please check your email to verify your account.'
            ], 201); // 201 Created

        } catch (\Exception $e) {
            // Handle any database or other errors
            return response()->json([
                'message' => 'Registration failed. Please try again later.',
                'error' => $e->getMessage() // Only in development
            ], 500);
        }
    }

    /**
     * Handle a registration request for a new Driver.
     */
    public function registerDriver(Request $request)
    {
        // 1. Validate incoming data
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
                'phone' => 'required|string|max:20|unique:users,phone',
                'license_front' => 'required|image|mimes:jpg,jpeg,png|max:2048',
                'license_back' => 'required|image|mimes:jpg,jpeg,png|max:2048',

                // Vehicle type
                'vehicles_type'  => 'required|in:car,motor,van,lorry',
                'vehicles_license_plate' => 'required|string|max:50',

                // Vehicle details
                'brand' => 'required|string|max:100',
                'model' => 'required|string|max:100',
                'year' => 'required|digits:4|integer|min:1990|max:' . date('Y'),
                'color' => 'required|string|max:50',
                'vehicle_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',

                // ID images
                'id_image_front' => 'required|image|mimes:jpg,jpeg,png|max:2048',
                'id_image_back'  => 'required|image|mimes:jpg,jpeg,png|max:2048',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        try {
            $user = DB::transaction(function () use ($validatedData, $request) {

                /** -------------------------------------------
                 *  File Upload Handling
                 * -------------------------------------------*/

                $vehicleImagePath = $request->hasFile('vehicle_image')
                    ? $request->file('vehicle_image')->store('drivers/vehicles', 'public')
                    : null;

                $idFrontPath = $request->file('id_image_front')->store('drivers/id', 'public');
                $idBackPath = $request->file('id_image_back')->store('drivers/id', 'public');
                $licenseFrontPath = $request->file('license_front')->store('drivers/id', 'public');
                $licenseBackPath = $request->file('license_back')->store('drivers/id', 'public');
                /** -------------------------------------------
                 *  Create User
                 * -------------------------------------------*/
                $user = User::create([
                    'name' => $validatedData['name'],
                    'email' => $validatedData['email'],
                    'password' => Hash::make($validatedData['password']),
                    'phone' => $validatedData['phone'],
                ]);

                /** -------------------------------------------
                 *  Create Vehicle
                 * -------------------------------------------*/
                $vehicle = Vehicle::create([
                    'type' => $validatedData['vehicles_type'],
                    'license_plate' => $validatedData['vehicles_license_plate'],
                    'brand' => $validatedData['brand'],
                    'model' => $validatedData['model'],
                    'year' => $validatedData['year'],
                    'color' => $validatedData['color'],
                    'vehicle_image' => $vehicleImagePath,
                ]);

                /** -------------------------------------------
                 *  Create Driver Profile
                 * -------------------------------------------*/
                $user->driverProfile()->create([
                    'vehicle_id' => $vehicle->id,

                    'id_image_front' => $idFrontPath,
                    'id_image_back' => $idBackPath,
                    'license_front' => $licenseFrontPath,
                    'license_back' => $licenseBackPath
                ]);

                // Assign role
                $user->assignRole('driver');

                return $user;
            });

            // 3. Send verification email
            event(new Registered($user));

            // 4. Load relationships for response
            $user->load([
                'driverProfile',
                'driverProfile.vehicle' // nested relationship
            ]);

            // 5. Response
            return response()->json([
                'message' => 'Driver registration successful. Please verify your email.',
                'data' => $user
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Registration failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



}
