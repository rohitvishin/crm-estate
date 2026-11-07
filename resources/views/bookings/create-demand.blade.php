@extends('layouts.crm')

@section('title', 'Create Demand · ' . $bookingRecord->booking_number)

@push('styles')
<style>
    .demand-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:22px;margin-bottom:16px}
    .demand-card h2{font-size:14px;font-weight:750;margin:0 0 16px;color:#514a91}
    .booking-meta{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;background:#f8f7fc;padding:14px;border-radius:8px;margin-bottom:20px}
    .bm-item .bm-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:3px}
    .bm-item .bm-value{font-size:13px;font-weight:650}
    .schedule-option{border:1px solid var(--line);border-radius:8px;padding:12px;margin-bottom:8px;cursor:pointer;transition:border-color .12s,background .12s}
    .schedule-option:hover,.schedule-option.selected{border-color:#9284c1;background:#f8f7fc}
    .schedule-label{display:flex;align-items:center;gap:10px;font-weight:650;cursor:pointer}
    .schedule-label input{accent-color:var(--accent)}
    .schedule-detail{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;margin-top:6px;font-size:11px;color:var(--muted)}
    .preview-box{background:#f0faf5;border:1px solid #b6e5d2;border-radius:10px;padding:16px;margin-top:14px}
    .preview-box h3{font-size:12px;font-weight:750;text-transform:uppercase;letter-spacing:.07em;color:#138a64;margin:0 0 12px}
    .preview-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
    .preview-row{display:flex;justify-content:space-between;font-size:12px;padding:4px 0}
    .preview-total{display:flex;justify-content:space-between;font-size:14px;font-weight:750;padding:8px 0;border-top:1px solid #b6e5d2;margin-top:6px}
    .currency-wrap{position:relative}.currency-wrap .control{padding-left:34px}
    .currency{position:absolute;left:11px;top:9px;color:#8c899b;font-size:12px}
    @media(max-width:760px){.booking-meta{grid-template-columns:1fr 1fr}}
</style>
@endpush

@section('content')
    @php $customerName = trim($bookingRecord->first_name . ' ' . $bookingRecord->last_name); @endphp

    <div class="crumb">
        <a href="{{ route('bookings.index') }}" style="color:inherit;text-decoration:none">Bookings</a> /
        <a href="{{ route('bookings.show', $bookingRecord->id) }}" style="color:inherit;text-decoration:none">{{ $bookingRecord->booking_number }}</a> /
        Create Demand
    </div>
    <div class="title-row">
        <div>
            <h1>Create New Demand</h1>
            <p>{{ $bookingRecord->booking_number }} · {{ $customerName }}</p>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="{{ route('bookings.show', $bookingRecord->id) }}">← Back</a>
        </div>
    </div>

    {{-- Booking Meta --}}
    <div class="booking-meta">
        <div class="bm-item">
            <div class="bm-label">Booking No</div>
            <div class="bm-value">{{ $bookingRecord->booking_number }}</div>
        </div>
        <div class="bm-item">
            <div class="bm-label">Customer</div>
            <div class="bm-value">{{ $customerName }}</div>
        </div>
        <div class="bm-item">
            <div class="bm-label">Unit</div>
            <div class="bm-value">{{ $bookingRecord->unit_number }} · {{ $bookingRecord->project_name }}</div>
        </div>
        <div class="bm-item">
            <div class="bm-label">Agreement Value</div>
            <div class="bm-value">Rs. {{ number_format((float) ($bookingRecord->display_agreement_value ?: $bookingRecord->agreement_value), 2, '.', ',') }}</div>
        </div>
        <div class="bm-item">
            <div class="bm-label">Payment Scheme</div>
            <div class="bm-value">{{ $bookingRecord->payment_scheme_name ?: '–' }}</div>
        </div>
        <div class="bm-item">
            <div class="bm-label">Booking Date</div>
            <div class="bm-value">{{ \Illuminate\Support\Carbon::parse($bookingRecord->booking_date)->format('d M Y') }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('bookings.demands.store', $bookingRecord->id) }}" id="demandForm" novalidate>
        @csrf

        {{-- Schedule Selection --}}
        <div class="demand-card">
            <h2>Select Payment Milestone</h2>
            @if($eligibleSchedules->isEmpty())
                <div class="empty">
                    All payment milestones already have demands raised, or no payment schedule is configured for this booking.
                </div>
            @else
                @foreach($eligibleSchedules as $schedule)
                    <div class="schedule-option" id="opt-{{ $schedule->id }}">
                        <label class="schedule-label">
                            <input type="radio" name="schedule_id" value="{{ $schedule->id }}"
                                @checked(old('schedule_id') == $schedule->id)>
                            <span>{{ $schedule->description ?: 'Milestone #'.$schedule->installment_number }}</span>
                            @if($schedule->percentage)
                                <span class="pill" style="font-size:10px">{{ number_format((float)$schedule->percentage, 2) }}%</span>
                            @endif
                        </label>
                        <div class="schedule-detail">
                            <span>Principal: Rs. {{ number_format((float)$schedule->principal_amount, 2, '.', ',') }}</span>
                            <span>Tax: Rs. {{ number_format((float)$schedule->tax_amount, 2, '.', ',') }}</span>
                            <span>Total: Rs. {{ number_format((float)$schedule->total_amount, 2, '.', ',') }}</span>
                            @if($schedule->due_date)
                                <span>Due: {{ \Illuminate\Support\Carbon::parse($schedule->due_date)->format('d M Y') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
                @error('schedule_id')<div class="error">{{ $message }}</div>@enderror
            @endif

            {{-- Preview box (populated by JS) --}}
            <div class="preview-box" id="demandPreview" style="display:none">
                <h3>Demand Preview</h3>
                <div class="preview-grid" id="previewContent"></div>
                <div class="preview-total">
                    <span>Total Demand Amount</span>
                    <span id="previewTotal" style="color:#138a64">–</span>
                </div>
            </div>
        </div>

        {{-- Demand Dates --}}
        <div class="demand-card">
            <h2>Demand Dates</h2>
            <div class="grid">
                <div class="field">
                    <label>Demand Date <span class="required">*</span></label>
                    <input class="control" type="date" name="demand_date" required
                        value="{{ old('demand_date', now()->toDateString()) }}">
                    @error('demand_date')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label>Due Date <span class="required">*</span></label>
                    <input class="control" type="date" name="due_date" id="dueDate" required
                        value="{{ old('due_date', now()->addDays(15)->toDateString()) }}">
                    @error('due_date')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field span2">
                    <label>Remarks</label>
                    <textarea class="control textarea" name="remarks" placeholder="Optional remarks for this demand">{{ old('remarks') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a class="btn btn-outline" href="{{ route('bookings.show', $bookingRecord->id) }}">Cancel</a>
            <button type="submit" class="btn btn-primary" id="submitDemand"
                @if($eligibleSchedules->isEmpty()) disabled @endif>
                Generate Demand
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const bookingId = {{ $bookingRecord->id }};
    const previewBox = document.getElementById('demandPreview');
    const previewContent = document.getElementById('previewContent');
    const previewTotal = document.getElementById('previewTotal');
    const dueDate = document.getElementById('dueDate');

    function fmt(val) {
        return 'Rs. ' + parseFloat(val).toLocaleString('en-IN', {minimumFractionDigits: 2});
    }

    async function loadPreview(scheduleId) {
        try {
            const res = await fetch(`/api/bookings/${bookingId}/demand-preview?schedule_id=${scheduleId}`);
            if (!res.ok) return;
            const data = await res.json();

            previewContent.innerHTML = `
                <div class="preview-row"><span>Principal Amount</span><span>${fmt(data.principal_amount)}</span></div>
                <div class="preview-row"><span>GST (${data.tax_rate}%)</span><span>${fmt(data.tax_amount)}</span></div>
                <div class="preview-row"><span>Other Charges</span><span>${fmt(data.other_charges)}</span></div>
                <div class="preview-row"><span>Interest</span><span>${fmt(data.interest_amount)}</span></div>
            `;
            previewTotal.textContent = fmt(data.total_amount);
            if (data.due_date && dueDate) dueDate.value = data.due_date;
            previewBox.style.display = 'block';
        } catch (e) {
            previewBox.style.display = 'none';
        }
    }

    document.querySelectorAll('input[name="schedule_id"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.schedule-option').forEach(el => el.classList.remove('selected'));
            radio.closest('.schedule-option').classList.add('selected');
            loadPreview(radio.value);
        });

        // Restore selection on page load (after validation error)
        if (radio.checked) {
            radio.closest('.schedule-option').classList.add('selected');
            loadPreview(radio.value);
        }
    });

    // Prevent double-submit
    document.querySelector('#demandForm').addEventListener('submit', function() {
        const btn = document.querySelector('#submitDemand');
        if (btn) { btn.disabled = true; btn.textContent = 'Generating…'; }
    });
})();
</script>
@endpush
