<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'is_tip')) {
                $table->boolean('is_tip')->default(false)->after('status');
            }
            if (!Schema::hasColumn('payments', 'ref_no')) {
                $table->string('ref_no')->nullable()->after('is_tip');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'ref_no')) {
                $table->dropColumn('ref_no');
            }
            if (Schema::hasColumn('payments', 'is_tip')) {
                $table->dropColumn('is_tip');
            }
        });
    }
};
