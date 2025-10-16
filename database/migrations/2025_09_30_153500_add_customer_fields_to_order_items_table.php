<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'customer_uuid')) {
                // NOTE: Keep nullable for SQLite add-column compatibility. Enforce NOT NULL at app level.
                $table->string('customer_uuid', 36)->nullable()->after('order_id');
            }
            if (!Schema::hasColumn('order_items', 'guest_name')) {
                $table->string('guest_name', 100)->nullable()->after('customer_uuid');
            }
        });

        // Indexes (wrapped to avoid DBAL requirement / duplicate index errors)
        Schema::table('order_items', function (Blueprint $table) {
            try { $table->index('customer_uuid'); } catch (\Throwable $e) {}
            try { $table->index(['order_id', 'customer_uuid']); } catch (\Throwable $e) {}
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'guest_name')) {
                $table->dropColumn('guest_name');
            }
            if (Schema::hasColumn('order_items', 'customer_uuid')) {
                // Drop related indexes if exist
                try { $table->dropIndex(['customer_uuid']); } catch (\Throwable $e) {}
                try { $table->dropIndex(['order_id', 'customer_uuid']); } catch (\Throwable $e) {}
                $table->dropColumn('customer_uuid');
            }
        });
    }
};
