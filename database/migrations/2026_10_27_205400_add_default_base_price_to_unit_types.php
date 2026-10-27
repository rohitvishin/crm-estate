<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_types', function (Blueprint $table): void {
            $table->decimal('default_base_price', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('unit_types', function (Blueprint $table): void {
            $table->dropColumn('default_base_price');
        });
    }
};
