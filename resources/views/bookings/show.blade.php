@extends('layouts.crm')

@section('title', $bookingRecord->booking_number . ' · Booking Details')

@push('styles')
<style>
    /* ── Booking header ── */
    .booking-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px}
    .booking-header-left{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
    .booking-header-left h1{font-size:22px;letter-spacing:-.04em;margin:0;font-weight:720}
    .booking-header-actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap}

    /* ── Tab navigation ── */
    .tab-nav{display:flex;gap:0;border-bottom:2px solid var(--line);margin-bottom:20px}
    .tab-nav a{padding:10px 16px;font-size:13px;font-weight:600;color:var(--muted);text-decoration:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:color .15s,border-color .15s}
    .tab-nav a:hover{color:var(--ink)}
    .tab-nav a.active{color:#514a91;border-bottom-color:#514a91}

    /* ── Tab panels ── */
    .tab-panel{display:none}.tab-panel.active{display:block}

    /* ── Owner card ── */
    .owner-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px}
    .owner-card-block{border:1px solid var(--line);border-radius:10px;padding:16px}
    .owner-card-block .owner-tag{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:12px}
    .detail-row{margin-bottom:12px}
    .detail-row .detail-label{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:3px}
    .detail-row .detail-value{font-size:13px;font-weight:600;color:var(--ink)}
    .detail-row .detail-value.muted{color:var(--muted);font-weight:400}

    /* ── Agreement detail block ── */
    .agreement-block{background:#fff;border:1px solid var(--line);border-radius:10px;padding:16px}
    .agreement-block .agreement-title{font-size:13px;font-weight:750;color:var(--ink);margin-bottom:14px}
    .amount-row{display:grid;grid-template-columns:1fr 1fr;gap:8px 16px;margin-bottom:6px}
    .amount-item .amount-label{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:2px}
    .amount-item .amount-value{font-size:13px;font-weight:700;color:var(--ink)}
    .amount-item .amount-value.large{font-size:16px;letter-spacing:-.02em}
    .amount-item .amount-sub{font-size:10px;color:var(--muted)}
    .amount-divider{border:0;border-top:1px solid var(--line);margin:10px 0}

    /* ── Summary stat tiles ── */
    .summary-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px}
    .summary-stat{padding:14px 16px;border:1px solid var(--line);border-radius:10px;background:#fff}
    .summary-stat.highlight{background:#f0faf5;border-color:#b6e5d2}
    .summary-stat.warning{background:#fff5f7;border-color:#f5c0cc}
    .summary-stat .ss-label{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px}
    .summary-stat .ss-value{font-size:20px;font-weight:760;letter-spacing:-.03em;color:var(--ink)}
    .summary-stat.highlight .ss-value{color:#138a64}
    .summary-stat.warning .ss-value{color:#bd4d69}

    /* ── Payment history table action buttons ── */
    .tbl-action{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:6px;border:1px solid var(--line);color:var(--muted);text-decoration:none;font-size:14px;background:#fff;cursor:pointer;transition:background .12s,color .12s}
    .tbl-action:hover{background:#f0edf8;color:#514a91;border-color:#c4bde4}

    /* ── Demand history specific ── */
    .demand-filters{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px}
    .demand-filters select{border:1px solid var(--line);border-radius:7px;padding:6px 9px;font:inherit;font-size:12px;color:var(--ink);background:#fff}
    .demand-filters label{font-size:12px;font-weight:600;color:var(--muted)}

    /* ── Notes ── */
    .notes-form{border:1px solid var(--line);border-radius:10px;padding:18px;margin-bottom:20px}
    .notes-form h3{font-size:14px;font-weight:750;margin:0 0 14px}
    .notes-history-table th,.notes-history-table td{font-size:12px}

    /* ── Documents locked ── */
    .doc-locked{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:50px 20px;text-align:center;border:1px solid var(--line);border-radius:10px;background:#faf9fc}
    .doc-locked .doc-lock-icon{font-size:42px;color:#dddbe8;margin-bottom:14px}
    .doc-locked .doc-lock-title{font-size:14px;font-weight:750;color:#bd4d69;margin-bottom:6px}
    .doc-locked .doc-lock-desc{font-size:12px;color:var(--muted)}

    /* ── Section heading row ── */
    .section-title-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
    .section-title-row h2{font-size:14px;font-weight:750;color:#514a91;margin:0}

    /* ── Misc ── */
    .pill.pending{background:#f0edf8;color:#695d9d}
    .pill.reserved{background:#fff5e9;color:#9b6418}
    .pill.active{background:#eaf7f1;color:#16764f}
    .pill.cancelled{background:#f2f1f5;color:#777489}
    .pill.transferred{background:#e8f0fe;color:#2c5fbd}

    .btn-sm{padding:6px 10px;font-size:11px;font-weight:650}

    @media(max-width:1000px){.owner-grid{grid-template-columns:1fr 1fr}.summary-stats{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:760px){.owner-grid{grid-template-columns:1fr}.booking-header{flex-direction:column;align-items:flex-start}.summary-stats{grid-template-columns:1fr 1fr}}
</style>
@endpush

@section('content')
    @php
        $customerName = trim($bookingRecord->first_name . ' ' . $bookingRecord->last_name);
        $statusSlug = str($bookingRecord->booking_status)->slug('_');
        $statusLabel = str($bookingRecord->booking_status)->replace('_', ' ')->title();
        $activeTab = request('tab', session('_tab', 'details'));
        $tabs = ['details' => 'Details', 'payment-history' => 'Payment History', 'demand-history' => 'Demand History', 'notes' => 'Notes', 'documents' => 'Documents'];
    @endphp

    <div class="crumb">Workspace / <a href="{{ route('bookings.index') }}" style="color:inherit;text-decoration:none">Bookings</a> / {{ $bookingRecord->booking_number }}</div>

    {{-- Booking Header --}}
    <div class="booking-header">
        <div class="booking-header-left">
            <h1>{{ $bookingRecord->unit_number }} | {{ $customerName }}</h1>
            <span class="pill {{ $statusSlug }}">{{ $statusLabel }}</span>
        </div>
        <div class="booking-header-actions">
            @if(auth()->user()->hasPermission('bookings.create'))
                <a class="btn btn-outline btn-sm" href="{{ route('bookings.edit', $bookingRecord->id) }}">Edit</a>
                <a class="btn btn-primary btn-sm" href="{{ route('bookings.record-payment', $bookingRecord->id) }}">Record payment</a>
                <a class="btn btn-outline btn-sm" href="{{ route('bookings.create-demand', $bookingRecord->id) }}">Create new Demand</a>
            @endif
            <button class="btn btn-outline btn-sm" type="button">Disable Demand</button>
            <button class="btn btn-outline btn-sm" type="button">Welcome Letter</button>
            <button class="btn btn-outline btn-sm" type="button">Print Booking</button>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <nav class="tab-nav" aria-label="Booking sections">
        @foreach($tabs as $slug => $label)
            <a href="#{{ $slug }}" class="tab-link {{ $activeTab === $slug ? 'active' : '' }}" data-tab="{{ $slug }}">{{ $label }}</a>
        @endforeach
    </nav>

    {{-- ════════════════════════════════════════════════════════════════ --}}
    {{-- TAB: DETAILS                                                      --}}
    {{-- ════════════════════════════════════════════════════════════════ --}}
    <div class="tab-panel {{ $activeTab === 'details' ? 'active' : '' }}" id="tab-details">

        {{-- Main Applicant heading + Send Sign Link --}}
        <div class="section-title-row" style="margin-bottom:16px">
            <h2>Main Applicant</h2>
            <button class="btn btn-outline btn-sm" type="button">✍ Send Sign Link</button>
        </div>

        <div class="owner-grid">
            {{-- ── Owner 1 (primary customer) ── --}}
            <div class="owner-card-block">
                <div class="owner-tag">Owner 1</div>
                <div class="detail-row">
                    <div class="detail-label">Name</div>
                    <div class="detail-value">{{ $customerName ?: '–' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Email</div>
                    <div class="detail-value">{{ $bookingRecord->email ?: '–' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Mobile</div>
                    <div class="detail-value">{{ $bookingRecord->phone ?: '–' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">DOB</div>
                    <div class="detail-value">
                        @if($bookingRecord->date_of_birth)
                            {{ \Illuminate\Support\Carbon::parse($bookingRecord->date_of_birth)->format('d-m-Y') }}
                        @else
                            <span class="muted">–</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Contact Details ── --}}
            <div class="owner-card-block">
                <div class="owner-tag">Contact Details</div>
                <div class="detail-row">
                    <div class="detail-label">Office</div>
                    <div class="detail-value {{ $bookingRecord->office_mobile ? '' : 'muted' }}">{{ $bookingRecord->office_mobile ?: '–' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Residence</div>
                    <div class="detail-value {{ $bookingRecord->resident_mobile ? '' : 'muted' }}">{{ $bookingRecord->resident_mobile ?: '–' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Alternate Mobile</div>
                    <div class="detail-value {{ $bookingRecord->alternate_phone ? '' : 'muted' }}">{{ $bookingRecord->alternate_phone ?: '–' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Address</div>
                    <div class="detail-value" style="white-space:pre-wrap;font-size:12px">{{ $bookingRecord->address ?: '–' }}</div>
                </div>

                @if($applicants->count() > 1)
                    <hr class="amount-divider" style="margin-top:14px">
                    @foreach($applicants->skip(1) as $i => $coApplicant)
                        <div class="owner-tag" style="margin-top:10px">Owner {{ $i + 2 }}</div>
                        <div class="detail-row">
                            <div class="detail-label">Name</div>
                            <div class="detail-value">{{ trim($coApplicant->first_name . ' ' . $coApplicant->last_name) }}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Mobile</div>
                            <div class="detail-value">{{ $coApplicant->phone ?: '–' }}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Email</div>
                            <div class="detail-value">{{ $coApplicant->email ?: '–' }}</div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- ── Agreement Details ── --}}
            <div class="agreement-block">
                <div class="agreement-title">Agreement Details</div>

                <div class="amount-row">
                    <div class="amount-item" style="grid-column:1/-1">
                        <div class="amount-label">Total Payable Amount</div>
                        <div class="amount-value large">{{ number_format((float) $bookingRecord->display_agreement_value ?: (float) $bookingRecord->agreement_value, 2, '.', ',') }}</div>
                    </div>
                </div>

                <hr class="amount-divider">

                <div class="amount-row">
                    <div class="amount-item">
                        <div class="amount-label">Agreement Value</div>
                        <div class="amount-value">{{ number_format((float) $bookingRecord->agreement_value, 2, '.', ',') }}</div>
                    </div>
                    <div class="amount-item">
                        <div class="amount-label">PSF Rate</div>
                        <div class="amount-value">
                            @if($bookingRecord->saleable_area && (float) $bookingRecord->saleable_area > 0)
                                ₹{{ number_format((float) $bookingRecord->agreement_value / (float) $bookingRecord->saleable_area, 2, '.', ',') }} / sq.ft
                                <div class="amount-sub">Area: {{ number_format((float) $bookingRecord->saleable_area, 0) }} sq.ft</div>
                            @else
                                <span class="muted">–</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="amount-row">
                    <div class="amount-item">
                        <div class="amount-label">GST</div>
                        <div class="amount-value">{{ number_format((float) $bookingRecord->gst_amount, 2, '.', ',') }}</div>
                    </div>
                    <div class="amount-item">
                        <div class="amount-label">TDS</div>
                        <div class="amount-value">{{ number_format((float) $bookingRecord->tds_amount, 2, '.', ',') }}</div>
                    </div>
                </div>

                <div class="amount-row">
                    <div class="amount-item">
                        <div class="amount-label">Stamp Duty Charges</div>
                        <div class="amount-value">{{ number_format((float) $bookingRecord->stamp_duty_amount, 2, '.', ',') }}</div>
                    </div>
                    <div class="amount-item">
                        <div class="amount-label">Registration Charges</div>
                        <div class="amount-value">{{ number_format((float) ($bookingRecord->additional_charges ?? 0), 2, '.', ',') }}</div>
                    </div>
                </div>

                <div class="amount-row">
                    <div class="amount-item">
                        <div class="amount-label">Other Charges</div>
                        <div class="amount-value">{{ number_format((float) ($bookingRecord->other_charges ?? 0), 2, '.', ',') }}</div>
                    </div>
                    <div class="amount-item">
                        <div class="amount-label">Other Charges GST</div>
                        <div class="amount-value">{{ number_format((float) $bookingRecord->other_charges_gst, 2, '.', ',') }}</div>
                    </div>
                </div>

                <hr class="amount-divider">

                @php
                    $totalPaid = $payments->sum(fn($p) => (float) $p->amount);
                    $balance = (float) ($bookingRecord->display_agreement_value ?: $bookingRecord->agreement_value) - $totalPaid;
                @endphp

                <div class="amount-row">
                    <div class="amount-item">
                        <div class="amount-label">Amount Received</div>
                        <div class="amount-value">{{ number_format($totalPaid, 2, '.', ',') }}</div>
                    </div>
                    <div class="amount-item">
                        <div class="amount-label">GST Received</div>
                        <div class="amount-value">0.00</div>
                    </div>
                </div>

                <div class="amount-row">
                    <div class="amount-item">
                        <div class="amount-label">Agreement Balance</div>
                        <div class="amount-value" style="{{ $balance > 0 ? 'color:#bd4d69' : 'color:#138a64' }}">{{ number_format($balance, 2, '.', ',') }}</div>
                    </div>
                    <div class="amount-item">
                        <div class="amount-label">GST Balance</div>
                        <div class="amount-value">0.00</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Booking meta info ── --}}
        <div class="card" style="margin-top:16px">
            <h2>Booking Information</h2>
            <div class="grid">
                <div class="field">
                    <label>Booking Number</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->booking_number }}</div>
                </div>
                <div class="field">
                    <label>Booking Date</label>
                    <div class="detail-value" style="padding:6px 0">{{ \Illuminate\Support\Carbon::parse($bookingRecord->booking_date)->format('d M Y') }}</div>
                </div>
                <div class="field">
                    <label>Project</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->project_name }}{{ $bookingRecord->project_code ? ' · '.$bookingRecord->project_code : '' }}</div>
                </div>
                <div class="field">
                    <label>Unit</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->unit_number }}{{ $bookingRecord->tower_name ? ' · '.$bookingRecord->tower_name : '' }}</div>
                </div>
                <div class="field">
                    <label>Payment Scheme</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->payment_scheme_name ?: '–' }}</div>
                </div>
                <div class="field">
                    <label>Funding Source</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->funding_source ?: '–' }}</div>
                </div>
                <div class="field">
                    <label>Booking Purpose</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->booking_purpose ?: '–' }}</div>
                </div>
                <div class="field">
                    <label>Channel Partner</label>
                    <div class="detail-value" style="padding:6px 0">{{ $bookingRecord->channel_partner_name ?: '–' }}</div>
                </div>
                @if($bookingRecord->payment_terms)
                    <div class="field full">
                        <label>Payment Terms</label>
                        <div class="detail-value" style="padding:6px 0;white-space:pre-wrap;font-size:12px">{{ $bookingRecord->payment_terms }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- ── Payment Schedule ── --}}
        @if($schedules->isNotEmpty())
            <div class="card">
                <h2>Payment Schedule</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Due Date</th>
                                <th>Principal</th>
                                <th>Tax</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schedules as $sch)
                                <tr>
                                    <td>{{ $sch->installment_number }}</td>
                                    <td>{{ $sch->description ?: '–' }}</td>
                                    <td>{{ str($sch->calculation_type)->replace('_', ' ')->title() }}</td>
                                    <td>{{ $sch->due_date ? \Illuminate\Support\Carbon::parse($sch->due_date)->format('d M Y') : '–' }}</td>
                                    <td>{{ number_format((float) $sch->principal_amount, 2, '.', ',') }}</td>
                                    <td>{{ number_format((float) $sch->tax_amount, 2, '.', ',') }}</td>
                                    <td>{{ number_format((float) $sch->total_amount, 2, '.', ',') }}</td>
                                    <td><span class="pill {{ str($sch->display_status)->slug('_') }}">{{ str($sch->display_status)->replace('_', ' ')->title() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════ --}}
    {{-- TAB: PAYMENT HISTORY                                             --}}
    {{-- ════════════════════════════════════════════════════════════════ --}}
    <div class="tab-panel {{ $activeTab === 'payment-history' ? 'active' : '' }}" id="tab-payment-history">

        <div class="section-title-row">
            <h2>Payment History</h2>
            <button class="btn btn-outline btn-sm" type="button">⬇ Export All</button>
        </div>

        @php
            $principalTotal = $payments->where('payment_status', '!=', 'cancelled')->sum(fn($p) => (float) $p->amount);
        @endphp

        {{-- Summary tiles --}}
        <div class="summary-stats" style="grid-template-columns:repeat(4,1fr)">
            <div class="summary-stat">
                <div class="ss-label">Principal Received</div>
                <div class="ss-value">{{ number_format($principalTotal, 2, '.', ',') }}</div>
            </div>
            <div class="summary-stat">
                <div class="ss-label">GST Received</div>
                <div class="ss-value">0</div>
            </div>
            <div class="summary-stat">
                <div class="ss-label">TDS / Other Received</div>
                <div class="ss-value">0</div>
            </div>
            <div class="summary-stat highlight">
                <div class="ss-label">Total Received</div>
                <div class="ss-value">{{ number_format($principalTotal, 2, '.', ',') }}</div>
            </div>
        </div>

        @if($payments->isEmpty())
            <div class="empty">No payments have been recorded yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" aria-label="Select all"></th>
                            <th>Receipt No</th>
                            <th>Receipt Dated</th>
                            <th>Amount</th>
                            <th>Payment Received On</th>
                            <th>Cheque Dated</th>
                            <th>Mode</th>
                            <th>Type</th>
                            <th>Ref No</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            <tr>
                                <td><input type="checkbox" aria-label="Select row"></td>
                                <td>
                                    @if($payment->receipt_number)
                                        <span class="table-link">{{ $payment->receipt_number }}</span>
                                    @else
                                        <span class="muted">–</span>
                                    @endif
                                </td>
                                <td>{{ $payment->receipt_date ? \Illuminate\Support\Carbon::parse($payment->receipt_date)->format('d-m-Y') : '–' }}</td>
                                <td>{{ number_format((float) $payment->amount, 2, '.', ',') }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d-m-Y') }}</td>
                                <td>{{ $payment->cheque_number ? \Illuminate\Support\Carbon::parse($payment->cheque_number)->format('d-m-Y') : '–' }}</td>
                                <td>
                                    @if($payment->payment_mode)
                                        <span class="pill">{{ str($payment->payment_mode)->replace('_', ' ')->title() }}</span>
                                    @else
                                        <span class="muted">–</span>
                                    @endif
                                </td>
                                <td>Principal</td>
                                <td>{{ $payment->transaction_reference ?: '–' }}</td>
                                <td>
                                    <div style="display:flex;gap:5px">
                                        <a class="tbl-action" href="#" title="Download receipt" aria-label="Download receipt">⬇</a>
                                        <a class="tbl-action" href="#" title="Send receipt" aria-label="Send receipt" style="color:#138a64;border-color:#b6e5d2">➤</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════ --}}
    {{-- TAB: DEMAND HISTORY                                              --}}
    {{-- ════════════════════════════════════════════════════════════════ --}}
    <div class="tab-panel {{ $activeTab === 'demand-history' ? 'active' : '' }}" id="tab-demand-history">

        <div class="section-title-row">
            <h2>Demand History</h2>
            <button class="btn btn-outline btn-sm" type="button">⬇ Export All Demands</button>
        </div>

        <div class="demand-filters">
            <label>From:</label>
            <select>
                <option>All Schemes</option>
                @if($bookingRecord->payment_scheme_name)
                    <option selected>{{ $bookingRecord->payment_scheme_name }}</option>
                @endif
            </select>
            <label>To:</label>
            <select>
                <option>Till Last</option>
            </select>
        </div>

        @php
            $totalDemanded = $demands->sum(fn($d) => (float) $d->principal_amount);
            $totalDemandReceived = $demands->sum(fn($d) => (float) ($d->amount_received ?? 0));
            $currentDue = $totalDemanded - $totalDemandReceived;
        @endphp

        <div class="summary-stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px">
            <div class="summary-stat">
                <div class="ss-label">Total Demanded (Excl. GST)</div>
                <div class="ss-value">{{ number_format($totalDemanded, 2, '.', ',') }}</div>
            </div>
            <div class="summary-stat">
                <div class="ss-label">Total Received (Excl. GST)</div>
                <div class="ss-value">{{ number_format($totalDemandReceived, 2, '.', ',') }}</div>
            </div>
            <div class="summary-stat warning">
                <div class="ss-label">Current Demanded Due</div>
                <div class="ss-value">{{ number_format($currentDue, 2, '.', ',') }}</div>
            </div>
            <div class="summary-stat">
                <div class="ss-label">GST Demanded Due</div>
                <div class="ss-value">0</div>
            </div>
        </div>

        @if($demands->isEmpty())
            <div class="empty">No demands have been raised yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Payment Slab</th>
                            <th>Demand Type</th>
                            <th>Date</th>
                            <th>Demand Amount</th>
                            <th>Received</th>
                            <th>Net Balance</th>
                            <th>Interest</th>
                            <th>GST Amount</th>
                            <th>GST Received</th>
                            <th>Net GST Bal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($demands as $demand)
                            <tr>
                                <td>
                                    <div style="font-weight:650">{{ $demand->description ?? ('Demand #'.$demand->demand_number) }}</div>
                                    <div style="font-size:11px;color:var(--muted)">{{ number_format((float) ($demand->percentage ?? 0), 1) }}%</div>
                                </td>
                                <td><span class="pill">{{ str($demand->status)->replace('_', ' ')->title() }}</span></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($demand->demand_date)->format('d-m-Y') }}</td>
                                <td>{{ number_format((float) $demand->principal_amount, 2, '.', ',') }}</td>
                                <td>{{ number_format((float) ($demand->amount_received ?? 0), 2, '.', ',') }}</td>
                                <td style="color:{{ ((float)$demand->principal_amount - (float)($demand->amount_received ?? 0)) > 0 ? '#bd4d69' : '#138a64' }}">
                                    {{ number_format((float) $demand->principal_amount - (float) ($demand->amount_received ?? 0), 2, '.', ',') }}
                                </td>
                                <td>{{ number_format((float) ($demand->interest_amount ?? 0), 2, '.', ',') }}</td>
                                <td>{{ number_format((float) $demand->tax_amount, 2, '.', ',') }}</td>
                                <td>0.00</td>
                                <td>{{ number_format((float) $demand->tax_amount, 2, '.', ',') }}</td>
                                <td><a class="tbl-action" href="#" title="Download demand" aria-label="Download demand">⬇</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════ --}}
    {{-- TAB: NOTES                                                        --}}
    {{-- ════════════════════════════════════════════════════════════════ --}}
    <div class="tab-panel {{ $activeTab === 'notes' ? 'active' : '' }}" id="tab-notes">

        <div class="notes-form">
            <h3>Add Note</h3>
            @if($errors->any() && $activeTab === 'notes')
                <div class="banner fail" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('bookings.notes.store', $bookingRecord->id) }}" enctype="multipart/form-data">
                @csrf
                <div class="field" style="margin-bottom:12px">
                    <label>Comment <span class="required">*</span></label>
                    <textarea class="control textarea" name="comment" rows="4" placeholder="Enter your comment or note here..">{{ old('comment') }}</textarea>
                    @error('comment')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end">
                    <div class="field">
                        <label>Attach File</label>
                        <input class="control" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        @error('attachment')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label>Next Follow-Up</label>
                        <input class="control" type="date" name="next_follow_up" value="{{ old('next_follow_up') }}">
                        @error('next_follow_up')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary" type="submit">💾 Save</button>
                </div>
            </form>
        </div>

        {{-- Notes History --}}
        <div class="section-title-row">
            <h2>History</h2>
        </div>

        @if($notes->isEmpty())
            <div class="empty" style="border:1px solid var(--line);border-radius:10px;padding:40px">
                <div style="font-size:30px;margin-bottom:8px;opacity:.3">📄</div>
                No notes recorded yet.
            </div>
        @else
            <div class="table-wrap">
                <table class="notes-history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Comment</th>
                            <th>Type</th>
                            <th>Next Follow-up</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($notes as $note)
                            <tr>
                                <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($note->created_at)->format('d M Y, H:i') }}</td>
                                <td>
                                    {{ $note->comment }}
                                    @if($note->attachment_name)
                                        <div style="margin-top:4px">
                                            <a href="#" class="table-link" style="font-size:11px">📎 {{ $note->attachment_name }}</a>
                                        </div>
                                    @endif
                                </td>
                                <td><span class="pill">Note</span></td>
                                <td>{{ $note->next_follow_up ? \Illuminate\Support\Carbon::parse($note->next_follow_up)->format('d M Y') : '–' }}</td>
                                <td>
                                    @if($note->created_by_name)
                                        <span class="muted" style="font-size:11px">{{ $note->created_by_name }}</span>
                                    @else
                                        <span class="muted">–</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ════════════════════════════════════════════════════════════════ --}}
    {{-- TAB: DOCUMENTS                                                    --}}
    {{-- ════════════════════════════════════════════════════════════════ --}}
    <div class="tab-panel {{ $activeTab === 'documents' ? 'active' : '' }}" id="tab-documents">

        @if($bookingRecord->booking_status === 'active')
            @if($documents->isEmpty())
                <div class="empty" style="border:1px solid var(--line);border-radius:10px;padding:40px">
                    <div style="font-size:30px;margin-bottom:8px;opacity:.3">📂</div>
                    No documents uploaded yet.
                </div>
            @else
                <div class="section-title-row">
                    <h2>Documents</h2>
                    <button class="btn btn-outline btn-sm" type="button">⬆ Upload Document</button>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Document Name</th>
                                <th>Type</th>
                                <th>Uploaded On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($documents as $doc)
                                <tr>
                                    <td>{{ $doc->document_name }}</td>
                                    <td><span class="pill">{{ str($doc->document_type)->replace('_', ' ')->title() }}</span></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($doc->created_at)->format('d M Y') }}</td>
                                    <td>
                                        <a class="tbl-action" href="#" title="Download" aria-label="Download document">⬇</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            <div class="doc-locked">
                <div class="doc-lock-icon">🔒</div>
                <div class="doc-lock-title">Documents Locked</div>
                <div class="doc-lock-desc">Only active bookings can have documents over here.</div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(() => {
    // ── Tab switching ──
    const tabLinks = document.querySelectorAll('.tab-link');
    const tabPanels = document.querySelectorAll('.tab-panel');

    function activateTab(slug) {
        tabLinks.forEach(a => a.classList.toggle('active', a.dataset.tab === slug));
        tabPanels.forEach(p => {
            const panelId = 'tab-' + slug;
            p.classList.toggle('active', p.id === panelId);
        });
        // Update URL without reload
        const url = new URL(window.location);
        url.searchParams.set('tab', slug);
        history.replaceState(null, '', url);
    }

    tabLinks.forEach(link => {
        link.addEventListener('click', e => {
            e.preventDefault();
            activateTab(link.dataset.tab);
        });
    });

    // Activate correct tab on load (from URL hash or query param)
    const hashTab = window.location.hash.replace('#', '');
    if (hashTab && document.getElementById('tab-' + hashTab)) {
        activateTab(hashTab);
    }
})();
</script>
@endpush
