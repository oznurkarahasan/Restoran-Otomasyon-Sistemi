<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('PRAGMA foreign_keys=OFF');

        // Recreate users with full schema including last_activity, is_online and cashier in CHECK
        DB::statement('DROP TABLE IF EXISTS users_temp');
        DB::statement(<<<SQL
CREATE TABLE users_temp (
    id integer primary key autoincrement not null,
    name varchar(255) not null,
    email varchar(255) not null unique,
    email_verified_at datetime null,
    password varchar(255) not null,
    remember_token varchar(100) null,
    last_activity datetime null,
    is_online integer not null default 0,
    role varchar(255) not null CHECK(role in ('admin','waiter','cashier')) default 'waiter',
    created_at datetime null,
    updated_at datetime null
);
SQL);

        // Determine existing columns in current users table
        $columns = DB::select("PRAGMA table_info('users')");
        $existing = collect($columns)->pluck('name')->all();

        $selectLastActivity = in_array('last_activity', $existing) ? 'last_activity' : 'NULL as last_activity';
        $selectIsOnline = in_array('is_online', $existing) ? 'COALESCE(is_online, 0)' : '0 as is_online';

        DB::statement("INSERT INTO users_temp (id, name, email, email_verified_at, password, remember_token, last_activity, is_online, role, created_at, updated_at)
                       SELECT id, name, email, email_verified_at, password, remember_token,
                              $selectLastActivity, $selectIsOnline, role, created_at, updated_at
                       FROM users");

        DB::statement('DROP TABLE users');
        DB::statement('ALTER TABLE users_temp RENAME TO users');

        // Recreate indexes
        DB::statement('CREATE INDEX users_last_activity_index ON users(last_activity)');
        DB::statement('CREATE INDEX users_is_online_index ON users(is_online)');

        DB::statement('PRAGMA foreign_keys=ON');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        // No-op: we won't attempt to drop columns in SQLite in down.
        DB::statement('DROP TABLE IF EXISTS users_temp');
    }
};


