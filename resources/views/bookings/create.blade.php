<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>New Booking · {{ config('app.name', 'CRM') }}</title>
    <style>
        :root{--ink:#25233a;--muted:#858397;--line:#e9e8f0;--accent:#7063a8;--soft:#f6f5fa;--page:#f5f6fa;--green:#138a64}*{box-sizing:border-box}body{margin:0;background:var(--page);color:var(--ink);font:13px/1.45 'Instrument Sans',Inter,system-ui,sans-serif}.topbar{height:66px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;padding:0 28px;gap:22px;position:sticky;top:0;z-index:5}.brand{display:flex;align-items:center;gap:10px;font-size:16px;font-weight:750;letter-spacing:-.03em;min-width:205px}.brand-mark{width:33px;height:33px;border-radius:10px;background:linear-gradient(145deg,#7769b0,#9d91cc);color:white;display:grid;place-items:center;font-size:17px}.top-actions{display:flex;align-items:center;gap:10px}.top-actions a{color:var(--accent);text-decoration:none;font-weight:600;padding:9px 11px;border-radius:8px;background:#f7f6fb}.top-right{margin-left:auto;display:flex;align-items:center;gap:17px;color:#626074}.project-chip{font-size:12px;font-weight:650}.avatar{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#eeeaf8;color:#645796;font-weight:700}.layout{display:flex;min-height:calc(100vh - 66px)}.sidebar{width:224px;padding:22px 13px;background:#fff;border-right:1px solid var(--line);flex:none}.side-label{margin:5px 12px 13px;color:#aaa8b7;font-size:10px;letter-spacing:.12em;font-weight:700;text-transform:uppercase}.nav-link{display:flex;align-items:center;gap:12px;color:#777589;padding:11px 13px;margin:3px 0;text-decoration:none;border-radius:9px;font-weight:570}.nav-link .icon{width:18px;text-align:center;font-size:15px}.nav-link.active{background:#f0edf8;color:#625692;font-weight:700}.main{width:min(1280px,100%);padding:30px 38px 50px;margin:0 auto}.crumb{color:#9a98a9;font-size:12px;margin-bottom:8px}.title-row{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:20px}.title-row h1{font-size:24px;letter-spacing:-.04em;margin:0;font-weight:720}.title-row p{margin:5px 0 0;color:var(--muted)}.form-shell{background:#fff;border:1px solid var(--line);border-radius:13px;box-shadow:0 3px 15px #38305208;overflow:hidden}.section{border-bottom:1px solid var(--line)}.section:last-child{border-bottom:0}.section-head{display:flex;width:100%;align-items:center;gap:13px;padding:17px 21px;background:#fff;border:0;text-align:left;color:var(--ink);cursor:pointer}.section-head:hover{background:#fcfbfe}.section-number{display:grid;place-items:center;width:29px;height:29px;border-radius:9px;background:#f0edf8;color:#6d5fa2;font-weight:750;font-size:12px}.section-title{font-size:14px;font-weight:700}.section-hint{margin-left:4px;color:#a3a1b0;font-size:11px;font-weight:400}.chevron{margin-left:auto;color:#918da5;font-size:16px;transition:transform .2s}.section.open .chevron{transform:rotate(180deg)}.section-body{display:none;padding:2px 22px 24px}.section.open .section-body{display:block}.subhead{font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.075em;color:#7c7890;border-bottom:1px solid #efedf4;padding:9px 0;margin:4px 0 17px}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px 18px}.field{min-width:0}.field.span2{grid-column:span 2}.field.span3{grid-column:span 3}.field.full{grid-column:1/-1}label.field-label{display:block;color:#555267;font-weight:600;font-size:11px;margin-bottom:6px}.required{color:#d04f70;margin-left:2px}.control{width:100%;height:37px;border:1px solid #dfdee8;border-radius:7px;background:#fff;padding:8px 10px;color:#333145;font:inherit;outline:0;transition:border .15s,box-shadow .15s}.control:focus{border-color:#9284c1;box-shadow:0 0 0 3px #7567aa18}.control::placeholder{color:#b8b6c2}.control.textarea{height:70px;resize:vertical}.check-line{height:37px;display:flex;align-items:center;gap:7px;color:#6f6c81;font-size:11px}.check-line input{accent-color:var(--accent)}.input-with-action{display:flex;gap:7px}.btn{border:0;border-radius:7px;padding:9px 14px;font:inherit;font-weight:650;cursor:pointer;white-space:nowrap}.btn-primary{background:#7063a8;color:white;box-shadow:0 3px 8px #7063a833}.btn-primary:hover{background:#625694}.btn-outline{border:1px solid #d9d6e6;color:#6d609e;background:#fff}.btn-soft{background:#f0edf8;color:#695d9d}.btn-danger{color:#bd4d69;background:#fff0f3}.btn:disabled{opacity:.55;cursor:wait}.button-row{display:flex;align-items:center;gap:8px}.muted-note{color:#9996a8;font-size:11px;margin-top:6px}.inline-status{font-size:11px;color:#817b98;margin-top:5px}.inline-status.error{color:#b23f5c}.inline-status.success{color:#138a64}.search-select{position:relative}.search-results{display:none;position:absolute;z-index:3;left:0;right:0;top:42px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 10px 25px #24203920;max-height:220px;overflow:auto}.search-results.show{display:block}.search-result{padding:10px 12px;cursor:pointer;border-bottom:1px solid #f2f1f5}.search-result:hover{background:#f7f5fb}.search-result small{display:block;color:#9996a8;margin-top:2px}.owner-card{border:1px solid #eeedf3;background:#fdfcff;padding:15px;border-radius:10px;margin:14px 0}.owner-card-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;color:#6d609e;font-weight:700}.owner-card.primary{border-color:#e4e0ef}.amount-head{font-size:13px;font-weight:700;margin:5px 0 15px}.currency-wrap{position:relative}.currency-wrap .control{padding-left:34px}.currency{position:absolute;left:11px;top:9px;color:#8c899b;font-size:12px}.derived{height:37px;border:1px solid #eeedf4;border-radius:7px;background:#f8f7fb;display:flex;align-items:center;padding:0 11px;font-weight:700;color:#6d609e}.payment-list{display:grid;gap:9px}.payment-row{display:grid;grid-template-columns:85px minmax(160px,1fr) minmax(160px,1fr) 38px;gap:10px;align-items:center}.payment-row-label{font-size:11px;font-weight:700;color:#68657a}.status-banner{display:none;padding:11px 14px;border-radius:8px;margin-bottom:15px}.status-banner.show{display:block}.status-banner.ok{background:#eaf7f1;color:#16764f}.status-banner.fail{background:#fff0f2;color:#a43d56}.footer{display:flex;align-items:center;justify-content:flex-end;gap:13px;padding:17px 21px;border-top:1px solid var(--line);background:#fdfcff}.toggle-wrap{display:flex;align-items:center;gap:8px;color:#69667b;font-size:11px;font-weight:700;letter-spacing:.06em}.switch{position:relative;width:36px;height:20px;display:inline-block}.switch input{opacity:0;width:0;height:0}.slider{position:absolute;inset:0;background:#d7d5df;border-radius:20px;cursor:pointer;transition:.2s}.slider:before{content:'';position:absolute;width:14px;height:14px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 3px #0002}.switch input:checked+.slider{background:#7568ad}.switch input:checked+.slider:before{transform:translateX(16px)}.hidden-field{display:none}.hidden-field.visible{display:block}.callout{padding:9px 11px;background:#faf9fc;border-radius:7px;color:#8a8799;font-size:11px}.partner-fields{margin-top:14px}.owner-controls{display:flex;gap:7px}.empty-message{color:#9996a8;padding:12px;font-size:12px}@media(max-width:1050px){.sidebar{width:190px}.main{padding:25px 24px}.grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:760px){.topbar{height:58px;padding:0 14px}.brand{min-width:auto}.top-actions a{font-size:0;padding:9px}.top-actions a:first-letter{font-size:13px}.project-chip{display:none}.layout{display:block}.sidebar{width:100%;display:flex;overflow:auto;padding:8px;border-right:0;border-bottom:1px solid var(--line);gap:4px}.side-label{display:none}.nav-link{white-space:nowrap;padding:9px 10px;font-size:11px}.nav-link .icon{display:none}.main{padding:23px 13px 34px}.title-row h1{font-size:22px}.grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.payment-row{grid-template-columns:65px minmax(0,1fr) minmax(0,1fr) 34px;gap:7px}.section-body{padding:2px 14px 19px}.section-head{padding:14px}.section-hint{display:none}}@media(max-width:480px){.grid{grid-template-columns:1fr}.field.span2,.field.span3{grid-column:auto}.payment-row{grid-template-columns:58px 1fr 1fr 32px}.payment-row .control{padding:7px;font-size:11px}.footer{flex-wrap:wrap}.footer .btn-primary{flex:1}.section-title{font-size:13px}}
        .menu-toggle{border:0;background:transparent;color:#fff;font-size:18px;cursor:pointer;padding:5px}.topbar{background:#514977;color:#fff;border-bottom-color:#514977}.topbar .brand-mark{background:#fff;color:#5a507f}.topbar .top-actions a{background:#665e8c;color:#fff}.top-right{color:#eeedf6}.top-right .avatar{background:#e9e5f7;color:#5c5284}.layout.sidebar-collapsed .sidebar{display:none}.logout-button{border:0;background:transparent;color:#f1effa;font:inherit;font-size:11px;cursor:pointer;padding:6px}
    </style>
    <style>
        .topbar{background:#494786;color:#fff;border-bottom-color:#494786}.brand{color:#fff}.menu-toggle{color:#fff}.top-actions a{background:transparent;color:#f7f6fc}.top-actions a:hover{background:#ffffff1a}.top-right{color:#f4f3fc}.avatar{background:#dedcf0;color:#494786}.logout-button{color:#fff}.sidebar-collapsed .sidebar{width:0;padding-left:0;padding-right:0;overflow:hidden;border:0}@media(max-width:760px){.sidebar-collapsed .sidebar{display:none}}
    </style>
        <style>
            .project-switcher select{max-width:250px;min-width:150px;border:1px solid #dfdee8;border-radius:7px;background:#fff;color:#333145;padding:7px 9px;font:inherit;font-size:11px}
            .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
            @media(max-width:760px){.project-switcher select{min-width:112px;max-width:155px}}
        </style>
    </head>
<body>
<header class="topbar">
    <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation">☰</button><div class="brand">@if($organization?->logo)<img src="{{ asset('storage/'.$organization->logo) }}" alt="" style="width:32px;height:32px;object-fit:contain;border-radius:6px">@else<span class="brand-mark">{{ strtoupper(substr($organization?->name ?? config('app.name', 'C'), 0, 1)) }}</span>@endif<span>{{ $organization?->name ?? config('app.name', 'CRM') }}</span></div>
    <div class="top-actions"><a href="{{ route('bookings.create') }}">＋ New Booking</a><a href="#owner">＋ New Walk In</a></div>
    <div class="top-right">@include('partials.project-switcher')<span title="Fullscreen" role="button" onclick="document.fullscreenElement?document.exitFullscreen():document.documentElement.requestFullscreen()">⛶</span><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form></div>
</header>
<div class="layout">
    <aside class="sidebar"><div class="side-label">Workspace</div>
        <a class="nav-link" href="#"><span class="icon">▦</span>Dashboard</a><a class="nav-link" href="#"><span class="icon">◷</span>Walk-In</a>
        @if(auth()->user()->hasPermission('inventory.view'))
            <a class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}"><span class="icon">⌂</span>Inventory</a>
        @endif
        @if(auth()->user()->hasPermission('bookings.create') || auth()->user()->hasPermission('bookings.view'))
            <a class="nav-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}" href="{{ route('bookings.create') }}"><span class="icon">▤</span>Bookings</a>
        @endif
        <a class="nav-link" href="#"><span class="icon">₹</span>Payments</a>
        <div class="side-label" style="margin-top:24px">Management</div>
        @if(auth()->user()->hasPermission('payment-schemes.view'))
            <a class="nav-link" href="#"><span class="icon">◫</span>Payment Scheme</a>
        @endif
        @if(auth()->user()->hasPermission('projects.view'))
            <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}"><span class="icon">▧</span>Project Management</a>
        @endif
        <a class="nav-link" href="#"><span class="icon">?</span>Contact Us</a>
    </aside>
    <main class="main">
        <div class="crumb">Bookings <span>›</span> New Booking</div>
        <div class="title-row"><div><h1>New Booking</h1><p>Capture the owner, unit and payment details for a new booking.</p></div></div>
        <div id="statusBanner" class="status-banner" role="status"></div>
        @if ($errors->any())<div class="status-banner fail show">Please review the form and correct the highlighted details.</div>@endif
        <form id="bookingForm" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="idempotency_key" id="idempotencyKey" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="form-shell">
                <section class="section open" data-accordion="owner" id="owner">
                    <button type="button" class="section-head" aria-expanded="true"><span class="section-number">01</span><span class="section-title">Owner Details</span><span class="section-hint">Primary owner and co-applicants</span><span class="chevron">⌄</span></button>
                    <div class="section-body">
                        <div class="owner-card primary"><div class="owner-card-head"><span>Primary Owner <span class="required">*</span></span><span class="muted-note">Owner information is stored securely</span></div>
                            <div class="grid">
                                <div class="field"><label class="field-label">Name <span class="required">*</span></label><input class="control" name="owner[name]" required value="{{ old('owner.name') }}" placeholder="Full name"></div>
                                <div class="field"><label class="field-label">Email <span class="required">*</span></label><input class="control" type="email" name="owner[email]" required value="{{ old('owner.email') }}" placeholder="name@example.com"><label class="check-line"><input type="checkbox" name="owner[send_demand_email]" value="1"> Send Demand</label></div>
                                <div class="field"><label class="field-label">Mobile <span class="required">*</span></label><input class="control" type="tel" name="owner[mobile]" required value="{{ old('owner.mobile') }}" placeholder="Mobile number"><label class="check-line"><input type="checkbox" name="owner[send_demand_mobile]" value="1"> Send Demand (WhatsApp)</label></div>
                                <div class="field"><label class="field-label">Date of Birth</label><input class="control" type="date" name="owner[date_of_birth]" value="{{ old('owner.date_of_birth') }}"></div>
                                <div class="field"><label class="field-label">PAN Card Number</label><div class="input-with-action"><input class="control" id="panNumber" name="owner[pan_number]" maxlength="10" placeholder="ABCDE1234F" style="text-transform:uppercase"><button type="button" class="btn btn-outline" id="verifyPan">Verify</button></div><div id="panStatus" class="inline-status">External verification is unavailable until a provider is configured.</div></div>
                                <div class="field"><label class="field-label">PAN Card Document</label><input class="control" type="file" name="owner[pan_document]" accept=".pdf,.jpg,.jpeg,.png"></div>
                                <div class="field"><label class="field-label">Aadhaar Card Document</label><input class="control" type="file" name="owner[aadhaar_document]" accept=".pdf,.jpg,.jpeg,.png"></div>
                                <div class="field"><label class="field-label">Owner Photo</label><input class="control" type="file" name="owner[photo]" accept="image/jpeg,image/png"></div>
                                <div class="field"><label class="field-label">Mobile (Office)</label><input class="control" type="tel" name="owner[office_mobile]" placeholder="Office number"></div>
                                <div class="field"><label class="field-label">Mobile Number (Resident)</label><input class="control" type="tel" name="owner[resident_mobile]" placeholder="Residential number"></div>
                                <div class="field span2"><label class="field-label">Address <span class="required">*</span></label><textarea class="control textarea" name="owner[address]" required placeholder="Full postal address">{{ old('owner.address') }}</textarea></div>
                            </div>
                        </div>
                        <div id="additionalOwners"></div>
                        <button type="button" id="addOwner" class="btn btn-soft">＋ Add another owner</button>
                    </div>
                </section>
                <section class="section" data-accordion="booking">
                    <button type="button" class="section-head" aria-expanded="false"><span class="section-number">02</span><span class="section-title">Booking Details</span><span class="section-hint">Select inventory and payment terms</span><span class="chevron">⌄</span></button>
                    <div class="section-body">
                        <div class="grid">
                            <div class="field"><label class="field-label">Project <span class="required">*</span></label><select class="control" id="projectId" name="project_id" required><option value="">Select project</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((int) old('project_id', $bookingProjectId) === (int) $project->id)>{{ $project->name }}{{ $project->code ? ' · '.$project->code : '' }}</option>@endforeach</select></div>
                            <div class="field"><label class="field-label">Unit Number <span class="required">*</span></label><div class="search-select"><input class="control" id="unitSearch" placeholder="Choose a project first" autocomplete="off" disabled><div id="unitResults" class="search-results"></div></div><input type="hidden" name="unit_id" id="unitId" required></div>
                            <div class="field"><label class="field-label">Floor</label><input class="control" id="unitFloor" readonly placeholder="Auto-filled"></div>
                            <div class="field"><label class="field-label">Type</label><input class="control" id="unitType" readonly placeholder="Auto-filled"></div>
                            <div class="field"><label class="field-label">Area</label><input class="control" id="unitArea" readonly placeholder="Auto-filled"></div>
                            <div class="field"><label class="field-label">Payment Scheme <span class="required">*</span></label><select class="control" name="payment_scheme_id" id="paymentScheme" required disabled><option value="">Select a unit first</option></select><div id="schemeMilestones" class="muted-note"></div></div>
                            <div class="field"><label class="field-label">Funding Source</label><select class="control" name="funding_source"><option value="">Select funding source</option>@foreach($fundingSources as $source)<option>{{ $source }}</option>@endforeach</select></div>
                            <div class="field"><label class="field-label">JODI FLAT OWNER</label><label class="check-line"><input type="checkbox" id="isJodi" disabled> Combined-unit booking</label><div class="muted-note">Unavailable until combined inventory rules are configured.</div></div>
                        </div>
                    </div>
                </section>
                <section class="section" data-accordion="amount">
                    <button type="button" class="section-head" aria-expanded="false"><span class="section-number">03</span><span class="section-title">Amount Details</span><span class="section-hint">Pricing and initial payment entries</span><span class="chevron">⌄</span></button>
                    <div class="section-body">
                        <div class="amount-head">Total Amount Payable</div>
                        <div class="grid">
                            <div class="field"><label class="field-label">Agreement Value <span class="required">*</span></label><div class="currency-wrap"><span class="currency">Rs.</span><input class="control money" type="number" min="0" step="0.01" name="pricing[agreement_value]" id="agreementValue" required value="0.00"></div></div>
                            <div class="field"><label class="field-label">TDS Amount <span class="required">*</span></label><div class="currency-wrap"><span class="currency">Rs.</span><input class="control money" type="number" min="0" step="0.01" name="pricing[tds_amount]" required value="0.00"></div></div>
                            <div class="field"><label class="field-label">GST Amount <span class="required">*</span></label><div class="currency-wrap"><span class="currency">Rs.</span><input class="control money" type="number" min="0" step="0.01" name="pricing[gst_amount]" required value="0.00"></div></div>
                            <div class="field"><label class="field-label">Other Charges <span class="required">*</span></label><div class="currency-wrap"><span class="currency">Rs.</span><input class="control money" type="number" min="0" step="0.01" name="pricing[other_charges]" required value="0.00"></div></div>
                            <div class="field"><label class="field-label">Other Charges GST <span class="required">*</span></label><div class="currency-wrap"><span class="currency">Rs.</span><input class="control money" type="number" min="0" step="0.01" name="pricing[other_charges_gst]" required value="0.00"></div></div>
                            <div class="field"><label class="field-label">Stamp Duty % <span class="required">*</span></label><input class="control money" type="number" min="0" max="100" step="0.0001" name="pricing[stamp_duty_percentage]" id="stampPercentage" required value="0"></div>
                            <div class="field"><label class="field-label">Stamp Duty Charges <span class="required">*</span></label><div class="derived" id="stampAmount">Rs. 0.00</div></div>
                            <div class="field"><label class="field-label">Display Agreement Value</label><div class="derived" id="displayAgreement">Rs. 0.00</div></div>
                        </div>
                        <div class="callout" style="margin:13px 0 22px">Configured pricing: stamp duty basis is {{ str($pricingRules['stamp_duty_basis'] ?? 'agreement_value')->replace('_', ' ') }}; Display Agreement Value uses {{ str(implode(', ', $pricingRules['display_components'] ?? []))->replace('_', ' ') }}; TDS treatment is {{ $pricingRules['tds_treatment'] ?? 'separate' }}. Confirm these rules with your finance team.</div>
                        <div class="subhead">Payment Received</div>
                        <div id="paymentRows" class="payment-list"></div>
                        <button type="button" id="addPayment" class="btn btn-soft" style="margin-top:12px">＋ Add Payment</button>
                        <div class="grid" style="margin-top:19px">
                            <div class="field"><label class="field-label">Booking Purpose</label><select class="control" name="booking_purpose"><option value="">Select purpose</option><option>Self use</option><option>Investment</option><option>Other</option></select></div>
                            <div class="field span3"><label class="field-label">Payment Terms</label><textarea class="control textarea" name="payment_terms" placeholder="Enter agreed payment terms"></textarea></div>
                        </div>
                        <div class="muted-note">Entered payment rows are saved as pending entries and do not post to the financial ledger.</div>
                    </div>
                </section>
                <section class="section" data-accordion="partner">
                    <button type="button" class="section-head" aria-expanded="false"><span class="section-number">04</span><span class="section-title">Channel Partner</span><span class="section-hint">Optional partner association</span><span class="chevron">⌄</span></button>
                    <div class="section-body">
                        <div class="grid"><div class="field span2"><label class="field-label">SELECT FROM EXISTING PARTNERS</label><div class="search-select"><input class="control" id="partnerSearch" placeholder="Search partners or select New Partner / Not Listed" autocomplete="off"><input type="hidden" name="channel_partner_id" id="partnerId"><div id="partnerResults" class="search-results"></div></div></div></div>
                        <div id="selectedPartnerSummary" class="callout" style="display:none;margin-top:12px"></div>
                        <div id="newPartnerFields" class="partner-fields"><div class="subhead">New Partner / Not Listed</div><div class="grid">
                            <div class="field"><label class="field-label">Agent Name</label><input class="control partner-input" name="new_partner[agent_name]" placeholder="Agent name"></div>
                            <div class="field"><label class="field-label">Firm Name</label><input class="control partner-input" name="new_partner[firm_name]" placeholder="Firm name"></div>
                            <div class="field"><label class="field-label">Contact Number</label><input class="control partner-input" type="tel" name="new_partner[contact_number]" placeholder="Contact number"></div>
                            <div class="field"><label class="field-label">Email Address</label><input class="control partner-input" type="email" name="new_partner[email]" placeholder="name@example.com"></div>
                            <div class="field span2"><label class="field-label">Address</label><textarea class="control textarea partner-input" name="new_partner[address]" placeholder="Partner address"></textarea></div>
                            <div class="field"><label class="field-label">Broker RERA Number</label><input class="control partner-input" name="new_partner[broker_rera_number]" placeholder="RERA registration"></div>
                        </div></div>
                    </div>
                </section>
                <div class="footer"><label class="toggle-wrap">REGISTERED?<span class="switch"><input type="checkbox" name="is_registered" value="1" id="registeredToggle"><span class="slider"></span></span></label><button type="submit" class="btn btn-primary" id="saveButton">Save Booking</button></div>
            </div>
        </form>
    </main>
</div>
<script>
(() => {
    const form = document.querySelector('#bookingForm');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const urls = {units: project => `/api/projects/${project}/available-units`, unit: id => `/api/units/${id}`, milestones: id => `/api/payment-schemes/${id}/milestones?project_id=${projectSelect.value}`, schemes: '/api/payment-schemes', partners: '/api/channel-partners', store: '/api/bookings', pan: '/api/customers/verify-pan'};
    const banner = document.querySelector('#statusBanner');
    const unitSearch = document.querySelector('#unitSearch');
    const resultBox = document.querySelector('#unitResults');
    const projectSelect = document.querySelector('#projectId');
    const schemeSelect = document.querySelector('#paymentScheme');
    let units = [];
    let selectedUnit = null;
    let paymentCount = 0;
    const keyInput = document.querySelector('#idempotencyKey');
    if (!keyInput.value || keyInput.value.length !== 36) keyInput.value = crypto.randomUUID().replaceAll('-', '') + crypto.randomUUID().replaceAll('-', '');

    const openAccordion = name => {
        const section = document.querySelector(`[data-accordion="${name}"]`);
        if (!section) return;

        section.classList.add('open');
        section.querySelector('.section-head').setAttribute('aria-expanded', 'true');
    };
    document.querySelectorAll('.section-head').forEach(button => {
        button.addEventListener('click', () => {
            const section = button.closest('.section');
            const isOpen = section.classList.toggle('open');
            button.setAttribute('aria-expanded', String(isOpen));
        });
    });

    document.querySelector('#menuToggle').addEventListener('click', () => document.querySelector('.layout').classList.toggle('sidebar-collapsed'));

    const addOwner = () => {
        const index = document.querySelectorAll('.co-owner').length;
        const card = document.createElement('div'); card.className = 'owner-card co-owner';
        card.innerHTML = `<div class="owner-card-head"><span>Additional Owner ${index + 1}</span><button type="button" class="btn btn-danger remove-owner">− Remove</button></div><div class="grid">
            <div class="field"><label class="field-label">Name <span class="required">*</span></label><input class="control" required name="additional_owners[${index}][name]" placeholder="Full name"></div>
            <div class="field"><label class="field-label">Email</label><input class="control" type="email" name="additional_owners[${index}][email]" placeholder="name@example.com"></div>
            <div class="field"><label class="field-label">Mobile <span class="required">*</span></label><input class="control" type="tel" required name="additional_owners[${index}][mobile]" placeholder="Mobile number"></div>
            <div class="field"><label class="field-label">Mobile (Office)</label><input class="control" type="tel" name="additional_owners[${index}][office_mobile]" placeholder="Office number"></div>
            <div class="field"><label class="field-label">Mobile Number (Resident)</label><input class="control" type="tel" name="additional_owners[${index}][resident_mobile]" placeholder="Residential number"></div>
            <div class="field"><label class="field-label">PAN Card Number</label><input class="control" maxlength="10" name="additional_owners[${index}][pan_number]" placeholder="ABCDE1234F" style="text-transform:uppercase"></div>
            <div class="field"><label class="field-label">PAN Card Document</label><input class="control" type="file" name="additional_owners[${index}][pan_document]" accept=".pdf,.jpg,.jpeg,.png"></div>
            <div class="field"><label class="field-label">Aadhaar Card Document</label><input class="control" type="file" name="additional_owners[${index}][aadhaar_document]" accept=".pdf,.jpg,.jpeg,.png"></div>
            <div class="field"><label class="field-label">Owner Photo</label><input class="control" type="file" name="additional_owners[${index}][photo]" accept="image/jpeg,image/png"></div>
            <div class="field span2"><label class="field-label">Address</label><textarea class="control textarea" name="additional_owners[${index}][address]" placeholder="Full postal address"></textarea></div>
        </div>`;
        card.querySelector('.remove-owner').addEventListener('click', () => { card.remove(); renumberOwners(); });
        document.querySelector('#additionalOwners').append(card);
    };
    const renumberOwners = () => document.querySelectorAll('.co-owner').forEach((card, index) => {
        card.querySelector('.owner-card-head span').textContent = `Additional Owner ${index + 1}`;
        card.querySelectorAll('[name]').forEach(input => input.name = input.name.replace(/additional_owners\[\d+\]/, `additional_owners[${index}]`));
    });
    document.querySelector('#addOwner').addEventListener('click', addOwner);

    const fetchJson = async url => { const response = await fetch(url, {headers:{Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}}); if (!response.ok) throw new Error('Unable to load information. Please retry.'); return response.json(); };

    projectSelect.addEventListener('change', async () => {
        selectedUnit = null; document.querySelector('#unitId').value = ''; unitSearch.value = ''; unitSearch.disabled = true; unitSearch.placeholder = 'Loading available units…';
        schemeSelect.innerHTML = '<option value="">Select a unit first</option>'; schemeSelect.disabled = true;
        ['unitFloor','unitType','unitArea'].forEach(id => document.getElementById(id).value = '');
        if (!projectSelect.value) { unitSearch.placeholder = 'Choose a project first'; return; }
        try { units = await fetchJson(urls.units(projectSelect.value)); unitSearch.disabled = false; unitSearch.placeholder = units.length ? 'Search unit number…' : 'No available units'; }
        catch (error) { unitSearch.placeholder = 'Could not load units'; bannerMessage(error.message, false); }
    });
    if (projectSelect.value) projectSelect.dispatchEvent(new Event('change'));
    const renderUnits = () => {
        const query = unitSearch.value.trim().toLowerCase();
        const filtered = units.filter(unit => `${unit.unit_number} ${unit.tower_name || ''} ${unit.type_name || ''}`.toLowerCase().includes(query));
        resultBox.innerHTML = filtered.map(unit => `<div class="search-result" data-unit="${unit.id}">${escapeHtml(unit.unit_number)}<small>${escapeHtml(unit.tower_name || 'Tower')} · ${escapeHtml(unit.floor_name || `Floor ${unit.floor_number ?? '—'}`)} · ${escapeHtml(unit.type_name || 'Unit')}</small></div>`).join('') || '<div class="empty-message">No available unit matches your search.</div>';
        resultBox.classList.add('show');
    };
    unitSearch.addEventListener('focus', renderUnits); unitSearch.addEventListener('input', renderUnits);
    resultBox.addEventListener('click', async event => {
        const option = event.target.closest('[data-unit]'); if (!option) return;
        try {
            const detail = await fetchJson(urls.unit(option.dataset.unit));
            selectedUnit = detail.unit; document.querySelector('#unitId').value = selectedUnit.id;
            unitSearch.value = `${selectedUnit.unit_number} · ${selectedUnit.tower_name || ''}`; resultBox.classList.remove('show');
            document.querySelector('#unitFloor').value = selectedUnit.floor_name || (selectedUnit.floor_number ? `Floor ${selectedUnit.floor_number}` : '—');
            document.querySelector('#unitType').value = selectedUnit.configuration || selectedUnit.type_name || '—';
            document.querySelector('#unitArea').value = selectedUnit.carpet_area ? `${selectedUnit.carpet_area} sq. ft. carpet` : selectedUnit.saleable_area ? `${selectedUnit.saleable_area} sq. ft. saleable` : '—';
            document.querySelector('#agreementValue').value = Number(selectedUnit.base_price || 0).toFixed(2); recalculate();
            schemeSelect.innerHTML = '<option value="">Select payment scheme</option>' + detail.payment_schemes.map(scheme => `<option value="${scheme.id}">${escapeHtml(scheme.name)}</option>`).join('');
            schemeSelect.disabled = false;
            if (detail.default_payment_scheme_id) {
                schemeSelect.value = String(detail.default_payment_scheme_id);
                if (schemeSelect.value) schemeSelect.dispatchEvent(new Event('change'));
            }
            const jodi = document.querySelector('#jodiUnit'); jodi.innerHTML = '<option value="">Select related unit</option>' + units.filter(unit => Number(unit.id) !== Number(selectedUnit.id)).map(unit => `<option value="${unit.id}">${escapeHtml(unit.unit_number)} · ${escapeHtml(unit.tower_name || '')}</option>`).join('');
        } catch (error) { bannerMessage(error.message, false); }
    });
    schemeSelect.addEventListener('change', async () => {
        const target = document.querySelector('#schemeMilestones');
        target.textContent = '';
        if (!schemeSelect.value) return;
        try {
            const milestones = await fetchJson(urls.milestones(schemeSelect.value));
            target.textContent = milestones.length
                ? `Installment rules: ${milestones.map(item => `${item.name} (${item.calculation_type === 'percentage' ? `${item.percentage}%` : `Rs. ${item.fixed_amount || '0.00'}`})`).join(' · ')}`
                : 'No installment milestones configured.';
        } catch { target.textContent = 'Installment rules could not be loaded.'; }
    });
    document.addEventListener('click', event => { if (!event.target.closest('.search-select')) resultBox.classList.remove('show'); });
    const escapeHtml = text => String(text ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));

    const recalculate = () => {
        const money = name => { const value = Number(form.elements[name]?.value || 0); return Number.isFinite(value) && value >= 0 ? Math.round(value * 100) : 0; };
        const basisPoints = Math.round(Math.min(100, Math.max(0, Number(document.querySelector('#stampPercentage').value || 0))) * 10000);
        const pricing = @json($pricingRules);
        const basis = money(`pricing[${pricing.stamp_duty_basis || 'agreement_value'}]`);
        const stamp = Math.floor((basis * basisPoints + 500000) / 1000000);
        const components = {agreement_value:money('pricing[agreement_value]'),tds_amount:money('pricing[tds_amount]'),gst_amount:money('pricing[gst_amount]'),other_charges:money('pricing[other_charges]'),other_charges_gst:money('pricing[other_charges_gst]'),stamp_duty_amount:stamp};
        let display = (pricing.display_components || []).reduce((total, key) => total + (components[key] || 0), 0);
        if (pricing.tds_treatment === 'add') display += components.tds_amount; else if (pricing.tds_treatment === 'deduct') display -= components.tds_amount;
        const rupees = cents => `Rs. ${(cents / 100).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
        document.querySelector('#stampAmount').textContent = rupees(stamp); document.querySelector('#displayAgreement').textContent = rupees(display);
    };
    form.querySelectorAll('.money').forEach(input => input.addEventListener('input', recalculate));
    recalculate();

    const addPaymentRow = () => {
        paymentCount += 1; const row = document.createElement('div'); row.className = 'payment-row';
        row.innerHTML = `<span class="payment-row-label">Booking Amount #${paymentCount}</span><input class="control" type="number" min="0.01" step="0.01" name="payments[${paymentCount-1}][amount]" placeholder="Rs. Amount"><select class="control" name="payments[${paymentCount-1}][type]">@foreach($paymentTypes as $type)<option>{{ $type }}</option>@endforeach</select><button type="button" class="btn btn-danger remove-payment" title="Remove payment">×</button>`;
        row.querySelector('.remove-payment').addEventListener('click', () => { row.remove(); renumberPayments(); }); document.querySelector('#paymentRows').append(row); renumberPayments();
    };
    const renumberPayments = () => { paymentCount = 0; document.querySelectorAll('.payment-row').forEach((row, index) => { paymentCount = index + 1; row.querySelector('.payment-row-label').textContent = `Booking Amount #${index+1}`; row.querySelector('input').name = `payments[${index}][amount]`; row.querySelector('select').name = `payments[${index}][type]`; }); };
    document.querySelector('#addPayment').addEventListener('click', addPaymentRow); addPaymentRow();

    let partners = [];
    let partnerTimer;
    const partnerSearch = document.querySelector('#partnerSearch');
    const partnerResults = document.querySelector('#partnerResults');
    const showNewPartner = () => {
        document.querySelector('#partnerId').value = '';
        document.querySelector('#selectedPartnerSummary').style.display = 'none';
        document.querySelector('#newPartnerFields').style.display = 'block';
        document.querySelectorAll('.partner-input').forEach(input => { input.disabled = false; input.value = ''; });
        partnerSearch.value = '';
    };
    const searchPartners = async () => {
        try {
            partners = await fetchJson(`${urls.partners}?q=${encodeURIComponent(partnerSearch.value.trim())}`);
            partnerResults.innerHTML = '<div class="search-result" data-new-partner="1">＋ New Partner / Not Listed</div>' + partners.map(partner => `<div class="search-result" data-partner="${partner.id}">${escapeHtml(partner.agent_name)}${partner.firm_name ? ` · ${escapeHtml(partner.firm_name)}` : ''}<small>${escapeHtml(partner.contact_number || partner.email || '')}</small></div>`).join('');
            partnerResults.classList.add('show');
        } catch { partnerResults.innerHTML = '<div class="empty-message">Partner directory could not be loaded.</div>'; partnerResults.classList.add('show'); }
    };
    partnerSearch.addEventListener('focus', searchPartners);
    partnerSearch.addEventListener('input', () => { document.querySelector('#partnerId').value = ''; clearTimeout(partnerTimer); partnerTimer = setTimeout(searchPartners, 250); });
    partnerResults.addEventListener('click', event => {
        if (event.target.closest('[data-new-partner]')) { partnerResults.classList.remove('show'); showNewPartner(); return; }
        const option = event.target.closest('[data-partner]'); if (!option) return;
        const partner = partners.find(item => Number(item.id) === Number(option.dataset.partner)); if (!partner) return;
        document.querySelector('#partnerId').value = partner.id;
        partnerSearch.value = `${partner.agent_name}${partner.firm_name ? ` · ${partner.firm_name}` : ''}`;
        partnerResults.classList.remove('show');
        document.querySelector('#newPartnerFields').style.display = 'block';
        const values = {'agent_name':partner.agent_name,'firm_name':partner.firm_name,'contact_number':partner.contact_number,'email':partner.email,'address':partner.address,'broker_rera_number':partner.broker_rera_number};
        document.querySelectorAll('.partner-input').forEach(input => { const key = input.name.match(/new_partner\[(.+)\]/)?.[1]; input.value = values[key] || ''; input.disabled = true; });
        const summary = document.querySelector('#selectedPartnerSummary'); summary.textContent = 'Existing partner selected. Partner profile fields are read-only.'; summary.style.display = 'block';
    });
    document.querySelector('#verifyPan').addEventListener('click', async () => {
        const input = document.querySelector('#panNumber'); const status = document.querySelector('#panStatus'); input.value = input.value.toUpperCase();
        if (!/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(input.value)) { status.textContent = 'Enter a valid PAN format before verification.'; status.className = 'inline-status error'; return; }
        status.textContent = 'Checking configured verification provider…';
        try { const response = await fetch(urls.pan, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({pan:input.value})}); const result = await response.json(); status.textContent = result.message; status.className = 'inline-status'; }
        catch { status.textContent = 'External verification is unavailable.'; status.className = 'inline-status error'; }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        if (!document.querySelector('#unitId').value) { bannerMessage('Select an available unit before saving.', false); openAccordion('booking'); return; }
        if (!schemeSelect.value) { bannerMessage('Choose a payment scheme for the selected project.', false); openAccordion('booking'); return; }
        const button = document.querySelector('#saveButton'); button.disabled = true; button.textContent = 'Saving…';
        try {
            const response = await fetch(urls.store, {method:'POST',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf},body:new FormData(form)});
            const result = await response.json();
            if (!response.ok) {
                const errors = result.errors ? Object.values(result.errors).flat().join(' ') : (result.message || 'Booking could not be saved.');
                bannerMessage(errors, false); const section = result.errors?.unit_id || result.errors?.payment_scheme_id ? 'booking' : 'owner'; openAccordion(section); return;
            }
            bannerMessage(`${result.message} Booking reference: ${result.booking.booking_number}`, true);
            window.location.assign(`/bookings/${result.booking.id}`);
        } catch { bannerMessage('A network error occurred. Your entered form data has been kept; try saving again.', false); }
        finally { button.disabled = false; button.textContent = 'Save Booking'; }
    });
    @if(request('created')) bannerMessage('Booking {{ request('created') }} was saved successfully.', true); @endif
})();
</script>
</body>
</html>
