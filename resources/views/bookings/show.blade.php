@extends('layouts.crm')

@section('title', $bookingRecord->booking_number)

@section('content')
    <style>
        .booking-title{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px}.booking-title h1{margin:0;font-size:25px;letter-spacing:-.04em}.booking-title p{margin:5px 0 0;color:var(--muted)}.booking-state{background:#eaf7f1;color:#16815a;padding:5px 10px;border-radius:20px;font-weight:700;font-size:11px;text-transform:uppercase}.booking-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.booking-item small{display:block;color:#9190a0;font-size:11px;margin-bottom:3px}.booking-item strong{font-size:13px;font-weight:650}.booking-table{min-width:700px}.booking-table th,.booking-table td{border-bottom:1px solid #f0eff4;text-align:left;padding:10px 8px;font-size:12px}.booking-table th{color:#888598;font-weight:650}.booking-total{text-align:right;font-weight:750;color:#6d609e;padding:12px 8px}@media(max-width:700px){.booking-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.booking-title h1{font-size:20px}}@media(max-width:440px){.booking-grid{grid-template-columns:1fr}}
    </style>

    <div class="crumb"><a href="{{ route('bookings.create') }}" class="table-link">Bookings</a> › {{ $bookingRecord->booking_number }}</div>
    <div class="booking-title">
        <div>
            <h1>Booking {{ $bookingRecord->booking_number }}</h1>
            <p>{{ $bookingRecord->project_name }} · Unit {{ $bookingRecord->unit_number }}</p>
        </div>
        <span class="booking-state">{{ $bookingRecord->booking_status }}</span>
    </div>

    <section class="card">
        <h2>Booking &amp; Amount Details</h2>
        <div class="grid booking-grid">
            <div class="booking-item"><small>Primary Owner</small><strong>{{ $bookingRecord->first_name }} {{ $bookingRecord->last_name }}</strong></div>
            <div class="booking-item"><small>Booking Date</small><strong>{{ \Illuminate\Support\Carbon::parse($bookingRecord->booking_date)->format('d M Y') }}</strong></div>
            <div class="booking-item"><small>Registered?</small><strong>{{ $bookingRecord->is_registered ? 'Yes' : 'No' }}</strong></div>
            <div class="booking-item"><small>Agreement Value</small><strong>Rs. {{ number_format((float) $bookingRecord->agreement_value, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>TDS (recorded separately)</small><strong>Rs. {{ number_format((float) $bookingRecord->tds_amount, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>GST Amount</small><strong>Rs. {{ number_format((float) $bookingRecord->gst_amount, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>Other Charges</small><strong>Rs. {{ number_format((float) $bookingRecord->additional_charges, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>Other Charges GST</small><strong>Rs. {{ number_format((float) $bookingRecord->other_charges_gst, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>Stamp Duty</small><strong>{{ number_format((float) $bookingRecord->stamp_duty_percentage, 4) }}% · Rs. {{ number_format((float) $bookingRecord->stamp_duty_amount, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>Display Agreement Value</small><strong>Rs. {{ number_format((float) $bookingRecord->display_agreement_value, 2, '.', ',') }}</strong></div>
            <div class="booking-item"><small>Funding Source</small><strong>{{ $bookingRecord->funding_source ?: '—' }}</strong></div>
            <div class="booking-item"><small>Booking Purpose</small><strong>{{ $bookingRecord->booking_purpose ?: '—' }}</strong></div>
            <div class="booking-item" style="grid-column:1/-1"><small>Payment Terms</small><strong style="white-space:pre-wrap">{{ $bookingRecord->payment_terms ?: '—' }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>Applicants</h2>
        <div class="grid booking-grid">
            @foreach($applicants as $applicant)
                <div class="booking-item">
                    <small>{{ str($applicant->applicant_type)->replace('_', ' ')->title() }}</small>
                    <strong>{{ $applicant->first_name }} {{ $applicant->last_name }}</strong>
                    <div class="muted">{{ $applicant->email }}{{ $applicant->email && $applicant->phone ? ' · ' : '' }}{{ $applicant->phone }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <h2>Payment Schedule</h2>
        @if($schedules->isEmpty())
            <div class="muted">No installment milestones are configured for the selected scheme.</div>
        @else
            <div class="table-wrap">
                <table class="booking-table">
                    <thead><tr><th>#</th><th>Installment</th><th>Due date</th><th>Status</th><th>Principal</th><th>Tax</th><th>Total</th></tr></thead>
                    <tbody>
                    @foreach($schedules as $schedule)
                        <tr>
                            <td>{{ $schedule->installment_number }}</td>
                            <td>{{ $schedule->description }}</td>
                            <td>{{ $schedule->due_date ? \Illuminate\Support\Carbon::parse($schedule->due_date)->format('d M Y') : '—' }}</td>
                            <td>{{ str($schedule->status)->title() }}</td>
                            <td>Rs. {{ number_format((float) $schedule->principal_amount, 2, '.', ',') }}</td>
                            <td>Rs. {{ number_format((float) $schedule->tax_amount, 2, '.', ',') }}</td>
                            <td><strong>Rs. {{ number_format((float) $schedule->total_amount, 2, '.', ',') }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
