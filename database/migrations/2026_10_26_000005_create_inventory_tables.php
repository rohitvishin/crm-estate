<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tower_id')->constrained()->cascadeOnDelete();
            $table->foreignId('floor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unit_number');
            $table->decimal('carpet_area', 12, 2)->nullable();
            $table->decimal('built_up_area', 12, 2)->nullable();
            $table->decimal('saleable_area', 12, 2)->nullable();
            $table->decimal('base_price', 15, 2)->default(0);
            $table->string('status')->default('available')->index();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'tower_id', 'unit_number']);
            $table->index(['organization_id', 'project_id', 'status']);
        });

        Schema::create('unit_pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_price', 15, 2);
            $table->decimal('floor_rise_charge', 15, 2)->default(0);
            $table->decimal('other_charges', 15, 2)->default(0);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['unit_id', 'effective_from', 'effective_until']);
        });

        Schema::create('parking_spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('parking_number');
            $table->string('parking_type')->nullable();
            $table->string('status')->default('available')->index();
            $table->timestamps();
            $table->unique(['project_id', 'parking_number']);
        });

        Schema::create('unit_amenities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('amenity_name');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['unit_id', 'amenity_name']);
        });

        Schema::create('unit_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'unit_id', 'created_at']);
        });

        Schema::create('unit_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('held_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('held_at')->useCurrent();
            $table->timestamp('expires_at')->nullable()->index();
            $table->string('status')->default('active')->index();
            $table->timestamps();
            $table->index(['organization_id', 'unit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_holds');
        Schema::dropIfExists('unit_status_history');
        Schema::dropIfExists('unit_amenities');
        Schema::dropIfExists('parking_spaces');
        Schema::dropIfExists('unit_pricing');
        Schema::dropIfExists('units');
    }
};