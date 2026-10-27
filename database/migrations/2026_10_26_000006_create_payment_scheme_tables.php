<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('scheme_type')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'project_id']);
        });

        Schema::create('payment_scheme_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_scheme_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sequence_number');
            $table->string('calculation_type');
            $table->decimal('percentage', 8, 4)->nullable();
            $table->decimal('fixed_amount', 15, 2)->nullable();
            $table->unsignedInteger('due_days')->nullable();
            $table->foreignId('construction_milestone_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('tax_rate', 8, 4)->default(0);
            $table->timestamps();
            $table->unique(['payment_scheme_id', 'sequence_number'], 'psm_scheme_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_scheme_milestones');
        Schema::dropIfExists('payment_schemes');
    }
};