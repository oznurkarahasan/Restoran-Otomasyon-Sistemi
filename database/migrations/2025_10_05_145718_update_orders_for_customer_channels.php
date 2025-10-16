<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName(); // sqlite | mysql | ...

        // channel
        if (!Schema::hasColumn('orders', 'channel')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->enum('channel', ['dine_in', 'takeaway', 'delivery'])->default('dine_in');
            });
        }
        // NULL kalanları doldur (emniyet)
        DB::table('orders')->whereNull('channel')->update(['channel' => 'dine_in']);

        // customer_id
        if (!Schema::hasColumn('orders', 'customer_id')) {
            if ($driver === 'sqlite') {
                Schema::table('orders', function (Blueprint $table) {
                    $table->unsignedBigInteger('customer_id')->nullable()->index();
                });
            } else {
                Schema::table('orders', function (Blueprint $table) {
                    $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                });
            }
        }

        // delivery_address_id
        if (!Schema::hasColumn('orders', 'delivery_address_id')) {
            if ($driver === 'sqlite') {
                Schema::table('orders', function (Blueprint $table) {
                    $table->unsignedBigInteger('delivery_address_id')->nullable()->index();
                });
            } else {
                Schema::table('orders', function (Blueprint $table) {
                    $table->foreignId('delivery_address_id')->nullable()->constrained('customer_addresses')->nullOnDelete();
                });
            }
        }

        // payment_method
        if (!Schema::hasColumn('orders', 'payment_method')) {
            Schema::table('orders', function (Blueprint $table) {
                // online|kapida_kart|kapida_nakit|kasada ...
                $table->string('payment_method')->nullable();
            });
        }

        // is_paid
        if (!Schema::hasColumn('orders', 'is_paid')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('is_paid')->default(false);
            });
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // customer_id
        if (Schema::hasColumn('orders', 'customer_id')) {
            if ($driver === 'sqlite') {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropColumn('customer_id');
                });
            } else {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('customer_id');
                });
            }
        }

        // delivery_address_id
        if (Schema::hasColumn('orders', 'delivery_address_id')) {
            if ($driver === 'sqlite') {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropColumn('delivery_address_id');
                });
            } else {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('delivery_address_id');
                });
            }
        }

        // payment_method
        if (Schema::hasColumn('orders', 'payment_method')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }

        // is_paid
        if (Schema::hasColumn('orders', 'is_paid')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('is_paid');
            });
        }

        // channel
        if (Schema::hasColumn('orders', 'channel')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('channel');
            });
        }
    }
};
