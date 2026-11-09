<?php

namespace App\Services;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\BookingApplicant;
use App\Models\BookingPaymentSchedule;
use App\Models\ChannelPartner;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\Unit;
use App\Support\PaymentPercentage;
use App\Support\SingleOrganization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingCreationService
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly BookingPricingService $pricing,
    ) {}

    public function create(StoreBookingRequest $request): int
    {
        $user = $request->user();
        $organizationId = $this->organization->id();
        $data = $request->validated();
        $pricing = $this->pricing->calculate($data['pricing']);
        $storedFiles = [];

        try {
            return DB::transaction(function () use ($request, $user, $organizationId, $data, $pricing, &$storedFiles): int {
                $unit = Unit::query()->where('organization_id', $organizationId)
                    ->where('project_id', $data['project_id'])->where('id', $data['unit_id'])
                    ->lockForUpdate()->first();

                $prior = DB::table('bookings')->where('organization_id', $organizationId)
                    ->where('idempotency_key', $data['idempotency_key'])->value('id');
                if ($prior) {
                    return (int) $prior;
                }

                if (! $unit || $unit->status !== 'available' || $this->hasActiveHold($organizationId, $unit->id)) {
                    throw ValidationException::withMessages(['unit_id' => 'This unit is no longer available. Choose another unit.']);
                }

                $jodiUnit = null;
                if (! empty($data['is_jodi_booking'])) {
                    $jodiUnit = Unit::query()->where('organization_id', $organizationId)
                        ->where('project_id', $data['project_id'])->where('id', $data['jodi_unit_id'])
                        ->lockForUpdate()->first();
                    if (! $jodiUnit || $jodiUnit->status !== 'available' || $this->hasActiveHold($organizationId, $jodiUnit->id)) {
                        throw ValidationException::withMessages(['jodi_unit_id' => 'The related unit is no longer available.']);
                    }
                }

                $scheme = DB::table('payment_schemes')->where('organization_id', $organizationId)
                    ->where('id', $data['payment_scheme_id'])->where('is_active', true)->where('is_current', true)
                    ->where(fn ($query) => $query->whereNull('project_id')->orWhere('project_id', $data['project_id']))
                    ->lockForUpdate()
                    ->first();
                if (! $scheme) {
                    throw ValidationException::withMessages(['payment_scheme_id' => 'The selected payment scheme does not apply to this project.']);
                }

                $partnerId = $this->partnerId($organizationId, $data);
                $primary = $this->saveCustomer($organizationId, $data['owner'], $request->file('owner', []), $user->id, $storedFiles);
                $bookingNumber = 'BK-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
                $now = now();
                $booking = Booking::query()->create([
                    'organization_id' => $organizationId, 'project_id' => $unit->project_id, 'unit_id' => $unit->id,
                    'customer_id' => $primary, 'payment_scheme_id' => $scheme->id, 'channel_partner_id' => $partnerId,
                    'booking_number' => $bookingNumber, 'booking_date' => $now->toDateString(), 'booking_status' => 'confirmed',
                    'base_price' => $unit->base_price, 'discount_amount' => '0.00', 'additional_charges' => $pricing['other_charges'],
                    'tax_amount' => $this->sumAmounts($pricing['gst_amount'], $pricing['other_charges_gst']),
                    'agreement_value' => $pricing['agreement_value'], 'token_amount' => '0.00', 'assigned_to' => $user->id,
                    'funding_source' => $data['funding_source'] ?? null, 'booking_purpose' => $data['booking_purpose'] ?? null,
                    'payment_terms' => $data['payment_terms'] ?? null, 'is_registered' => (bool) ($data['is_registered'] ?? false),
                    'is_jodi_booking' => (bool) ($data['is_jodi_booking'] ?? false), 'jodi_unit_id' => $jodiUnit?->id,
                    'tds_amount' => $pricing['tds_amount'], 'gst_amount' => $pricing['gst_amount'],
                    'other_charges_gst' => $pricing['other_charges_gst'], 'stamp_duty_percentage' => $pricing['stamp_duty_percentage'],
                    'stamp_duty_amount' => $pricing['stamp_duty_amount'], 'display_agreement_value' => $pricing['display_agreement_value'],
                    'idempotency_key' => $data['idempotency_key'], 'active_unit_id' => $unit->id,
                    'active_jodi_unit_id' => $jodiUnit?->id,
                ]);
                $bookingId = $booking->id;

                BookingApplicant::query()->create([
                    'organization_id' => $organizationId, 'booking_id' => $bookingId, 'customer_id' => $primary,
                    'applicant_type' => 'primary', 'ownership_percentage' => 100,
                ]);

                foreach ($data['additional_owners'] ?? [] as $index => $ownerData) {
                    $customerId = $this->saveCustomer($organizationId, $ownerData, $request->file("additional_owners.$index", []), $user->id, $storedFiles);
                    BookingApplicant::query()->create([
                        'organization_id' => $organizationId, 'booking_id' => $bookingId, 'customer_id' => $customerId,
                        'applicant_type' => 'co_applicant',
                    ]);
                }

                foreach ($data['payments'] ?? [] as $index => $payment) {
                    DB::table('booking_initial_payments')->insert([
                        'organization_id' => $organizationId, 'booking_id' => $bookingId,
                        'sequence_number' => $index + 1, 'payment_type' => $payment['type'],
                        'amount' => $this->pricing->fromCents($this->pricing->toCents($payment['amount'])),
                        'status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                $this->createInstallments($organizationId, $bookingId, $scheme->id, $pricing['agreement_value']);
                DB::table('units')->whereIn('id', array_filter([$unit->id, $jodiUnit?->id]))->update(['status' => 'reserved', 'updated_at' => now()]);
                DB::table('booking_status_history')->insert([
                    'organization_id' => $organizationId, 'booking_id' => $bookingId, 'old_status' => null,
                    'new_status' => 'confirmed', 'changed_by' => $user->id, 'remarks' => 'Created from New Booking form; initial payments are pending.', 'created_at' => now(),
                ]);
                DB::table('audit_logs')->insert([
                    'organization_id' => $organizationId, 'user_id' => $user->id, 'action' => 'booking.created',
                    'entity_type' => 'booking', 'entity_id' => $bookingId,
                    'new_values' => json_encode(['booking_number' => $bookingNumber]), 'ip_address' => $request->ip(), 'created_at' => now(),
                ]);

                return $bookingId;
            }, 3);
        } catch (Throwable $exception) {
            foreach ($storedFiles as $path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof QueryException && str_contains(strtolower($exception->getMessage()), 'unique')) {
                throw ValidationException::withMessages(['unit_id' => 'This unit has already been booked. Refresh inventory and choose another unit.']);
            }
            throw $exception;
        }
    }

    public function findByIdempotencyKey(int $organizationId, string $key): ?object
    {
        return DB::table('bookings')->where('organization_id', $organizationId)
            ->where('idempotency_key', $key)->first(['id', 'booking_number']);
    }

    private function hasActiveHold(int $organizationId, int $unitId): bool
    {
        return DB::table('unit_holds')->where('organization_id', $organizationId)->where('unit_id', $unitId)
            ->where('status', 'active')->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists();
    }

    private function partnerId(int $organizationId, array $data): ?int
    {
        if (! empty($data['channel_partner_id'])) {
            return (int) DB::table('channel_partners')->where('organization_id', $organizationId)->where('id', $data['channel_partner_id'])->value('id');
        }
        $partner = $data['new_partner'] ?? [];
        if (empty($partner['agent_name'])) {
            return null;
        }
        if (! empty($partner['contact_number'])) {
            $existing = DB::table('channel_partners')->where('organization_id', $organizationId)->where('contact_number', $partner['contact_number'])->value('id');
            if ($existing) {
                return (int) $existing;
            }
        }

        return ChannelPartner::query()->create([
            'organization_id' => $organizationId, 'agent_name' => $partner['agent_name'], 'firm_name' => $partner['firm_name'] ?? null,
            'contact_number' => $partner['contact_number'] ?? null, 'email' => $partner['email'] ?? null,
            'address' => $partner['address'] ?? null, 'broker_rera_number' => $partner['broker_rera_number'] ?? null,
        ])->id;
    }

    private function saveCustomer(int $organizationId, array $owner, array $files, int $userId, array &$storedFiles): int
    {
        $parts = preg_split('/\s+/', trim($owner['name']), 2);
        $now = now();
        $attributes = [
            'first_name' => $parts[0], 'last_name' => $parts[1] ?? null, 'email' => $owner['email'] ?? null,
            'phone' => $owner['mobile'], 'date_of_birth' => $owner['date_of_birth'] ?? null,
            'office_mobile' => $owner['office_mobile'] ?? null, 'resident_mobile' => $owner['resident_mobile'] ?? null,
            'pan_number' => isset($owner['pan_number']) ? strtoupper($owner['pan_number']) : null,
            'address' => $owner['address'] ?? null, 'send_demand_email' => (bool) ($owner['send_demand_email'] ?? false),
            'send_demand_mobile' => (bool) ($owner['send_demand_mobile'] ?? false),
        ];
        $customer = Customer::query()->firstOrNew(['organization_id' => $organizationId, 'phone' => $owner['mobile']]);
        $customer->fill($attributes)->save();
        $customerId = $customer->id;
        foreach (['pan_document' => 'pan', 'aadhaar_document' => 'aadhaar', 'photo' => 'owner_photo'] as $field => $type) {
            $file = $files[$field] ?? null;
            if (! $file) {
                continue;
            }
            $path = $file->store("organizations/$organizationId/customers/$customerId", 'local');
            $storedFiles[] = $path;
            CustomerDocument::query()->create([
                'organization_id' => $organizationId, 'customer_id' => $customerId, 'document_type' => $type,
                'document_number' => $type === 'pan' ? ($owner['pan_number'] ?? null) : null,
                'file_path' => $path, 'verification_status' => 'pending', 'uploaded_by' => $userId,
            ]);
        }

        return $customerId;
    }

    private function createInstallments(int $organizationId, int $bookingId, int $schemeId, string $agreementValue): void
    {
        $milestones = DB::table('payment_scheme_milestones')->where('organization_id', $organizationId)
            ->where('payment_scheme_id', $schemeId)->orderBy('sequence_number')->lockForUpdate()->get();
        $percentageMilestones = $milestones->where('calculation_type', 'percentage')->values();
        $allPercentagesTotal = PaymentPercentage::totalBasisPoints($percentageMilestones->pluck('percentage'));
        $reconcilePercentages = $percentageMilestones->count() === $milestones->count()
            && $allPercentagesTotal === 1_000_000;
        $cumulativePercentageBasisPoints = 0;
        $allocatedPrincipalCents = 0;

        foreach ($milestones as $milestone) {
            if ($reconcilePercentages) {
                $cumulativePercentageBasisPoints += PaymentPercentage::toBasisPoints((string) $milestone->percentage);
                $targetPrincipalCents = $this->percentageAmountInBasisPoints($agreementValue, $cumulativePercentageBasisPoints);
                $principal = $this->pricing->fromCents($targetPrincipalCents - $allocatedPrincipalCents);
                $allocatedPrincipalCents = $targetPrincipalCents;
            } else {
                $principal = match ($milestone->calculation_type) {
                    'percentage' => $this->percentageAmount($agreementValue, $milestone->percentage ?? 0),
                    'fixed', 'fixed_amount' => $milestone->fixed_amount ?? '0.00',
                    default => '0.00',
                };
            }
            $tax = $this->percentageAmount((string) $principal, $milestone->tax_rate ?? 0);
            BookingPaymentSchedule::query()->create([
                'organization_id' => $organizationId, 'booking_id' => $bookingId, 'payment_scheme_milestone_id' => $milestone->id,
                'installment_number' => $milestone->sequence_number, 'description' => $milestone->name,
                'calculation_type' => $milestone->calculation_type, 'percentage' => $milestone->percentage,
                'principal_amount' => $principal, 'tax_amount' => $tax, 'total_amount' => $this->sumAmounts((string) $principal, $tax),
                'due_date' => $milestone->due_days === null ? null : now()->addDays($milestone->due_days)->toDateString(),
                'status' => 'pending',
            ]);
        }
    }

    private function percentageAmount(string|float $amount, string|float $percentage): string
    {
        $base = $this->pricing->toCents($amount);
        $rate = (int) round(((float) $percentage) * 10000);

        return $this->pricing->fromCents($this->percentageAmountInRate($base, $rate));
    }

    private function percentageAmountInBasisPoints(string|float $amount, int $basisPoints): int
    {
        return $this->percentageAmountInRate($this->pricing->toCents($amount), $basisPoints);
    }

    private function percentageAmountInRate(int $base, int $rate): int
    {
        $cents = intdiv($base, 1_000_000) * $rate + intdiv((($base % 1_000_000) * $rate) + 500_000, 1_000_000);

        return $cents;
    }

    private function sumAmounts(string $left, string $right): string
    {
        return $this->pricing->fromCents($this->pricing->toCents($left) + $this->pricing->toCents($right));
    }
}
