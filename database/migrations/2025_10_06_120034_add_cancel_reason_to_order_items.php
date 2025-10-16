<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'cancel_reason')) {
                $table->string('cancel_reason', 250)->nullable()->after('status');
            }
        });
    }
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'cancel_reason')) {
                $table->dropColumn('cancel_reason');
            }
        });
    }
};
