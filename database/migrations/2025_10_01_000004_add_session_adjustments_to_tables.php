<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            if (!Schema::hasColumn('tables', 'session_tip')) {
                $table->decimal('session_tip', 10, 2)->default(0)->after('last_closed_at');
            }
            if (!Schema::hasColumn('tables', 'session_discount')) {
                $table->decimal('session_discount', 10, 2)->default(0)->after('session_tip');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            if (Schema::hasColumn('tables', 'session_tip')) {
                $table->dropColumn('session_tip');
            }
            if (Schema::hasColumn('tables', 'session_discount')) {
                $table->dropColumn('session_discount');
            }
        });
    }
};
