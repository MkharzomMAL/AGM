<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Define All Permissions
        // We group them by model/resource for clarity
        $permissions = [
            'User Management' => [
                'view users',
                'create users',
                'update users',
                'delete users',
            ],
            'Role & Permission Management' => [
                'view roles',
                'create roles',
                'update roles',
                'delete roles',
                'assign permissions',
            ],
            'Shipment Management' => [
                'view shipments',        // View a list (scoped by policy)
                'create shipments',      // Client creates, Admin can too
                'update shipments',      // Admin edits, Client can cancel
                'delete shipments',      // Admin only
                'assign shipments',      // Admin assigns driver
                'update shipment status',// Admin & Driver
                'track shipments',       // All roles (scoped by policy)
            ],
            'Client & Category Management' => [
                'view clients',
                'update clients',
                'delete clients',
                'view categories',
                'create categories',
                'update categories',
                'delete categories',
            ],
            'Driver & Vehicle Management' => [
                'view drivers',
                'update drivers',       // e.g., Admin approves a driver
                'delete drivers',
                'toggle driver status', // Driver toggles their own, Admin can too
                'view vehicles',
                'create vehicles',
                'update vehicles',
                'delete vehicles',
            ],
            'Profile Management' => [
                'view own profile',
                'update own profile',
            ],
            'System & Reports' => [
                'view reports',
                'update settings',
            ],
        ];

        // 2. Create Permissions
        foreach ($permissions as $group => $perms) {
            foreach ($perms as $permission) {
                Permission::firstOrCreate(['name' => $permission]);
            }
        }

        // 3. Create Roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $clientRole = Role::firstOrCreate(['name' => 'client']);
        $driverRole = Role::firstOrCreate(['name' => 'driver']);

        // 4. Assign Permissions to Roles

        // CLIENT Role Permissions
        $clientRole->givePermissionTo([
            'view own profile',
            'update own profile',
            'create shipments',
            'view shipments',
            'update shipments', // Policy should limit this to 'cancel' or 'edit before pickup'
            'track shipments',
        ]);

        // DRIVER Role Permissions
        $driverRole->givePermissionTo([
            'view own profile',
            'update own profile',
            'toggle driver status',
            'view shipments',        // Policy will scope this to *assigned* shipments
            'update shipment status',
            'track shipments',
        ]);

        // ADMIN Role Permissions
        // The admin gets all permissions
        $adminRole->givePermissionTo(Permission::all());
    }
}
