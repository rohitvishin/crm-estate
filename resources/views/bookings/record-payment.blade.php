@extends('layouts.crm')

@section('title', 'Record Payment · ' . $bookingRecord->booking_number)

@push('styles')
<style>
    .payment-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:22px;margin-bottom:16px}
    .payment-card h2{font-size:14px;font-weight:750;margin:0 0 16px;color:#514a91}
    .booking-summary{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;padding:14px;background:#f8f7fc;border-radius:8px;margin-bottom:20px}
    .booking-summary-item .bs-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:3px}
    .booking-summary-item .bs-value{font-size:13px;font-weight:650;color:var(--ink)}
    .balance-highlight{color:#bd4d69;font-weight:750}
    .conditional-field{display:none}
    .conditional-field.visible{display:block}
    .demand-option{padding:10px 12px;border:1px solid var(--line);border-radius:8px;cursor:pointer;margin-bottom:6px;transition:border-color .12s,background .12s}
    .demand-option:hover,.demand-option.selected{border-color:#9284c1;background:#f8f7fc}
    .demand-option input[type="radio"]{accent-color:var(--accent)}
    .demand-option-row{display:flex;align-items:center;gap:10px}
    .demand-detail{font-size:11px;color:var(--muted);margin-top:4px;display:grid;grid-template-columns:repeat(3,1fr);gap:4px}
    .currency-wrap{position:relative}.currency-wrap .control{padding-left:34px}
    .currency{position:absolute;left:11px;top:9px;color:#8c899b;font-size:12px}
    @media(max-width:760px){.booking-summary{grid-template-columns:1fr 1fr}}
</style>
@endpush

@section('content')
    @php $customerName = trim($bookingRecord->first_name . ' ' . $bookingRecord->last_name); @endphp

    <div class="crumb">
        <a href="{{ route('bookings.index') }}" style="color:inherit;text-decoration:none">Bookings</a> /
        <a href="{{ route('bookings.show', $bookingRecord->id) }}" style="color:inherit;text-decoration:none">{{ $bookingRecord->booking_number }}</a> /
        Record Payment
    </div>
    <div class="title-row">
        <div>
            <h1>Record Payment</h1>
            <p>{{ $bookingRecord->booking_number }} · {{ $customerName }}</p>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="{{ route('bookings.show', $bookingRecord->id) }}">← Back</a>
        </div>
    </div>

    {{-- Booking Summary Banner --}}
    <div class="booking-summary">
        <div class="booking-summary-item">
            <div class="bs-label">Booking No</div>
            <div class="bs-value">{{ $bookingRecord->booking_number }}</div>
        </div>
        <div class="booking-summary-item">
            <div class="bs-label">Customer</div>
            <div class="bs-value">{{ $customerName }}</div>
        </div>
        <div class="booking-summary-item">
            <div class="bs-label">Unit</div>
            <div class="bs-value">{{ $bookingRecord->unit_number }} · {{ $bookingRecord->project_name }}</div>
        </div>
        <div class="booking-summary-item">
            <div class="bs-label">Agreement Value</div>
            <div class="bs-value">Rs. {{ number_format((float) ($bookingRecord->display_agreement_value ?: $bookingRecord->agreement_value), 2, '.', ',') }}</div>
        </div>
        <div class="booking-summary-item">
            <div class="bs-label">Total Paid</div>
            <div class="bs-value">Rs. {{ number_format($totalPaid, 2, '.', ',') }}</div>
        </div>
        <div class="booking-summary-item">
            <div class="bs-label">Outstanding Balance</div>
            <div class="bs-value balance-highlight">Rs. {{ number_format($outstanding, 2, '.', ',') }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('bookings.payments.store', $bookingRecord->id) }}" id="paymentForm" novalidate>
        @csrf

        {{-- Payment Details --}}
        <div class="payment-card">
            <h2>Payment Details</h2>
            <div class="grid">
                <div class="field">
                    <label>Payment Date <span class="required">*</span></label>
                    <input class="control" type="date" name="payment_date" required
                        value="{{ old('payment_date', now()->toDateString()) }}">
                    @error('payment_date')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label>Amount <span class="required">*</span></label>
                    <div class="currency-wrap"><span class="currency">Rs.</span>
                    <input class="control" type="number" name="amount" id="paymentAmount" min="0.01" step="0.01" required
                        value="{{ old('amount') }}" placeholder="0.00"></div>
                    @error('amount')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label>Payment Type <span class="required">*</span></label>
                    <select class="control" name="payment_type" required>
                        <option value="">Select type</option>
                        @foreach($paymentTypes as $type)
                            <option @selected(old('payment_type') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                    @error('payment_type')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label>Payment Mode <span class="required">*</span></label>
                    <select class="control" name="payment_mode" id="paymentMode" required>
                        <option value="">Select mode</option>
                        @foreach($paymentModes as $mode)
                            <option @selected(old('payment_mode') === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                    @error('payment_mode')<div class="error">{{ $message }}</div>@enderror
                </div>

                {{-- Conditional: Cheque fields --}}
                <div class="field conditional-field" id="field-cheque-number">
                    <label>Cheque Number</label>
                    <input class="control" type="text" name="cheque_number" value="{{ old('cheque_number') }}" placeholder="Cheque no">
                </div>
                <div class="field conditional-field" id="field-cheque-date">
                    <label>Cheque Date</label>
                    <input class="control" type="date" name="cheque_date" value="{{ old('cheque_date') }}">
                </div>

                {{-- Conditional: Reference (NEFT/RTGS/IMPS/UPI/Online) --}}
                <div class="field conditional-field" id="field-reference">
                    <label>Reference / Transaction Number</label>
                    <input class="control" type="text" name="transaction_reference"
                        value="{{ old('transaction_reference') }}" placeholder="Reference number">
                    @error('transaction_reference')<div class="error">{{ $message }}</div>@enderror
                </div>

                {{-- Conditional: Bank --}}
                <div class="field conditional-field" id="field-bank">
                    <label>Bank Name</label>
                    <input class="control" type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="Bank name">
                </div>
                <div class="field conditional-field" id="field-branch">
                    <label>Bank Branch</label>
                    <input class="control" type="text" name="bank_branch" value="{{ old('bank_branch') }}" placeholder="Branch name">
                </div>

                <div class="field span2">
                    <label>Remarks</label>
                    <textarea class="control textarea" name="remarks" placeholder="Optional remarks">{{ old('remarks') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Payment Allocation --}}
        <div class="payment-card">
            <h2>Payment Allocation</h2>
            @if($demands->isEmpty())
                <div class="empty">No outstanding demands. This payment will be recorded as an advance against the booking.</div>
                <input type="hidden" name="demand_id" value="">
            @else
                <p style="font-size:12px;color:var(--muted);margin-bottom:12px">Select a demand to allocate this payment, or leave unselected for an advance payment.</p>
                <div id="demandList">
                    <label class="demand-option" style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="radio" name="demand_id" value="" checked> <span style="font-weight:650">Advance / Unallocated</span>
                    </label>
                    @foreach($demands as $demand)
                        @php
                            $allocated = \Illuminate\Support\Facades\DB::table('payment_allocations')
                                ->join('payments','payments.id','=','payment_allocations.payment_id')
                                ->where('payment_allocations.demand_id', $demand->id)
                                ->where('payments.status','confirmed')
                                ->sum('payment_allocations.amount_allocated');
                            $dueBalance = max(0, (float)$demand->principal_amount - (float)$allocated);
                        @endphp
                        <label class="demand-option" style="display:block;cursor:pointer">
                            <div class="demand-option-row">
                                <input type="radio" name="demand_id" value="{{ $demand->id }}">
                                <span style="font-weight:650">{{ $demand->demand_number }}</span>
                                <span class="muted" style="font-size:11px">· Due {{ $demand->due_date ? \Illuminate\Support\Carbon::parse($demand->due_date)->format('d M Y') : '–' }}</span>
                            </div>
                            <div class="demand-detail">
                                <span>Demanded: Rs. {{ number_format((float)$demand->principal_amount, 2, '.', ',') }}</span>
                                <span>Received: Rs. {{ number_format((float)$allocated, 2, '.', ',') }}</span>
                                <span style="color:#bd4d69;font-weight:650">Due: Rs. {{ number_format($dueBalance, 2, '.', ',') }}</span>
                            </div>
                            @if($demand->description)
                                <div style="font-size:11px;color:var(--muted);margin-top:3px">{{ $demand->description }}</div>
                            @endif
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Submit --}}
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a class="btn btn-outline" href="{{ route('bookings.show', $bookingRecord->id) }}">Cancel</a>
            <button type="submit" class="btn btn-primary" id="submitPayment">Save Payment</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    // Conditional fields based on payment mode
    const modeSelect = document.querySelector('#paymentMode');
    const chequeFields  = ['field-cheque-number', 'field-cheque-date', 'field-bank', 'field-branch'];
    const refFields     = ['field-reference', 'field-bank', 'field-branch'];
    const allConditional = [...new Set([...chequeFields, ...refFields])];

    function updateConditionals() {
        const mode = (modeSelect?.value || '').toLowerCase();
        allConditional.forEach(id => {
            document.getElementById(id)?.classList.remove('visible');
        });

        if (mode === 'cheque') {
            chequeFields.forEach(id => document.getElementById(id)?.classList.add('visible'));
        } else if (['neft','rtgs','imps','upi','online payment','bank transfer'].includes(mode)) {
            refFields.forEach(id => document.getElementById(id)?.classList.add('visible'));
        }
    }

    modeSelect?.addEventListener('change', updateConditionals);
    updateConditionals();

    // Demand option toggle
    document.querySelectorAll('.demand-option input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.demand-option').forEach(el => el.classList.remove('selected'));
            radio.closest('.demand-option').classList.add('selected');
        });
    });

    // Prevent double-submit
    document.querySelector('#paymentForm').addEventListener('submit', function() {
        const btn = document.querySelector('#submitPayment');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
    });
})();
</script>
@endpush
