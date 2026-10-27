<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('country', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('rera_registration_date')->nullable();
            $table->date('construction_start_date')->nullable();
            $table->date('expected_completion_date')->nullable();
            $table->date('actual_completion_date')->nullable();
            $table->date('possession_start_date')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('cover_image_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('default_payment_scheme_id')->nullable()->constrained('payment_schemes')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['organization_id', 'project_type']);
            $table->index(['organization_id', 'city']);
        });

        Schema::table('towers', function (Blueprint $table): void {
            $table->text('description')->nullable();
        });

        Schema::table('floors', function (Blueprint $table): void {
            $table->string('status')->default('active')->index();
            $table->text('description')->nullable();
        });

        Schema::table('unit_types', function (Blueprint $table): void {
            $table->string('code', 50)->nullable();
            $table->string('property_type')->nullable();
            $table->decimal('default_carpet_area', 12, 2)->nullable();
            $table->decimal('default_built_up_area', 12, 2)->nullable();
            $table->decimal('default_saleable_area', 12, 2)->nullable();
            $table->string('status')->default('active')->index();
            $table->text('description')->nullable();
            $table->unique(['project_id', 'code']);
        });

        Schema::table('project_documents', function (Blueprint $table): void {
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->boolean('is_sensitive')->default(false);
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamp('updated_at')->nullable();
        });

        DB::table('projects')->whereNull('address_line_1')->whereNotNull('address')
            ->update(['address_line_1' => DB::raw('address')]);
        DB::table('projects')->whereNull('expected_completion_date')->whereNotNull('completion_date')
            ->update(['expected_completion_date' => DB::raw('completion_date')]);
    }

    public function down(): void
    {
        Schema::table('project_documents', function (Blueprint $table): void {
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['mime_type', 'file_size', 'is_sensitive', 'archived_at', 'updated_at']);
        });

        Schema::table('unit_types', function (Blueprint $table): void {
            $table->dropUnique(['project_id', 'code']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'code', 'property_type', 'default_carpet_area', 'default_built_up_area',
                'default_saleable_area', 'status', 'description',
            ]);
        });

        Schema::table('floors', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'description']);
        });

        Schema::table('towers', function (Blueprint $table): void {
            $table->dropColumn('description');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('default_payment_scheme_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropIndex(['organization_id', 'project_type']);
            $table->dropIndex(['organization_id', 'city']);
            $table->dropColumn([
                'address_line_1', 'address_line_2', 'country', 'latitude', 'longitude',
                'rera_registration_date', 'expected_completion_date', 'actual_completion_date',
                'construction_start_date', 'possession_start_date', 'contact_name', 'contact_email', 'contact_phone',
                'cover_image_path', 'notes',
            ]);
        });
    }
};
