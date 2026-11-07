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
        Schema::table('leads', function (Blueprint $table): void {
            $table->string('serial_number', 30)->nullable()->unique();
            $table->uuid('submission_token')->nullable()->unique();
            $table->boolean('is_walk_in')->default(false)->index();
            $table->string('normalized_phone', 25)->nullable();
            $table->date('visit_date')->nullable();
            $table->string('enquired_at', 100)->nullable();
            $table->string('residential_contact', 50)->nullable();
            $table->string('office_contact', 50)->nullable();
            $table->text('residential_address')->nullable();
            $table->text('office_address')->nullable();
            $table->string('location_preferred')->nullable();
            $table->string('interested_in', 100)->nullable();
            $table->string('reason_for_purchase', 100)->nullable();
            $table->foreignId('channel_partner_id')->nullable()->constrained('channel_partners')->nullOnDelete();
            $table->string('channel_partner_agent_name')->nullable();
            $table->string('channel_partner_firm_name')->nullable();
            $table->string('channel_partner_contact_number')->nullable();
            $table->string('channel_partner_email')->nullable();
            $table->text('channel_partner_address')->nullable();
            $table->string('channel_partner_rera_number')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['organization_id', 'normalized_phone']);
            $table->index(['organization_id', 'is_walk_in', 'visit_date']);
            $table->index(['organization_id', 'is_walk_in', 'created_at']);
        });

        DB::table('leads')->select(['id', 'phone'])->orderBy('id')->chunkById(500, function ($leads): void {
            foreach ($leads as $lead) {
                $normalizedPhone = preg_replace('/\D+/', '', (string) $lead->phone);
                DB::table('leads')->where('id', $lead->id)->update([
                    'normalized_phone' => $normalizedPhone !== '' ? $normalizedPhone : null,
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'is_walk_in', 'created_at']);
            $table->dropIndex(['organization_id', 'is_walk_in', 'visit_date']);
            $table->dropIndex(['organization_id', 'normalized_phone']);
            $table->dropIndex(['is_walk_in']);
            $table->dropUnique(['submission_token']);
            $table->dropUnique(['serial_number']);
            $table->dropConstrainedForeignId('converted_by');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('channel_partner_id');
            $table->dropColumn([
                'serial_number', 'submission_token', 'is_walk_in', 'normalized_phone', 'visit_date',
                'enquired_at', 'residential_contact', 'office_contact', 'residential_address', 'office_address',
                'location_preferred', 'interested_in', 'reason_for_purchase', 'channel_partner_agent_name',
                'channel_partner_firm_name', 'channel_partner_contact_number', 'channel_partner_email',
                'channel_partner_address', 'channel_partner_rera_number', 'deleted_at',
            ]);
        });
    }
};
