<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','waiter','cashier') NOT NULL DEFAULT 'waiter'");
        } elseif ($driver === 'pgsql') {
            // If role is an enum type, add value if not exists. Adjust type name if different.
            // This is safe if role is a text/varchar as it will simply fail gracefully if enum type isn't used.
            try {
                DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type t JOIN pg_enum e ON t.oid = e.enumtypid WHERE t.typname = 'user_role' AND e.enumlabel = 'cashier') THEN ALTER TYPE user_role ADD VALUE 'cashier'; END IF; END $$;");
            } catch (\Throwable $e) {
                // Ignore if not applicable
            }
        } else {
            // SQLite or other drivers: enum is stored as text; no change required
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','waiter') NOT NULL DEFAULT 'waiter'");
        } elseif ($driver === 'pgsql') {
            // PostgreSQL cannot easily drop enum values; leaving as-is is acceptable for down in dev.
        } else {
            // No-op for SQLite/others
        }
    }
};


