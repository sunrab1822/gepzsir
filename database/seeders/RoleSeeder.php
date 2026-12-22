<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $lead = Role::firstOrCreate(['name' => 'karbantartas-vezeto']);
        $mechanic = Role::firstOrCreate(['name' => 'karbantarto']);

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@gepzsir.local'],
            ['name' => 'Adminisztrátor', 'password' => 'password']
        );
        $adminUser->assignRole($admin);

        $leadUser = User::firstOrCreate(
            ['email' => 'vezeto@gepzsir.local'],
            ['name' => 'Karbantartás Vezető', 'password' => 'password']
        );
        $leadUser->assignRole($lead);

        $mechanicUser = User::firstOrCreate(
            ['email' => 'karbantarto@gepzsir.local'],
            ['name' => 'Karbantartó Béla', 'password' => 'password']
        );
        $mechanicUser->assignRole($mechanic);
    }
}
