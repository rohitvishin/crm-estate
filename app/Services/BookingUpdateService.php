<?php

namespace App\Services;

use App\Http\Requests\UpdateBookingRequest;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Support\SingleOrganization;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookingUpdateService
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly BookingPricingService $pricing,
    ) {}

    public function update(UpdateBookingRequest $request, int $bookingId): void
    {
        $user = $request->user();
        $organizationId = $this->organization->id();
        $data = $request->validated();
        $storedFiles = [];

        try {
            DB::transaction(function () use ($request, $user, $organizationId, $data, $bookingId, &$storedFiles): void {
                // Lock the booking row
                $booking = DB::table('bookings')
                    ->where('organization_id', $organizationId)
                    ->where('id', $bookingId)
                    ->lockForUpdate()
                    ->first();

                if (! $booking) {
                    throw ValidationException::withMessages(['booking' => 'Booking not found.']);
                }

                if (in_array($booking->booking_status, ['cancelled'], true)) {
                    throw ValidationException::withMessages(['booking' => 'Cancelled bookings cannot be edited.']);
                }

                // ── Update primary customer ──────────────────────────────
                $primary = $this->updateCustomer(
                    $organizationId,
                    (int) $booking->customer_id,
                    $data['owner'],
                    $request->file('owner', []),
                    $user->id,
                    $storedFiles,
                );

                // ── Update co-applicants ─────────────────────────────────
                $this->syncCoApplicants(
                    $organizationId,
                    $bookingId,
                    $data['additional_owners'] ?? [],
                    $request->allFiles()['additional_owners'] ?? [],
                    $user->id,
                    $storedFiles,
                );

                // ── Pricing ──────────────────────────────────────────────
                $pricing = $this->pricing->calculate($data['pricing']);

                // Capture old values for audit
                $oldValues = [
                    'agreement_value' => $booking->agreement_value,
                    'tds_amount' => $booking->tds_amount,
                    'gst_amount' => $booking->gst_amount,
                    'other_charges_gst' => $booking->other_charges_gst,
                    'stamp_duty_percentage' => $booking->stamp_duty_percentage,
                    'stamp_duty_amount' => $booking->stamp_duty_amount,
                    'display_agreement_value' => $booking->display_agreement_value,
                    'funding_source' => $booking->funding_source,
                    'booking_purpose' => $booking->booking_purpose,
                    'payment_terms' => $booking->payment_terms,
                    'channel_partner_id' => $booking->channel_partner_id,
                ];

                // ── Channel partner ──────────────────────────────────────
                $partnerId = $this->partnerId($organizationId, $data);

                // ── Update booking row ───────────────────────────────────
                $newValues = [
                    'customer_id' => $primary,
                    'additional_charges' => $pricing['other_charges'],
                    'tax_amount' => $this->sumAmounts($pricing['gst_amount'], $pricing['other_charges_gst']),
                    'agreement_value' => $pricing['agreement_value'],
                    'tds_amount' => $pricing['tds_amount'],
                    'gst_amount' => $pricing['gst_amount'],
                    'other_charges_gst' => $pricing['other_charges_gst'],
                    'stamp_duty_percentage' => $pricing['stamp_duty_percentage'],
                    'stamp_duty_amount' => $pricing['stamp_duty_amount'],
                    'display_agreement_value' => $pricing['display_agreement_value'],
                    'funding_source' => $data['funding_source'] ?? null,
                    'booking_purpose' => $data['booking_purpose'] ?? null,
                    'payment_terms' => $data['payment_terms'] ?? null,
                    'is_registered' => (bool) ($data['is_registered'] ?? false),
                    'channel_partner_id' => $partnerId,
                    'updated_at' => now(),
                ];

                DB::table('bookings')->where('id', $bookingId)->update($newValues);

                // ── Audit log ────────────────────────────────────────────
                DB::table('audit_logs')->insert([
                    'organization_id' => $organizationId,
                    'user_id' => $user->id,
                    'action' => 'booking.updated',
                    'entity_type' => 'booking',
                    'entity_id' => $bookingId,
                    'old_values' => json_encode($oldValues),
                    'new_values' => json_encode([
                        'agreement_value' => $pricing['agreement_value'],
                        'tds_amount' => $pricing['tds_amount'],
                        'gst_amount' => $pricing['gst_amount'],
                        'stamp_duty_percentage' => $pricing['stamp_duty_percentage'],
                        'stamp_duty_amount' => $pricing['stamp_duty_amount'],
                        'display_agreement_value' => $pricing['display_agreement_value'],
                        'funding_source' => $data['funding_source'] ?? null,
                        'booking_purpose' => $data['booking_purpose'] ?? null,
                        'channel_partner_id' => $partnerId,
                    ]),
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (\Throwable $e) {
            foreach ($storedFiles as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    private function updateCustomer(
        int $organizationId,
        int $customerId,
        array $owner,
        array $files,
        int $userId,
        array &$storedFiles,
    ): int {
        $parts = preg_split('/\s+/', trim($owner['name']), 2);

        $customer = Customer::query()
            ->where('organization_id', $organizationId)
            ->where('id', $customerId)
            ->first();

        if (! $customer) {
            // Fallback: find by phone or create new
            $customer = Customer::query()->firstOrNew([
                'organization_id' => $organizationId,
                'phone' => $owner['mobile'],
            ]);
        }

        $customer->fill([
            'first_name' => $parts[0],
            'last_name' => $parts[1] ?? null,
            'email' => $owner['email'] ?? null,
            'phone' => $owner['mobile'],
            'date_of_birth' => $owner['date_of_birth'] ?? null,
            'office_mobile' => $owner['office_mobile'] ?? null,
            'resident_mobile' => $owner['resident_mobile'] ?? null,
            'pan_number' => isset($owner['pan_number']) ? strtoupper($owner['pan_number']) : null,
            'address' => $owner['address'] ?? null,
            'send_demand_email' => (bool) ($owner['send_demand_email'] ?? false),
            'send_demand_mobile' => (bool) ($owner['send_demand_mobile'] ?? false),
        ])->save();

        $this->saveDocuments($organizationId, $customer->id, $owner, $files, $userId, $storedFiles);

        return $customer->id;
    }

    private function syncCoApplicants(
        int $organizationId,
        int $bookingId,
        array $additionalOwners,
        array $allFiles,
        int $userId,
        array &$storedFiles,
    ): void {
        // Collect existing co-applicant customer IDs (not primary)
        $existing = DB::table('booking_applicants')
            ->where('booking_id', $bookingId)
            ->where('applicant_type', 'co_applicant')
            ->pluck('customer_id')
            ->all();

        $kept = [];
        foreach ($additionalOwners as $index => $ownerData) {
            $files = $allFiles[$index] ?? [];
            $parts = preg_split('/\s+/', trim($ownerData['name']), 2);

            // Try to match existing co-applicant by mobile
            $customer = null;
            if (! empty($ownerData['mobile'])) {
                $customer = Customer::query()
                    ->where('organization_id', $organizationId)
                    ->where('phone', $ownerData['mobile'])
                    ->first();
            }
            if (! $customer) {
                $customer = new Customer(['organization_id' => $organizationId]);
            }

            $customer->fill([
                'first_name' => $parts[0],
                'last_name' => $parts[1] ?? null,
                'email' => $ownerData['email'] ?? null,
                'phone' => $ownerData['mobile'],
                'date_of_birth' => $ownerData['date_of_birth'] ?? null,
                'office_mobile' => $ownerData['office_mobile'] ?? null,
                'resident_mobile' => $ownerData['resident_mobile'] ?? null,
                'pan_number' => isset($ownerData['pan_number']) ? strtoupper($ownerData['pan_number']) : null,
                'address' => $ownerData['address'] ?? null,
                'send_demand_email' => (bool) ($ownerData['send_demand_email'] ?? false),
                'send_demand_mobile' => (bool) ($ownerData['send_demand_mobile'] ?? false),
            ])->save();

            $this->saveDocuments($organizationId, $customer->id, $ownerData, $files, $userId, $storedFiles);

            // Ensure booking_applicants row exists
            DB::table('booking_applicants')->updateOrInsert(
                ['booking_id' => $bookingId, 'customer_id' => $customer->id],
                [
                    'organization_id' => $organizationId,
                    'applicant_type' => 'co_applicant',
                    'ownership_percentage' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $kept[] = $customer->id;
        }

        // Detach removed co-applicants (but do NOT delete the customer record)
        $toDetach = array_diff($existing, $kept);
        if (! empty($toDetach)) {
            DB::table('booking_applicants')
                ->where('booking_id', $bookingId)
                ->where('applicant_type', 'co_applicant')
                ->whereIn('customer_id', $toDetach)
                ->delete();
        }
    }

    private function saveDocuments(
        int $organizationId,
        int $customerId,
        array $owner,
        array $files,
        int $userId,
        array &$storedFiles,
    ): void {
        foreach (['pan_document' => 'pan', 'aadhaar_document' => 'aadhaar', 'photo' => 'owner_photo'] as $field => $type) {
            /** @var UploadedFile|null $file */
            $file = $files[$field] ?? null;
            if (! $file) {
                continue;
            }
            $path = $file->store("organizations/$organizationId/customers/$customerId", 'local');
            $storedFiles[] = $path;
            CustomerDocument::query()->create([
                'organization_id' => $organizationId,
                'customer_id' => $customerId,
                'document_type' => $type,
                'document_number' => $type === 'pan' ? ($owner['pan_number'] ?? null) : null,
                'file_path' => $path,
                'verification_status' => 'pending',
                'uploaded_by' => $userId,
            ]);
        }
    }

    private function partnerId(int $organizationId, array $data): ?int
    {
        if (! empty($data['channel_partner_id'])) {
            return (int) DB::table('channel_partners')
                ->where('organization_id', $organizationId)
                ->where('id', $data['channel_partner_id'])
                ->value('id');
        }

        $partner = $data['new_partner'] ?? [];
        if (empty($partner['agent_name'])) {
            return null;
        }

        if (! empty($partner['contact_number'])) {
            $existing = DB::table('channel_partners')
                ->where('organization_id', $organizationId)
                ->where('contact_number', $partner['contact_number'])
                ->value('id');
            if ($existing) {
                // Update partner details
                DB::table('channel_partners')
                    ->where('id', $existing)
                    ->update([
                        'agent_name' => $partner['agent_name'],
                        'firm_name' => $partner['firm_name'] ?? null,
                        'email' => $partner['email'] ?? null,
                        'address' => $partner['address'] ?? null,
                        'broker_rera_number' => $partner['broker_rera_number'] ?? null,
                        'updated_at' => now(),
                    ]);

                return (int) $existing;
            }
        }

        return DB::table('channel_partners')->insertGetId([
            'organization_id' => $organizationId,
            'agent_name' => $partner['agent_name'],
            'firm_name' => $partner['firm_name'] ?? null,
            'contact_number' => $partner['contact_number'] ?? null,
            'email' => $partner['email'] ?? null,
            'address' => $partner['address'] ?? null,
            'broker_rera_number' => $partner['broker_rera_number'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sumAmounts(string $left, string $right): string
    {
        return $this->pricing->fromCents(
            $this->pricing->toCents($left) + $this->pricing->toCents($right)
        );
    }
}
