<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_scheme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('booking_number');
            $table->date('booking_date');
            $table->string('booking_status')->default('pending')->index();
            $table->decimal('base_price', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('additional_charges', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('agreement_value', 15, 2)->default(0);
            $table->decimal('token_amount', 15, 2)->default(0);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'booking_number']);
            $table->index(['organization_id', 'booking_status']);
            $table->index(['organization_id', 'unit_id', 'booking_status']);
        });

        Schema::create('booking_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('applicant_type')->default('co_applicant');
            $table->decimal('ownership_percentage', 8, 4)->nullable();
            $table->timestamps();
            $table->unique(['booking_id', 'customer_id']);
        });

        Schema::create('booking_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('document_type');
            $table->string('document_name');
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'booking_id']);
        });

        Schema::create('booking_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->date('cancellation_date');
            $table->text('reason');
            $table->decimal('refund_amount', 15, 2)->default(0);
            $table->string('refund_status')->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('booking_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'booking_id']);
        });

        Schema::create('booking_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('charge_type');
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('tax_rate', 8, 4)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('booking_payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_scheme_milestone_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('installment_number');
            $table->string('description')->nullable();
            $table->string('calculation_type');
            $table->decimal('percentage', 8, 4)->nullable();
            $table->decimal('principal_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->date('due_date')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->timestamps();
            $table->unique(['booking_id', 'installment_number']);
            $table->index(['organization_id', 'booking_id', 'status'], 'booking_schedule_status_idx');
        });

        Schema::create('booking_milestone_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('construction_milestone_id')->constrained()->restrictOnDelete();
            $table->string('event_status')->default('pending')->index();
            $table->timestamp('triggered_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['booking_id', 'construction_milestone_id'], 'booking_milestone_once_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_milestone_events');
        Schema::dropIfExists('booking_payment_schedules');
        Schema::dropIfExists('booking_charges');
        Schema::dropIfExists('booking_status_history');
        Schema::dropIfExists('booking_cancellations');
        Schema::dropIfExists('booking_documents');
        Schema::dropIfExists('booking_applicants');
        Schema::dropIfExists('bookings');
    }
};