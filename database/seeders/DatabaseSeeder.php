<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.      php artisan db:seed
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Garson',
            'email' => 'waiter@info.com',
        ]);
        $this->call([
            AdminUserSeeder::class,
            CashierUserSeeder::class,
        ]);
        // Kitchen hesabı
\App\Models\User::updateOrCreate(
    ['email' => 'kitchen@info.com'],
    [
        'name'     => 'Kitchen',
        'password' => '123456',   // düz string; cast hashleyecek
        'role'     => 'kitchen',
    ]
);
    }
}
