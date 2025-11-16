<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\ClientProfile;
use App\Models\DriverProfile;
use App\Enums\ClientCategory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Use a database transaction to ensure data integrity
        DB::transaction(function () {

            // 1. Admin User (has no profile)
            User::create([
                'name' => 'Admin User',
                'email' => 'admin@trust.com',
                'phone' => '0911111111',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]);

            // 2. Driver User (with DriverProfile)
            $driverUser = User::create([
                'name' => 'Driver User',
                'email' => 'driver@trust.com',
                'phone' => '0922222222',
                'password' => Hash::make('password'),
                'role' => 'driver',
            ]);

            DriverProfile::create([
                'user_id' => $driverUser->id,
                'is_active' => true,
                'license_number' => 'SY-12345',
            ]);

            // 3. Client User (Store) (with ClientProfile)
            $clientUserStore = User::create([
                'name' => 'Client User (Store)',
                'email' => 'client@trust.com',
                'phone' => '0933333333',
                'password' => Hash::make('password'),
                'role' => 'client',
            ]);

            ClientProfile::create([
                'user_id' => $clientUserStore->id,
                // 'category' => ClientCategory::STORE,
                'store_name' => 'The Corner Shop',
            ]);

            // 4. Client User (Regular) (with ClientProfile)
            $clientUserRegular = User::create([
                'name' => 'Regular Client',
                'email' => 'regular@trust.com',
                'phone' => '0944444444',
                'password' => Hash::make('password'),
                'role' => 'client',
            ]);

            ClientProfile::create([
                'user_id' => $clientUserRegular->id,
                // 'category' => ClientCategory::REGULAR,
                'store_name' => null,
            ]);

        });
    }
}