<?php

namespace App\Services;

use App\Support\SingleOrganization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPaymentService
{
    public function __construct(
        private readonly SingleOrganization $organization,
    ) {}

    public function record(Request $request, int $bookingId): array
    {
        $organizationId = $this->organization->id();
        $user = $request->user();

        return DB::transaction(function () use ($request, $user, $organizationId, $bookingId): array {
            // Lock + validate booking
            $booking = DB::table('bookings')
                ->where('organization_id', $organizationId)
                ->where('id', $bookingId)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                throw ValidationException::withMessages(['booking' => 'Booking not found.']);
            }

            if ($booking->booking_status === 'cancelled') {
                throw ValidationException::withMessages(['booking' => 'Cannot record payment against a cancelled booking.']);
            }

            $amount = $request->input('amount');
            $mode = $request->input('payment_mode');
            $type = $request->input('payment_type', 'Principal');
            $demandId = $request->input('demand_id');
            $now = now();

            // Prevent duplicate transaction reference
            $ref = $request->input('transaction_reference');
            if ($ref) {
                $dupExists = DB::table('payments')
                    ->where('organization_id', $organizationId)
                    ->where('transaction_reference', $ref)
                    ->where('status', '!=', 'failed')
                    ->exists();
                if ($dupExists) {
                    throw ValidationException::withMessages(['transaction_reference' => 'This transaction reference already exists.']);
                }
            }

            // Generate payment number: PMT-YYMMDD-XXXX
            $paymentNumber = 'PMT-'.$now->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));

            $paymentId = DB::table('payments')->insertGetId([
                'organization_id' => $organizationId,
                'booking_id' => $bookingId,
                'customer_id' => $booking->customer_id,
                'payment_number' => $paymentNumber,
                'payment_date' => $request->input('payment_date'),
                'amount' => $amount,
                'payment_mode' => $mode,
                'payment_type' => $type,
                'transaction_reference' => $ref,
                'cheque_number' => $request->input('cheque_number'),
                'cheque_date' => $request->input('cheque_date'),
                'bank_name' => $request->input('bank_name'),
                'bank_branch' => $request->input('bank_branch'),
                'notes' => $request->input('remarks'),
                'status' => 'confirmed',   // manual payments are immediately confirmed
                'received_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Allocate to demand if selected
            if ($demandId) {
                $demand = DB::table('demands')
                    ->where('organization_id', $organizationId)
                    ->where('id', $demandId)
                    ->where('booking_id', $bookingId)
                    ->lockForUpdate()
                    ->first();

                if ($demand) {
                    $alreadyAllocated = (float) DB::table('payment_allocations')
                        ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
                        ->where('payment_allocations.organization_id', $organizationId)
                        ->where('payment_allocations.demand_id', $demandId)
                        ->where('payments.organization_id', $organizationId)
                        ->where('payments.booking_id', $bookingId)
                        ->where('payments.status', 'confirmed')
                        ->sum('payment_allocations.amount_allocated');

                    $allocatable = min(
                        (float) $amount,
                        max(0, (float) $demand->principal_amount - $alreadyAllocated)
                    );

                    if ($allocatable > 0) {
                        DB::table('payment_allocations')->insert([
                            'organization_id' => $organizationId,
                            'payment_id' => $paymentId,
                            'demand_id' => $demandId,
                            'amount_allocated' => number_format($allocatable, 2, '.', ''),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    if ($demand->booking_payment_schedule_id) {
                        $allocatedAmount = (float) DB::table('payment_allocations')
                            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
                            ->where('payment_allocations.organization_id', $organizationId)
                            ->where('payment_allocations.demand_id', $demandId)
                            ->where('payments.organization_id', $organizationId)
                            ->where('payments.booking_id', $bookingId)
                            ->where('payments.status', 'confirmed')
                            ->sum('payment_allocations.amount_allocated');

                        $scheduleStatus = match (true) {
                            $allocatedAmount <= 0 => 'pending',
                            $allocatedAmount >= (float) $demand->principal_amount => 'paid',
                            default => 'partially_paid',
                        };

                        DB::table('booking_payment_schedules')
                            ->where('organization_id', $organizationId)
                            ->where('booking_id', $bookingId)
                            ->where('id', $demand->booking_payment_schedule_id)
                            ->update([
                                'status' => $scheduleStatus,
                                'updated_at' => $now,
                            ]);
                    }
                }
            }

            // Issue receipt
            $receiptNumber = 'RCT-'.$now->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
            $receiptId = DB::table('receipts')->insertGetId([
                'organization_id' => $organizationId,
                'payment_id' => $paymentId,
                'booking_id' => $bookingId,
                'customer_id' => $booking->customer_id,
                'receipt_number' => $receiptNumber,
                'receipt_date' => $now->toDateString(),
                'amount' => $amount,
                'status' => 'issued',
                'issued_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Audit log
            DB::table('audit_logs')->insert([
                'organization_id' => $organizationId,
                'user_id' => $user->id,
                'action' => 'payment.recorded',
                'entity_type' => 'payment',
                'entity_id' => $paymentId,
                'new_values' => json_encode([
                    'payment_number' => $paymentNumber,
                    'amount' => $amount,
                    'mode' => $mode,
                    'booking_id' => $bookingId,
                    'receipt_number' => $receiptNumber,
                ]),
                'ip_address' => $request->ip(),
                'created_at' => $now,
            ]);

            return [
                'payment_id' => $paymentId,
                'payment_number' => $paymentNumber,
                'receipt_id' => $receiptId,
                'receipt_number' => $receiptNumber,
            ];
        }, 3);
    }
}
