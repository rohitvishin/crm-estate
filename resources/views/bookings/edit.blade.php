@extends('layouts.crm')

@section('title', 'Edit Booking · ' . $bookingRecord->booking_number)

@push('styles')
<style>
    .form-shell{background:#fff;border:1px solid var(--line);border-radius:13px;box-shadow:0 3px 15px #38305208;overflow:hidden}
    .section{border-bottom:1px solid var(--line)}.section:last-of-type{border-bottom:0}
    .section-head{display:flex;width:100%;align-items:center;gap:13px;padding:17px 21px;background:#fff;border:0;text-align:left;color:var(--ink);cursor:pointer}
    .section-head:hover{background:#fcfbfe}
    .section-number{display:grid;place-items:center;width:29px;height:29px;border-radius:9px;background:#f0edf8;color:#6d5fa2;font-weight:750;font-size:12px}
    .section-title{font-size:14px;font-weight:700}.section-hint{margin-left:4px;color:#a3a1b0;font-size:11px;font-weight:400}
    .chevron{margin-left:auto;color:#918da5;font-size:16px;transition:transform .2s}
    .section.open .chevron{transform:rotate(180deg)}
    .section-body{display:none;padding:2px 22px 24px}.section.open .section-body{display:block}
    .subhead{font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.075em;color:#7c7890;border-bottom:1px solid #efedf4;padding:9px 0;margin:4px 0 17px}
    .owner-card{border:1px solid #eeedf3;background:#fdfcff;padding:15px;border-radius:10px;margin:14px 0}
    .owner-card-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;color:#6d609e;font-weight:700}
    .currency-wrap{position:relative}.currency-wrap .control{padding-left:34px}
    .currency{position:absolute;left:11px;top:9px;color:#8c899b;font-size:12px}
    .derived{height:37px;border:1px solid #eeedf4;border-radius:7px;background:#f8f7fb;display:flex;align-items:center;padding:0 11px;font-weight:700;color:#6d609e}
    .callout{padding:9px 11px;background:#faf9fc;border-radius:7px;color:#8a8799;font-size:11px}
    .partner-fields{margin-top:14px}
    .search-select{position:relative}
    .search-results{display:none;position:absolute;z-index:3;left:0;right:0;top:42px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 10px 25px #24203920;max-height:220px;overflow:auto}
    .search-results.show{display:block}
    .search-result{padding:10px 12px;cursor:pointer;border-bottom:1px solid #f2f1f5}
    .search-result:hover{background:#f7f5fb}
    .search-result small{display:block;color:#9996a8;margin-top:2px}
    .footer-bar{display:flex;align-items:center;justify-content:flex-end;gap:13px;padding:17px 21px;border-top:1px solid var(--line);background:#fdfcff}
    .toggle-wrap{display:flex;align-items:center;gap:8px;color:#69667b;font-size:11px;font-weight:700;letter-spacing:.06em}
    .switch{position:relative;width:36px;height:20px;display:inline-block}
    .switch input{opacity:0;width:0;height:0}
    .slider{position:absolute;inset:0;background:#d7d5df;border-radius:20px;cursor:pointer;transition:.2s}
    .slider:before{content:'';position:absolute;width:14px;height:14px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px #0002}
    .switch input:checked+.slider{background:#7568ad}
    .switch input:checked+.slider:before{transform:translateX(16px)}
    .input-with-action{display:flex;gap:7px}
    .check-line{height:37px;display:flex;align-items:center;gap:7px;color:#6f6c81;font-size:11px}
    .check-line input{accent-color:var(--accent)}
    .muted-note{color:#9996a8;font-size:11px;margin-top:6px}
</style>
@endpush

@section('content')
    @php $customerName = trim($bookingRecord->first_name . ' ' . $bookingRecord->last_name); @endphp

    <div class="crumb"><a href="{{ route('bookings.index') }}" style="color:inherit;text-decoration:none">Bookings</a> / <a href="{{ route('bookings.show', $bookingRecord->id) }}" style="color:inherit;text-decoration:none">{{ $bookingRecord->booking_number }}</a> / Edit</div>
    <div class="title-row">
        <div>
            <h1>Edit Booking</h1>
            <p>{{ $bookingRecord->booking_number }} · {{ $customerName }}</p>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="{{ route('bookings.show', $bookingRecord->id) }}">← Cancel</a>
        </div>
    </div>

    <form id="editBookingForm" method="POST" action="{{ route('bookings.update', $bookingRecord->id) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <div class="form-shell">
            {{-- ── 01 Owner Details ────────────────────────────────────── --}}
            <section class="section open" id="sec-owner">
                <button type="button" class="section-head" aria-expanded="true">
                    <span class="section-number">01</span>
                    <span class="section-title">Owner Details</span>
                    <span class="section-hint">Primary owner and co-applicants</span>
                    <span class="chevron">⌄</span>
                </button>
                <div class="section-body">
                    @php $primary = $applicants->firstWhere('applicant_type', 'primary'); @endphp
                    <div class="owner-card" style="border-color:#e4e0ef">
                        <div class="owner-card-head"><span>Primary Owner <span class="required">*</span></span></div>
                        <div class="grid">
                            <div class="field">
                                <label class="field-label">Name <span class="required">*</span></label>
                                <input class="control" name="owner[name]" required
                                    value="{{ old('owner.name', trim(($primary->first_name ?? '') . ' ' . ($primary->last_name ?? ''))) }}"
                                    placeholder="Full name">
                            </div>
                            <div class="field">
                                <label class="field-label">Email <span class="required">*</span></label>
                                <input class="control" type="email" name="owner[email]" required
                                    value="{{ old('owner.email', $primary->email ?? $bookingRecord->email ?? '') }}"
                                    placeholder="name@example.com">
                                <label class="check-line"><input type="checkbox" name="owner[send_demand_email]" value="1"
                                    @checked(old('owner.send_demand_email', $bookingRecord->send_demand_email ?? false))> Send Demand</label>
                            </div>
                            <div class="field">
                                <label class="field-label">Mobile <span class="required">*</span></label>
                                <input class="control" type="tel" name="owner[mobile]" required
                                    value="{{ old('owner.mobile', $primary->phone ?? $bookingRecord->phone ?? '') }}"
                                    placeholder="Mobile number">
                                <label class="check-line"><input type="checkbox" name="owner[send_demand_mobile]" value="1"
                                    @checked(old('owner.send_demand_mobile', $bookingRecord->send_demand_mobile ?? false))> Send Demand (WhatsApp)</label>
                            </div>
                            <div class="field">
                                <label class="field-label">Date of Birth</label>
                                <input class="control" type="date" name="owner[date_of_birth]"
                                    value="{{ old('owner.date_of_birth', $primary->date_of_birth ?? '') }}">
                            </div>
                            <div class="field">
                                <label class="field-label">PAN Card Number</label>
                                <input class="control" name="owner[pan_number]" maxlength="10"
                                    style="text-transform:uppercase"
                                    value="{{ old('owner.pan_number', $primary->pan_number ?? '') }}"
                                    placeholder="ABCDE1234F">
                            </div>
                            <div class="field">
                                <label class="field-label">PAN Card Document</label>
                                <input class="control" type="file" name="owner[pan_document]" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="field">
                                <label class="field-label">Aadhaar Card Document</label>
                                <input class="control" type="file" name="owner[aadhaar_document]" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="field">
                                <label class="field-label">Owner Photo</label>
                                <input class="control" type="file" name="owner[photo]" accept="image/jpeg,image/png">
                            </div>
                            <div class="field">
                                <label class="field-label">Mobile (Office)</label>
                                <input class="control" type="tel" name="owner[office_mobile]"
                                    value="{{ old('owner.office_mobile', $primary->office_mobile ?? $bookingRecord->office_mobile ?? '') }}"
                                    placeholder="Office number">
                            </div>
                            <div class="field">
                                <label class="field-label">Mobile (Residence)</label>
                                <input class="control" type="tel" name="owner[resident_mobile]"
                                    value="{{ old('owner.resident_mobile', $primary->resident_mobile ?? $bookingRecord->resident_mobile ?? '') }}"
                                    placeholder="Residential number">
                            </div>
                            <div class="field span2">
                                <label class="field-label">Address <span class="required">*</span></label>
                                <textarea class="control textarea" name="owner[address]" required
                                    placeholder="Full postal address">{{ old('owner.address', $primary->address ?? $bookingRecord->address ?? '') }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Co-applicants --}}
                    <div id="additionalOwners">
                        @foreach($applicants->where('applicant_type', 'co_applicant') as $i => $coApp)
                            <div class="owner-card co-owner">
                                <div class="owner-card-head">
                                    <span>Additional Owner {{ $i + 1 }}</span>
                                    <button type="button" class="btn btn-danger remove-owner" style="padding:5px 10px;font-size:11px">− Remove</button>
                                </div>
                                <div class="grid">
                                    <div class="field"><label class="field-label">Name <span class="required">*</span></label>
                                        <input class="control" required name="additional_owners[{{ $i }}][name]"
                                            value="{{ trim($coApp->first_name . ' ' . $coApp->last_name) }}"
                                            placeholder="Full name"></div>
                                    <div class="field"><label class="field-label">Email</label>
                                        <input class="control" type="email" name="additional_owners[{{ $i }}][email]"
                                            value="{{ $coApp->email }}" placeholder="name@example.com"></div>
                                    <div class="field"><label class="field-label">Mobile <span class="required">*</span></label>
                                        <input class="control" type="tel" required name="additional_owners[{{ $i }}][mobile]"
                                            value="{{ $coApp->phone }}" placeholder="Mobile number"></div>
                                    <div class="field"><label class="field-label">Date of Birth</label>
                                        <input class="control" type="date" name="additional_owners[{{ $i }}][date_of_birth]"
                                            value="{{ $coApp->date_of_birth }}"></div>
                                    <div class="field span2"><label class="field-label">Address</label>
                                        <textarea class="control textarea" name="additional_owners[{{ $i }}][address]"
                                            placeholder="Address">{{ $coApp->address }}</textarea></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="addOwner" class="btn btn-soft">＋ Add another owner</button>
                </div>
            </section>

            {{-- ── 02 Booking Details (read-only info) ──────────────────── --}}
            <section class="section" id="sec-booking">
                <button type="button" class="section-head" aria-expanded="false">
                    <span class="section-number">02</span>
                    <span class="section-title">Booking Details</span>
                    <span class="section-hint">Unit and payment scheme</span>
                    <span class="chevron">⌄</span>
                </button>
                <div class="section-body">
                    <div class="callout" style="margin-bottom:14px">Unit and payment scheme changes require a separate workflow to preserve existing payment schedules. Contact your admin to reassign a unit.</div>
                    <div class="grid">
                        <div class="field">
                            <label class="field-label">Project</label>
                            <input class="control" readonly value="{{ $bookingRecord->project_name }}{{ $bookingRecord->project_code ? ' · '.$bookingRecord->project_code : '' }}">
                        </div>
                        <div class="field">
                            <label class="field-label">Unit Number</label>
                            <input class="control" readonly value="{{ $bookingRecord->unit_number }}{{ $bookingRecord->tower_name ? ' · '.$bookingRecord->tower_name : '' }}">
                        </div>
                        <div class="field">
                            <label class="field-label">Payment Scheme</label>
                            <input class="control" readonly value="{{ $bookingRecord->payment_scheme_name ?: '–' }}">
                        </div>
                        <div class="field">
                            <label class="field-label">Funding Source</label>
                            <select class="control" name="funding_source">
                                <option value="">Select funding source</option>
                                @foreach($fundingSources as $source)
                                    <option @selected(old('funding_source', $bookingRecord->funding_source) === $source)>{{ $source }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── 03 Amount Details ─────────────────────────────────────── --}}
            <section class="section" id="sec-amount">
                <button type="button" class="section-head" aria-expanded="false">
                    <span class="section-number">03</span>
                    <span class="section-title">Amount Details</span>
                    <span class="section-hint">Pricing and financial terms</span>
                    <span class="chevron">⌄</span>
                </button>
                <div class="section-body">
                    <div class="subhead">Financial Values</div>
                    <div class="grid">
                        <div class="field">
                            <label class="field-label">Agreement Value <span class="required">*</span></label>
                            <div class="currency-wrap"><span class="currency">Rs.</span>
                            <input class="control" type="number" min="0" step="0.01" name="pricing[agreement_value]" id="agreementValue" required
                                value="{{ old('pricing.agreement_value', $bookingRecord->agreement_value) }}"></div>
                        </div>
                        <div class="field">
                            <label class="field-label">TDS Amount <span class="required">*</span></label>
                            <div class="currency-wrap"><span class="currency">Rs.</span>
                            <input class="control" type="number" min="0" step="0.01" name="pricing[tds_amount]" required
                                value="{{ old('pricing.tds_amount', $bookingRecord->tds_amount) }}"></div>
                        </div>
                        <div class="field">
                            <label class="field-label">GST Amount <span class="required">*</span></label>
                            <div class="currency-wrap"><span class="currency">Rs.</span>
                            <input class="control" type="number" min="0" step="0.01" name="pricing[gst_amount]" required
                                value="{{ old('pricing.gst_amount', $bookingRecord->gst_amount) }}"></div>
                        </div>
                        <div class="field">
                            <label class="field-label">Other Charges <span class="required">*</span></label>
                            <div class="currency-wrap"><span class="currency">Rs.</span>
                            <input class="control" type="number" min="0" step="0.01" name="pricing[other_charges]" required
                                value="{{ old('pricing.other_charges', $bookingRecord->additional_charges) }}"></div>
                        </div>
                        <div class="field">
                            <label class="field-label">Other Charges GST <span class="required">*</span></label>
                            <div class="currency-wrap"><span class="currency">Rs.</span>
                            <input class="control" type="number" min="0" step="0.01" name="pricing[other_charges_gst]" required
                                value="{{ old('pricing.other_charges_gst', $bookingRecord->other_charges_gst) }}"></div>
                        </div>
                        <div class="field">
                            <label class="field-label">Stamp Duty % <span class="required">*</span></label>
                            <input class="control" type="number" min="0" max="100" step="0.0001" name="pricing[stamp_duty_percentage]" id="stampPercentage" required
                                value="{{ old('pricing.stamp_duty_percentage', $bookingRecord->stamp_duty_percentage) }}">
                        </div>
                        <div class="field">
                            <label class="field-label">Stamp Duty Charges</label>
                            <div class="derived" id="stampAmount">Rs. {{ number_format((float) $bookingRecord->stamp_duty_amount, 2, '.', ',') }}</div>
                        </div>
                        <div class="field">
                            <label class="field-label">Display Agreement Value</label>
                            <div class="derived" id="displayAgreement">Rs. {{ number_format((float) $bookingRecord->display_agreement_value, 2, '.', ',') }}</div>
                        </div>
                    </div>
                    <div class="callout" style="margin:13px 0 22px">
                        Changing financial values will update the booking record and audit trail. Existing demands and receipts are not automatically revised.
                    </div>
                    <div class="grid" style="margin-top:14px">
                        <div class="field">
                            <label class="field-label">Booking Purpose</label>
                            <select class="control" name="booking_purpose">
                                <option value="">Select purpose</option>
                                @foreach(['Self use', 'Investment', 'Other'] as $purpose)
                                    <option @selected(old('booking_purpose', $bookingRecord->booking_purpose) === $purpose)>{{ $purpose }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field span3">
                            <label class="field-label">Payment Terms</label>
                            <textarea class="control textarea" name="payment_terms" placeholder="Enter agreed payment terms">{{ old('payment_terms', $bookingRecord->payment_terms) }}</textarea>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── 04 Channel Partner ───────────────────────────────────── --}}
            <section class="section" id="sec-partner">
                <button type="button" class="section-head" aria-expanded="false">
                    <span class="section-number">04</span>
                    <span class="section-title">Channel Partner</span>
                    <span class="section-hint">Optional partner association</span>
                    <span class="chevron">⌄</span>
                </button>
                <div class="section-body">
                    <div class="grid">
                        <div class="field span2">
                            <label class="field-label">Select from existing partners</label>
                            <div class="search-select">
                                <input class="control" id="partnerSearch"
                                    placeholder="Search partners…"
                                    autocomplete="off"
                                    value="{{ $bookingRecord->channel_partner_name ?? '' }}">
                                <input type="hidden" name="channel_partner_id" id="partnerId"
                                    value="{{ old('channel_partner_id', $bookingRecord->channel_partner_id ?? '') }}">
                                <div id="partnerResults" class="search-results"></div>
                            </div>
                        </div>
                    </div>
                    <div id="selectedPartnerSummary" class="callout" style="display:{{ $bookingRecord->channel_partner_name ? 'block' : 'none' }};margin-top:12px">
                        @if($bookingRecord->channel_partner_name)
                            Partner: <strong>{{ $bookingRecord->channel_partner_name }}</strong>
                            @if($bookingRecord->channel_partner_firm) · {{ $bookingRecord->channel_partner_firm }}@endif
                        @endif
                    </div>
                    <div class="partner-fields">
                        <div class="subhead">New Partner / Update Details</div>
                        <div class="grid">
                            <div class="field"><label class="field-label">Agent Name</label>
                                <input class="control" name="new_partner[agent_name]"
                                    value="{{ old('new_partner.agent_name', $bookingRecord->channel_partner_name ?? '') }}"
                                    placeholder="Agent name"></div>
                            <div class="field"><label class="field-label">Firm Name</label>
                                <input class="control" name="new_partner[firm_name]"
                                    value="{{ old('new_partner.firm_name', $bookingRecord->channel_partner_firm ?? '') }}"
                                    placeholder="Firm name"></div>
                            <div class="field"><label class="field-label">Contact Number</label>
                                <input class="control" type="tel" name="new_partner[contact_number]"
                                    value="{{ old('new_partner.contact_number', $bookingRecord->channel_partner_contact ?? '') }}"
                                    placeholder="Contact number"></div>
                            <div class="field"><label class="field-label">Email</label>
                                <input class="control" type="email" name="new_partner[email]"
                                    value="{{ old('new_partner.email', $bookingRecord->channel_partner_email ?? '') }}"
                                    placeholder="name@example.com"></div>
                            <div class="field span2"><label class="field-label">Address</label>
                                <textarea class="control textarea" name="new_partner[address]"
                                    placeholder="Partner address">{{ old('new_partner.address', $bookingRecord->channel_partner_address ?? '') }}</textarea></div>
                            <div class="field"><label class="field-label">RERA Number</label>
                                <input class="control" name="new_partner[broker_rera_number]"
                                    value="{{ old('new_partner.broker_rera_number', $bookingRecord->channel_partner_rera ?? '') }}"
                                    placeholder="RERA registration"></div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="footer-bar">
                <label class="toggle-wrap">REGISTERED?
                    <span class="switch">
                        <input type="checkbox" name="is_registered" value="1" id="registeredToggle"
                            @checked(old('is_registered', $bookingRecord->is_registered))>
                        <span class="slider"></span>
                    </span>
                </label>
                <a href="{{ route('bookings.show', $bookingRecord->id) }}" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary" id="saveButton">Save Changes</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // Accordion
    document.querySelectorAll('.section-head').forEach(btn => {
        btn.addEventListener('click', () => {
            const sec = btn.closest('.section');
            const open = sec.classList.toggle('open');
            btn.setAttribute('aria-expanded', String(open));
        });
    });

    // Add/remove co-owners
    let coOwnerCount = {{ $applicants->where('applicant_type','co_applicant')->count() }};

    document.querySelector('#addOwner').addEventListener('click', () => {
        const idx = coOwnerCount++;
        const card = document.createElement('div');
        card.className = 'owner-card co-owner';
        card.innerHTML = `<div class="owner-card-head"><span>Additional Owner ${document.querySelectorAll('.co-owner').length + 1}</span>
            <button type="button" class="btn btn-danger remove-owner" style="padding:5px 10px;font-size:11px">− Remove</button></div>
            <div class="grid">
                <div class="field"><label class="field-label">Name <span class="required">*</span></label>
                    <input class="control" required name="additional_owners[${idx}][name]" placeholder="Full name"></div>
                <div class="field"><label class="field-label">Email</label>
                    <input class="control" type="email" name="additional_owners[${idx}][email]" placeholder="name@example.com"></div>
                <div class="field"><label class="field-label">Mobile <span class="required">*</span></label>
                    <input class="control" type="tel" required name="additional_owners[${idx}][mobile]" placeholder="Mobile number"></div>
                <div class="field"><label class="field-label">Date of Birth</label>
                    <input class="control" type="date" name="additional_owners[${idx}][date_of_birth]"></div>
                <div class="field span2"><label class="field-label">Address</label>
                    <textarea class="control textarea" name="additional_owners[${idx}][address]" placeholder="Address"></textarea></div>
            </div>`;
        document.querySelector('#additionalOwners').appendChild(card);
        card.querySelector('.remove-owner').addEventListener('click', () => card.remove());
    });

    document.querySelectorAll('.remove-owner').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('.co-owner').remove());
    });

    // Stamp duty + display agreement value recalculation
    const agreementInput = document.querySelector('#agreementValue');
    const stampInput = document.querySelector('#stampPercentage');
    const stampDisplay = document.querySelector('#stampAmount');
    const displayAgreement = document.querySelector('#displayAgreement');

    function recalc() {
        const base = parseFloat(agreementInput?.value || 0);
        const gst  = parseFloat(document.querySelector('[name="pricing[gst_amount]"]')?.value || 0);
        const oc   = parseFloat(document.querySelector('[name="pricing[other_charges]"]')?.value || 0);
        const ocg  = parseFloat(document.querySelector('[name="pricing[other_charges_gst]"]')?.value || 0);
        const pct  = parseFloat(stampInput?.value || 0);
        const stamp = Math.round(base * pct) / 100;
        if (stampDisplay) stampDisplay.textContent = 'Rs. ' + stamp.toLocaleString('en-IN', {minimumFractionDigits:2});
        const display = base + gst + oc + ocg + stamp;
        if (displayAgreement) displayAgreement.textContent = 'Rs. ' + display.toLocaleString('en-IN', {minimumFractionDigits:2});
    }

    ['#agreementValue','[name="pricing[tds_amount]"]','[name="pricing[gst_amount]"]',
     '[name="pricing[other_charges]"]','[name="pricing[other_charges_gst]"]','#stampPercentage']
        .forEach(sel => document.querySelector(sel)?.addEventListener('input', recalc));

    // Partner search
    const partnerSearch = document.querySelector('#partnerSearch');
    const partnerResults = document.querySelector('#partnerResults');
    const partnerId = document.querySelector('#partnerId');
    const partnerSummary = document.querySelector('#selectedPartnerSummary');

    let partnerDebounce;
    partnerSearch?.addEventListener('input', () => {
        clearTimeout(partnerDebounce);
        const q = partnerSearch.value.trim();
        if (q.length < 2) { partnerResults.classList.remove('show'); return; }
        partnerDebounce = setTimeout(async () => {
            const res = await fetch(`/api/channel-partners?q=${encodeURIComponent(q)}`, {headers:{'X-CSRF-TOKEN':csrf}});
            const data = await res.json();
            if (!data.length) { partnerResults.classList.remove('show'); return; }
            partnerResults.innerHTML = data.map(p =>
                `<div class="search-result" data-id="${p.id}" data-name="${p.agent_name}">${p.agent_name}<small>${p.firm_name||''} ${p.contact_number||''}</small></div>`
            ).join('');
            partnerResults.classList.add('show');
        }, 300);
    });

    partnerResults?.addEventListener('click', e => {
        const result = e.target.closest('.search-result');
        if (!result) return;
        partnerSearch.value = result.dataset.name;
        partnerId.value = result.dataset.id;
        partnerSummary.textContent = 'Partner: ' + result.dataset.name;
        partnerSummary.style.display = 'block';
        partnerResults.classList.remove('show');
    });

    document.addEventListener('click', e => {
        if (!partnerSearch?.contains(e.target) && !partnerResults?.contains(e.target)) {
            partnerResults?.classList.remove('show');
        }
    });

    // Prevent double-submit
    document.querySelector('#editBookingForm').addEventListener('submit', function() {
        const btn = document.querySelector('#saveButton');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
    });
})();
</script>
@endpush
