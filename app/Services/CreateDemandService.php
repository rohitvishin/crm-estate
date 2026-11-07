<?php

namespace App\Services;

use App\Support\SingleOrganization;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateDemandService
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly BookingPricingService $pricing,
    ) {}

    /**
     * Return eligible payment schedule rows (not yet demanded) for a booking.
     */
    public function eligibleSchedules(int $bookingId): Collection
    {
        $organizationId = $this->organization->id();

        return DB::table('booking_payment_schedules')
            ->leftJoin('demands', 'demands.booking_payment_schedule_id', '=', 'booking_payment_schedules.id')
            ->where('booking_payment_schedules.organization_id', $organizationId)
            ->where('booking_payment_schedules.booking_id', $bookingId)
            ->whereNull('demands.id')   // no demand yet for this schedule row
            ->orderBy('booking_payment_schedules.installment_number')
            ->get([
                'booking_payment_schedules.*',
            ]);
    }

    /**
     * Preview calculated demand for a given schedule row.
     */
    public function preview(int $bookingId, int $scheduleId): array
    {
        $organizationId = $this->organization->id();

        $schedule = DB::table('booking_payment_schedules')
            ->where('organization_id', $organizationId)
            ->where('booking_id', $bookingId)
            ->where('id', $scheduleId)
            ->first();

        if (! $schedule) {
            throw ValidationException::withMessages(['schedule_id' => 'Payment schedule not found.']);
        }

        // Check if already demanded
        $alreadyDemanded = DB::table('demands')
            ->where('booking_payment_schedule_id', $scheduleId)
            ->whereNotIn('status', ['cancelled'])
            ->exists();

        if ($alreadyDemanded) {
            throw ValidationException::withMessages(['schedule_id' => 'A demand has already been raised for this milestone.']);
        }

        $taxRate = (float) ($schedule->percentage ?? 0);  // reuse milestone tax_rate stored at schedule creation if available
        // Actually get the tax rate from the milestone
        $milestone = $schedule->payment_scheme_milestone_id
            ? DB::table('payment_scheme_milestones')
                ->where('id', $schedule->payment_scheme_milestone_id)
                ->first()
            : null;

        $milstoneTaxRate = $milestone ? (float) $milestone->tax_rate : 0;
        $principalCents = $this->pricing->toCents((string) $schedule->principal_amount);
        $taxCents = (int) round($principalCents * $milstoneTaxRate / 100);
        $totalCents = $principalCents + $taxCents;

        return [
            'schedule_id' => $scheduleId,
            'description' => $schedule->description,
            'installment_no' => $schedule->installment_number,
            'principal_amount' => $this->pricing->fromCents($principalCents),
            'tax_rate' => $milstoneTaxRate,
            'tax_amount' => $this->pricing->fromCents($taxCents),
            'other_charges' => '0.00',
            'interest_amount' => '0.00',
            'total_amount' => $this->pricing->fromCents($totalCents),
            'due_date' => $schedule->due_date,
        ];
    }

    /**
     * Create the demand record from a validated request.
     */
    public function create(Request $request, int $bookingId): array
    {
        $organizationId = $this->organization->id();
        $user = $request->user();

        return DB::transaction(function () use ($request, $user, $organizationId, $bookingId): array {
            // Lock booking
            $booking = DB::table('bookings')
                ->where('organization_id', $organizationId)
                ->where('id', $bookingId)
                ->lockForUpdate()
                ->first();

            if (! $booking || $booking->booking_status === 'cancelled') {
                throw ValidationException::withMessages(['booking' => 'Invalid booking for demand generation.']);
            }

            $scheduleId = (int) $request->input('schedule_id');

            // Lock schedule row
            $schedule = DB::table('booking_payment_schedules')
                ->where('organization_id', $organizationId)
                ->where('booking_id', $bookingId)
                ->where('id', $scheduleId)
                ->lockForUpdate()
                ->first();

            if (! $schedule) {
                throw ValidationException::withMessages(['schedule_id' => 'Schedule not found.']);
            }

            // Double-check no existing demand
            $alreadyDemanded = DB::table('demands')
                ->where('booking_payment_schedule_id', $scheduleId)
                ->whereNotIn('status', ['cancelled'])
                ->exists();

            if ($alreadyDemanded) {
                throw ValidationException::withMessages(['schedule_id' => 'A demand already exists for this milestone.']);
            }

            $milestone = $schedule->payment_scheme_milestone_id
                ? DB::table('payment_scheme_milestones')->where('id', $schedule->payment_scheme_milestone_id)->first()
                : null;

            $milstoneTaxRate = $milestone ? (float) $milestone->tax_rate : 0;
            $principalCents = $this->pricing->toCents((string) $schedule->principal_amount);
            $taxCents = (int) round($principalCents * $milstoneTaxRate / 100);
            $otherCents = 0;
            $interestCents = 0;
            $totalCents = $principalCents + $taxCents + $otherCents + $interestCents;

            $now = now();
            $demandDate = $request->input('demand_date', $now->toDateString());
            $dueDate = $request->input('due_date', $schedule->due_date ?? $now->addDays(15)->toDateString());
            $demandNumber = 'DEM-'.$now->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));

            $demandId = DB::table('demands')->insertGetId([
                'organization_id' => $organizationId,
                'booking_id' => $bookingId,
                'booking_payment_schedule_id' => $scheduleId,
                'demand_number' => $demandNumber,
                'description' => $schedule->description,
                'demand_date' => $demandDate,
                'due_date' => $dueDate,
                'principal_amount' => $this->pricing->fromCents($principalCents),
                'tax_amount' => $this->pricing->fromCents($taxCents),
                'other_charges' => $this->pricing->fromCents($otherCents),
                'interest_amount' => $this->pricing->fromCents($interestCents),
                'total_amount' => $this->pricing->fromCents($totalCents),
                'status' => 'issued',
                'remarks' => $request->input('remarks'),
                'created_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Create demand_items line
            DB::table('demand_items')->insert([
                'organization_id' => $organizationId,
                'demand_id' => $demandId,
                'description' => $schedule->description ?? 'Principal',
                'amount' => $this->pricing->fromCents($principalCents),
                'tax_rate' => $milstoneTaxRate,
                'tax_amount' => $this->pricing->fromCents($taxCents),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Status history
            DB::table('demand_status_history')->insert([
                'organization_id' => $organizationId,
                'demand_id' => $demandId,
                'old_status' => null,
                'new_status' => 'issued',
                'changed_by' => $user->id,
                'remarks' => 'Demand raised from booking payment schedule.',
                'created_at' => $now,
            ]);

            // Audit log
            DB::table('audit_logs')->insert([
                'organization_id' => $organizationId,
                'user_id' => $user->id,
                'action' => 'demand.created',
                'entity_type' => 'demand',
                'entity_id' => $demandId,
                'new_values' => json_encode([
                    'demand_number' => $demandNumber,
                    'booking_id' => $bookingId,
                    'principal_amount' => $this->pricing->fromCents($principalCents),
                    'total_amount' => $this->pricing->fromCents($totalCents),
                ]),
                'ip_address' => $request->ip(),
                'created_at' => $now,
            ]);

            return [
                'demand_id' => $demandId,
                'demand_number' => $demandNumber,
            ];
        }, 3);
    }
}
