<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * All money columns are integer cents (USD 12.50 = 1250).
     * The database only stores "unpaid" and "paid"; "overdue" is computed when displayed.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // A client that still has invoices cannot be deleted.
            $table->foreignId('client_id')->constrained()->restrictOnDelete();

            $table->string('number');
            $table->date('issue_date');
            $table->date('due_date')->index();

            $table->enum('status', ['unpaid', 'paid'])->default('unpaid')->index();
            $table->timestamp('paid_at')->nullable();

            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);

            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total')->default(0);

            $table->text('notes')->nullable();

            // Copy of the client data at the time the invoice is saved.
            $table->string('bill_to_name');
            $table->string('bill_to_email')->nullable();
            $table->text('bill_to_address')->nullable();

            // Copy of the business profile at the time the invoice is saved.
            $table->string('from_name');
            $table->text('from_address')->nullable();
            $table->text('payment_notes')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
