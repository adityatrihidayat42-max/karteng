<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('KARTENG_ADMIN_EMAIL');
        $password = env('KARTENG_ADMIN_PASSWORD');

        if (! $email) {
            return;
        }

        $role = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            if (! $password) {
                throw new \RuntimeException('KARTENG_ADMIN_PASSWORD is required to create the initial admin.');
            }

            $user->name = 'Administrator';
            $user->password = Hash::make($password);
            $user->status = 'active';
            $user->save();
        } else {
            $user->status = 'active';
            if (! $user->name) {
                $user->name = 'Administrator';
            }

            // Allow a configured recovery password to replace an old/unknown hash.
            if ($password && ! Hash::check($password, $user->password)) {
                $user->password = Hash::make($password);
            }

            $user->save();
        }

        $user->syncRoles([$role]);
    }
}
