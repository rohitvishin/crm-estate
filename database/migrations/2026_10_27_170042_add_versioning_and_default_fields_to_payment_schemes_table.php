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
        Schema::table('payment_schemes', function (Blueprint $table) {
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(
                ['organization_id', 'project_id', 'is_current', 'is_active'],
                'payment_schemes_current_scope_idx',
            );
            $table->index(
                ['organization_id', 'project_id', 'is_default'],
                'payment_schemes_default_scope_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_schemes', function (Blueprint $table) {
            $table->dropIndex('payment_schemes_current_scope_idx');
            $table->dropIndex('payment_schemes_default_scope_idx');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['is_default', 'version', 'is_current']);
        });
    }
};
