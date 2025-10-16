<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('cashier_id')->constrained('users')->onDelete('cascade');
            $table->string('cashier_name');

            // Finansal Veriler
            $table->decimal('total_sales', 10, 2)->default(0);
            $table->decimal('cash_total', 10, 2)->default(0);
            $table->decimal('total_discounts', 10, 2)->default(0);

            // JSON Veriler
            $table->json('payment_methods')->nullable(); // Ödeme türleri dağılımı
            $table->json('product_stats')->nullable(); // Ürün satış istatistikleri
            $table->json('report_data')->nullable(); // Tam rapor verisi

            // İstatistikler
            $table->integer('open_orders_count')->default(0);
            $table->integer('completed_orders_count')->default(0);
            $table->integer('cancelled_orders_count')->default(0);

            // Durum
            $table->enum('status', ['open', 'closed'])->default('closed');
            $table->timestamp('closed_at')->nullable();

            // Notlar
            $table->text('notes')->nullable();

            $table->timestamps();

            // Indexes
            $table->unique(['date', 'cashier_id']);
            $table->index('status');
        });

        // Siparişlere arşiv alanı ekle
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_archived')->default(false)->after('status');
            $table->index('is_archived');
        });

        // Ödeme türü için check constraint yoksa ekle
        if (!Schema::hasColumn('payments', 'payment_method')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->string('payment_method')->default('cash')->after('amount');
                $table->index('payment_method');
            });
        }

        // OrderItems'a indirim alanı ekle (yoksa)
        if (!Schema::hasColumn('order_items', 'discount_amount')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->decimal('discount_amount', 8, 2)->default(0)->after('price');
            });
        }

        // Orders'a indirim alanı ekle (yoksa)
        if (!Schema::hasColumn('orders', 'discount_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('discount_amount', 8, 2)->default(0)->after('total');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_reports');

        if (Schema::hasColumn('orders', 'is_archived')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('is_archived');
            });
        }

        if (Schema::hasColumn('payments', 'payment_method')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }

        if (Schema::hasColumn('order_items', 'discount_amount')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('discount_amount');
            });
        }

        if (Schema::hasColumn('orders', 'discount_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('discount_amount');
            });
        }
    }
};