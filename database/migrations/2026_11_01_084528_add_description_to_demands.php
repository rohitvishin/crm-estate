<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->string('description')->nullable()->after('demand_number');
            $table->decimal('interest_amount', 15, 2)->default(0)->after('other_charges');
            $table->text('remarks')->nullable()->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->dropColumn(['description', 'interest_amount', 'remarks']);
        });
    }
};
