<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts for local development only. Password for all: "password".
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('nemart.roles') as $roleName => $def) {
            $user = User::query()->updateOrCreate(
                ['email' => str_replace('_', '.', $roleName).'@nemart.test'],
                ['name' => $def['label'], 'password' => 'password'],
            );
            $user->forceFill(['is_staff' => true, 'is_active' => true, 'email_verified_at' => now()])->save();
            $user->roles()->syncWithPivotValues([Role::query()->where('name', $roleName)->value('id')], ['assigned_at' => now()]);
        }

        $customer = User::query()->updateOrCreate(
            // Payment gateways reject reserved TLDs like .test, so the demo customer uses example.com.
            ['email' => 'customer@example.com'],
            ['name' => 'Ada Okafor', 'phone' => '+2348012345678', 'password' => 'password'],
        );
        $customer->forceFill(['email_verified_at' => now()])->save();
        $customer->profile()->firstOrCreate([]);
        $customer->addresses()->firstOrCreate(['label' => 'Office'], [
            'recipient_name' => 'Ada Okafor', 'phone' => '+2348012345678',
            'line1' => '12 Admiralty Way', 'city' => 'Lekki', 'state' => 'Lagos', 'is_default' => true,
        ]);
    }
}
