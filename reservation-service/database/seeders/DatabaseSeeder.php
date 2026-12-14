<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin' => 'Admin Demo', 'staf' => 'Staf Demo'] as $role => $name) {
            User::firstOrCreate(['email' => $role.'@demo'], [
                'name' => $name,
                'role' => $role,
                'password' => 'Cotton-Demo-2026!',
            ]);
        }
    }
}
