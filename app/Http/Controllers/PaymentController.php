<?php

namespace App\Http\Controllers;

use App\Support\SingleOrganization;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private readonly SingleOrganization $organization) {}

    public function index(Request $request): View
    {
        $organizationId = $this->organization->id();
        $filters = $request->validate($this->filterRules($organizationId));

        $owners = DB::table('customers')
            ->join('payments', function ($join) use ($organizationId) {
                $join->on('payments.customer_id', '=', 'customers.id')
                    ->where('payments.organization_id', $organizationId);
            })
            ->where('customers.organization_id', $organizationId)
            ->distinct()
            ->orderBy('customers.first_name')
            ->orderBy('customers.last_name')
            ->get(['customers.id', 'customers.first_name', 'customers.last_name']);

        $payments = $this->paymentListQuery($organizationId, $filters)
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('payments', 'owners', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $organizationId = $this->organization->id();
        $filters = Validator::make($request->query(), $this->filterRules($organizationId))->validate();
        $payments = $this->paymentListQuery($organizationId, $filters)
            ->select([
                'receipts.receipt_number',
                'customers.first_name',
                'customers.last_name',
                'receipts.receipt_date',
                'payments.payment_date',
                'payments.cheque_date',
                'payments.payment_mode',
                'payments.transaction_reference',
                'payments.bank_name',
                'payments.bank_branch',
                'payments.payment_type',
                'payments.amount',
            ])
            ->lazy(500);

        return response()->streamDownload(function () use ($payments): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('Unable to open the payment export stream.');
            }

            fputcsv($output, [
                'Receipt No',
                'Booking Name',
                'Receipt Dated',
                'Payment Received On',
                'Cheque Dated',
                'Mode',
                'Reference',
                'Bank',
                'Branch',
                'Is GST',
                'Amount (Rs.)',
            ]);

            foreach ($payments as $payment) {
                fputcsv($output, [
                    $this->safeCsvValue($payment->receipt_number),
                    $this->safeCsvValue(trim($payment->first_name.' '.$payment->last_name)),
                    $this->safeCsvValue($payment->receipt_date),
                    $this->safeCsvValue($payment->payment_date),
                    $this->safeCsvValue($payment->cheque_date),
                    $this->safeCsvValue($payment->payment_mode),
                    $this->safeCsvValue($payment->transaction_reference),
                    $this->safeCsvValue($payment->bank_name),
                    $this->safeCsvValue($payment->bank_branch),
                    strcasecmp((string) $payment->payment_type, 'GST') === 0 ? 'GST' : 'No',
                    $payment->amount,
                ]);
            }

            fclose($output);
        }, 'payments.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function filterRules(int $organizationId): array
    {
        return [
            'owner_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('organization_id', $organizationId),
            ],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function paymentListQuery(int $organizationId, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return DB::table('payments')
            ->join('bookings', function ($join) use ($organizationId) {
                $join->on('bookings.id', '=', 'payments.booking_id')
                    ->where('bookings.organization_id', $organizationId);
            })
            ->join('customers', function ($join) use ($organizationId) {
                $join->on('customers.id', '=', 'payments.customer_id')
                    ->where('customers.organization_id', $organizationId);
            })
            ->leftJoin('receipts', function ($join) use ($organizationId) {
                $join->on('receipts.payment_id', '=', 'payments.id')
                    ->where('receipts.organization_id', $organizationId);
            })
            ->where('payments.organization_id', $organizationId)
            ->when(
                isset($filters['owner_id']),
                fn (Builder $query) => $query->where('payments.customer_id', $filters['owner_id']),
            )
            ->when(
                isset($filters['date_from']),
                fn (Builder $query) => $query->where('payments.payment_date', '>=', $filters['date_from']),
            )
            ->when(
                isset($filters['date_to']),
                fn (Builder $query) => $query->where('payments.payment_date', '<=', $filters['date_to']),
            )
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('receipts.receipt_number', 'like', "%{$search}%")
                        ->orWhere('payments.transaction_reference', 'like', "%{$search}%")
                        ->orWhere('payments.payment_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('payments.payment_date')
            ->orderByDesc('payments.id');
    }

    private function safeCsvValue(?string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/', $value ?? '') ? "'".$value : ($value ?? '');
    }
}
