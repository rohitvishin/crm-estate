@extends('layouts.crm')

@section('title', $walkIn->serial_number.' · Walk-In')

@push('styles')
    <style>
        .detail-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.detail-item{min-width:0}.detail-item span{display:block;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px}.detail-item strong{display:block;font-size:13px;font-weight:650;overflow-wrap:anywhere}.detail-item.full{grid-column:1/-1}.summary-card{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap}.summary-main{display:flex;align-items:center;gap:13px}.summary-mark{width:42px;height:42px;border-radius:12px;background:#f0edf8;color:#695d9d;display:grid;place-items:center;font-size:18px;font-weight:750}.summary-meta{color:var(--muted);font-size:11px}.view-actions{display:flex;gap:8px;flex-wrap:wrap}@media(max-width:760px){.detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:480px){.detail-grid{grid-template-columns:1fr}}
    </style>
@endpush

@section('content')
    <div class="title-row">
        <div>
            <div class="crumb"><a class="table-link" href="{{ route('walk-ins.index') }}">Walk-In Management</a> / {{ $walkIn->serial_number }}</div>
            <h1>{{ $walkIn->name }}</h1>
            <p>{{ $walkIn->serial_number }} · Created {{ $walkIn->created_at?->format('d M Y') }}</p>
        </div>
        <div class="view-actions">
            <a class="btn btn-outline" href="{{ route('walk-ins.index') }}">Back to Listing</a>
            @if(auth()->user()->hasPermission('walk-ins.edit'))
                <a class="btn btn-primary" href="{{ route('walk-ins.edit', $walkIn) }}">Edit Walk-In</a>
            @endif
            @if(auth()->user()->hasPermission('walk-ins.convert') && ! $walkIn->converted_at)
                <form method="post" action="{{ route('walk-ins.convert', $walkIn) }}" data-confirm="Convert this prospect to a customer?">
                    @csrf
                    <button class="btn btn-soft" type="submit">Convert to Customer</button>
                </form>
            @endif
        </div>
    </div>

    <section class="card summary-card">
        <div class="summary-main">
            <div class="summary-mark">{{ strtoupper(substr($walkIn->name, 0, 1)) }}</div>
            <div>
                <strong>{{ $walkIn->name }}</strong>
                <div class="summary-meta">{{ $walkIn->email }} · {{ $walkIn->phone }}</div>
            </div>
        </div>
        <div class="view-actions">
            <span class="pill {{ $walkIn->status }}">{{ str($walkIn->status)->replace('_', ' ')->title() }}</span>
            <span class="summary-meta">Assigned to {{ $walkIn->assignedUser?->name ?? '—' }}</span>
        </div>
    </section>

    <section class="card">
        <h2>Visit Details</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Sr. No.</span><strong>{{ $walkIn->serial_number }}</strong></div>
            <div class="detail-item"><span>Prospect Name</span><strong>{{ $walkIn->name }}</strong></div>
            <div class="detail-item"><span>Visit Date</span><strong>{{ $walkIn->visit_date?->format('d M Y') ?? '—' }}</strong></div>
            <div class="detail-item"><span>Enquired At</span><strong>{{ $walkIn->enquired_at ?? '—' }}</strong></div>
            <div class="detail-item"><span>Current Status</span><strong>{{ str($walkIn->status)->replace('_', ' ')->title() }}</strong></div>
            <div class="detail-item"><span>Assigned Salesperson</span><strong>{{ $walkIn->assignedUser?->name ?? '—' }}</strong></div>
            <div class="detail-item"><span>Sourcing Manager</span><strong>{{ $walkIn->sourcingManager?->name ?? '—' }}</strong></div>
            @if($walkIn->customer_id)
                <div class="detail-item"><span>Customer Record</span><strong>#{{ $walkIn->customer_id }}</strong></div>
            @endif
            @if($walkIn->converted_at)
                <div class="detail-item"><span>Converted Date</span><strong>{{ $walkIn->converted_at->format('d M Y, h:i A') }}</strong></div>
                <div class="detail-item"><span>Converted By</span><strong>{{ $walkIn->converter?->name ?? '—' }}</strong></div>
            @endif
        </div>
    </section>

    <section class="card">
        <h2>Communication</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Email Address</span><strong>{{ $walkIn->email }}</strong></div>
            <div class="detail-item"><span>Primary Contact No.</span><strong>{{ $walkIn->phone }}</strong></div>
            <div class="detail-item"><span>Residential Contact</span><strong>{{ $walkIn->residential_contact ?: '—' }}</strong></div>
            <div class="detail-item"><span>Office Contact</span><strong>{{ $walkIn->office_contact ?: '—' }}</strong></div>
            <div class="detail-item full"><span>Residential Address</span><strong>{{ $walkIn->residential_address }}</strong></div>
            <div class="detail-item"><span>Pin Code</span><strong>{{ $walkIn->pin_code ?: '—' }}</strong></div>
            <div class="detail-item full"><span>Office Address</span><strong>{{ $walkIn->office_address ?: '—' }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>Preferences &amp; Discovery</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Location Preferred</span><strong>{{ $walkIn->location_preferred }}</strong></div>
            <div class="detail-item"><span>Interested In</span><strong>{{ $walkIn->interested_in }}</strong></div>
            <div class="detail-item"><span>Budget</span><strong>{{ $walkIn->budget_label }}</strong></div>
            <div class="detail-item"><span>Discovery Source</span><strong>{{ $walkIn->discoverySource?->name ?? '—' }}</strong></div>
            <div class="detail-item"><span>Interested Project</span><strong>{{ $walkIn->project?->name ?? '—' }}</strong></div>
            <div class="detail-item"><span>Reason for Purchase</span><strong>{{ $walkIn->reason_for_purchase }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>Channel Partner Details</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Agent Name</span><strong>{{ $walkIn->channel_partner_agent_name ?: '—' }}</strong></div>
            <div class="detail-item"><span>Firm Name</span><strong>{{ $walkIn->channel_partner_firm_name ?: '—' }}</strong></div>
            <div class="detail-item"><span>Contact Number</span><strong>{{ $walkIn->channel_partner_contact_number ?: '—' }}</strong></div>
            <div class="detail-item"><span>Email Address</span><strong>{{ $walkIn->channel_partner_email ?: '—' }}</strong></div>
            <div class="detail-item full"><span>Address</span><strong>{{ $walkIn->channel_partner_address ?: '—' }}</strong></div>
            <div class="detail-item"><span>Broker RERA Number</span><strong>{{ $walkIn->channel_partner_rera_number ?: '—' }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>Record History</h2>
        <div class="detail-grid">
            <div class="detail-item"><span>Created By</span><strong>{{ $walkIn->creator?->name ?? '—' }}</strong></div>
            <div class="detail-item"><span>Created Date</span><strong>{{ $walkIn->created_at?->format('d M Y, h:i A') ?? '—' }}</strong></div>
            <div class="detail-item"><span>Last Updated</span><strong>{{ $walkIn->updated_at?->format('d M Y, h:i A') ?? '—' }}</strong></div>
            <div class="detail-item"><span>Last Updated By</span><strong>{{ $walkIn->updater?->name ?? '—' }}</strong></div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endpush
