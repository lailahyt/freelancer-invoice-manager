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
        Schema::table('users', function (Blueprint $table) {
            $table->string('business_name')->nullable();
            $table->text('business_address')->nullable();
            $table->string('logo_path')->nullable();
            $table->text('payment_notes')->nullable();
            $table->unsignedInteger('next_invoice_number')->default(1);
            $table->boolean('is_demo')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'business_name',
                'business_address',
                'logo_path',
                'payment_notes',
                'next_invoice_number',
                'is_demo',
            ]);
        });
    }
};
