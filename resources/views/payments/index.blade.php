@extends('layouts.crm')

@section('title', 'Payment History')

@section('content')
    <div class="title-row">
        <div>
            <h1>Payment History</h1>
            <p>Manage and view all booking payments.</p>
        </div>
    </div>

    <section class="card" aria-label="Payment history filters">
        <form method="get" action="{{ route('payments.index') }}" class="grid" style="align-items:end">
            <div class="field">
                <label for="owner_id">Owner</label>
                <select class="control" id="owner_id" name="owner_id">
                    <option value="">All owners</option>
                    @foreach($owners as $owner)
                        <option value="{{ $owner->id }}" @selected((string) ($filters['owner_id'] ?? '') === (string) $owner->id)>
                            {{ trim($owner->first_name.' '.$owner->last_name) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">Payment received from</label>
                <input class="control" id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="date_to">Payment received to</label>
                <input class="control" id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="field">
                <label for="search">Receipt or reference</label>
                <input class="control" id="search" name="search" type="search" maxlength="100" placeholder="Receipt no, reference..." value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="actions full">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <button class="btn btn-outline" type="submit" formaction="{{ route('payments.export') }}">↓ Export</button>
                <a class="btn btn-outline" href="{{ route('payments.index') }}">Clear filters</a>
            </div>
        </form>
    </section>

    <section class="card" aria-label="Booking payments">
        <div class="table-wrap">
            <table style="min-width:1120px">
                <thead>
                    <tr>
                        <th>Receipt no</th>
                        <th>Booking name</th>
                        <th>Receipt dated</th>
                        <th>Payment received on</th>
                        <th>Cheque dated</th>
                        <th>Mode</th>
                        <th>Ref</th>
                        <th>Bank</th>
                        <th>Branch</th>
                        <th>Is GST</th>
                        <th style="text-align:right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->receipt_number ?: '–' }}</td>
                            <td>
                                <a class="table-link" href="{{ route('bookings.show', $payment->booking_id) }}">
                                    {{ trim($payment->first_name.' '.$payment->last_name) }}
                                </a>
                            </td>
                            <td>{{ $payment->receipt_date ? \Illuminate\Support\Carbon::parse($payment->receipt_date)->format('d-m-Y') : '–' }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d-m-Y') }}</td>
                            <td>{{ $payment->cheque_date ? \Illuminate\Support\Carbon::parse($payment->cheque_date)->format('d-m-Y') : '–' }}</td>
                            <td><span class="pill">{{ $payment->payment_mode }}</span></td>
                            <td>{{ $payment->transaction_reference ?: '–' }}</td>
                            <td>{{ $payment->bank_name ?: '–' }}</td>
                            <td>{{ $payment->bank_branch ?: '–' }}</td>
                            <td>
                                @if(strcasecmp((string) $payment->payment_type, 'GST') === 0)
                                    <span class="pill active">GST</span>
                                @else
                                    <span class="pill">No</span>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap">Rs. {{ number_format((float) $payment->amount, 2, '.', ',') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="11">No payments found for these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $payments->links() }}</div>
    </section>
@endsection
