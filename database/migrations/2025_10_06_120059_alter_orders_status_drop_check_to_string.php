<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('status_new', 20)->default('pending')->after('status');
            });
            DB::statement('UPDATE orders SET status_new = status');
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('status');
            });
            Schema::table('orders', function (Blueprint $table) {
                $table->renameColumn('status_new', 'status');
            });
        } else {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('status', 20)->default('pending')->change();
            });
        }
    }
    public function down(): void {}
};
