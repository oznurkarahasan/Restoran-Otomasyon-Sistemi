<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return; // Only needed for SQLite where enum is simulated via CHECK
        }

        DB::statement('PRAGMA foreign_keys=OFF');

        // Create a new users_temp table with updated CHECK for role including cashier
        DB::statement(<<<SQL
CREATE TABLE users_temp (
    id integer primary key autoincrement not null,
    name varchar(255) not null,
    email varchar(255) not null unique,
    email_verified_at datetime null,
    password varchar(255) not null,
    remember_token varchar(100) null,
    role varchar(255) not null CHECK(role in ('admin','waiter','cashier')) default 'waiter',
    created_at datetime null,
    updated_at datetime null
);
SQL);

        // Copy data
        DB::statement('INSERT INTO users_temp (id, name, email, email_verified_at, password, remember_token, role, created_at, updated_at)
                       SELECT id, name, email, email_verified_at, password, remember_token, role, created_at, updated_at FROM users');

        // Drop old table and rename new one
        DB::statement('DROP TABLE users');
        DB::statement('ALTER TABLE users_temp RENAME TO users');

        DB::statement('PRAGMA foreign_keys=ON');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('PRAGMA foreign_keys=OFF');

        // Recreate original CHECK without cashier
        DB::statement(<<<SQL
CREATE TABLE users_temp (
    id integer primary key autoincrement not null,
    name varchar(255) not null,
    email varchar(255) not null unique,
    email_verified_at datetime null,
    password varchar(255) not null,
    remember_token varchar(100) null,
    role varchar(255) not null CHECK(role in ('admin','waiter')) default 'waiter',
    created_at datetime null,
    updated_at datetime null
);
SQL);

        // Copy only rows that conform (map any cashier back to waiter)
        DB::statement("INSERT INTO users_temp (id, name, email, email_verified_at, password, remember_token, role, created_at, updated_at)
                       SELECT id, name, email, email_verified_at, password, remember_token,
                              CASE WHEN role NOT IN ('admin','waiter') THEN 'waiter' ELSE role END,
                              created_at, updated_at FROM users");

        DB::statement('DROP TABLE users');
        DB::statement('ALTER TABLE users_temp RENAME TO users');

        DB::statement('PRAGMA foreign_keys=ON');
    }
};


