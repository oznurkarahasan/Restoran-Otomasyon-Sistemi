<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CashierUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kasa@info.com'],
            [
                'name' => 'Kasa Görevlisi',
                'password' => Hash::make('123456'),
                'role' => 'cashier',
            ]
        );
    }
}


