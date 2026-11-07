<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comment');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->date('next_follow_up')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_notes');
    }
};
