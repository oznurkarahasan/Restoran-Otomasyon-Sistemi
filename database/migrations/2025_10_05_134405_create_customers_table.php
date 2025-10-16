<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            // Zorunlu alanlar
            $table->string('name');

            // E-posta zorunlu ve benzersiz
            $table->string('email')->unique();

            // Telefon opsiyonel; varsa benzersiz olsun
            $table->string('phone')->nullable()->unique();

            // E-posta doğrulama zamanı (opsiyonel)
            $table->timestamp('email_verified_at')->nullable();

            // Parola + hatırla token’ı
            $table->string('password');
            $table->rememberToken();

            // Zaman damgaları
            $table->timestamps();

            // (İsteğe bağlı) ek index örnekleri:
            // $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
