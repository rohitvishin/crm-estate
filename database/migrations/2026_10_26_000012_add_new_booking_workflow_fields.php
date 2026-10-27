<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('send_demand_email')->default(false);
            $table->boolean('send_demand_mobile')->default(false);
        });

        Schema::create('channel_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('agent_name');
            $table->string('firm_name')->nullable();
            $table->string('contact_number')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('broker_rera_number')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'agent_name']);
            $table->unique(['organization_id', 'contact_number']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('channel_partner_id')->nullable()->after('payment_scheme_id')->constrained()->nullOnDelete();
            $table->string('funding_source')->nullable();
            $table->string('booking_purpose')->nullable();
            $table->text('payment_terms')->nullable();
            $table->boolean('is_registered')->default(false);
            $table->boolean('is_jodi_booking')->default(false);
            $table->foreignId('jodi_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('tds_amount', 15, 2)->default(0);
            $table->decimal('gst_amount', 15, 2)->default(0);
            $table->decimal('other_charges_gst', 15, 2)->default(0);
            $table->decimal('stamp_duty_percentage', 8, 4)->default(0);
            $table->decimal('stamp_duty_amount', 15, 2)->default(0);
            $table->decimal('display_agreement_value', 15, 2)->default(0);
            $table->string('idempotency_key', 64)->nullable();
            $table->unsignedBigInteger('active_unit_id')->nullable();
            $table->unsignedBigInteger('active_jodi_unit_id')->nullable();
            $table->unique(['organization_id', 'idempotency_key']);
            $table->unique('active_unit_id');
            $table->unique('active_jodi_unit_id');
        });

        Schema::create('booking_initial_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence_number');
            $table->string('payment_type');
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->unique(['booking_id', 'sequence_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_initial_payments');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['organization_id', 'idempotency_key']);
            $table->dropUnique(['active_unit_id']);
            $table->dropUnique(['active_jodi_unit_id']);
            $table->dropConstrainedForeignId('channel_partner_id');
            $table->dropConstrainedForeignId('jodi_unit_id');
            $table->dropColumn([
                'funding_source', 'booking_purpose', 'payment_terms', 'is_registered', 'is_jodi_booking',
                'tds_amount', 'gst_amount', 'other_charges_gst', 'stamp_duty_percentage',
                'stamp_duty_amount', 'display_agreement_value', 'idempotency_key', 'active_unit_id',
                'active_jodi_unit_id',
            ]);
        });

        Schema::dropIfExists('channel_partners');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['send_demand_email', 'send_demand_mobile']);
        });
    }
};