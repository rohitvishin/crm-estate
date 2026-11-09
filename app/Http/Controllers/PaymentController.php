<?php

namespace App\Http\Controllers;

use App\Support\SingleOrganization;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private readonly SingleOrganization $organization) {}

    public function index(Request $request): View
    {
        $organizationId = $this->organization->id();
        $filters = $request->validate([
            'owner_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('organization_id', $organizationId),
            ],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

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

        $payments = DB::table('payments')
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
            ->orderByDesc('payments.id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('payments', 'owners', 'filters'));
    }
}
