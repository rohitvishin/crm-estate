<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->foreignId('tower_id')
                ->nullable()
                ->after('project_id')
                ->constrained('towers')
                ->nullOnDelete();

            $table->foreignId('unit_id')
                ->nullable()
                ->after('tower_id')
                ->constrained('units')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropConstrainedForeignId('tower_id');
        });
    }
};
