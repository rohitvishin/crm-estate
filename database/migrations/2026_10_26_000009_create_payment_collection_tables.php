<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('payment_number');
            $table->date('payment_date')->index();
            $table->decimal('amount', 15, 2);
            $table->string('payment_mode')->index();
            $table->string('transaction_reference')->nullable()->index();
            $table->string('bank_name')->nullable();
            $table->string('cheque_number')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'payment_number']);
            $table->index(['organization_id', 'booking_id', 'status']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('demand_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_allocated', 15, 2);
            $table->timestamps();
            $table->unique(['payment_id', 'demand_id']);
            $table->index(['organization_id', 'demand_id']);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('gateway_name');
            $table->string('gateway_order_id')->nullable()->index();
            $table->string('gateway_transaction_id')->nullable()->unique();
            $table->string('gateway_status')->nullable()->index();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('adjustment_type');
            $table->decimal('amount', 15, 2);
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'payment_id']);
        });

        Schema::create('payment_reconciliation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('bank_reference')->nullable()->index();
            $table->date('statement_date')->nullable()->index();
            $table->string('reconciliation_status')->default('pending')->index();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_reconciliation_records');
        Schema::dropIfExists('payment_adjustments');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
    }
};