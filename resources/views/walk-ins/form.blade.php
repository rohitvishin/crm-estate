@extends('layouts.crm')

@section('title', $walkIn->exists ? 'Edit Walk-In' : 'New Walk-In')

@push('styles')
<style>
    /* ── Form card ── */
    .wi-card{background:#fff;border:1px solid var(--line);border-radius:12px;margin-bottom:18px;overflow:hidden}
    .wi-card-head{display:flex;align-items:center;gap:10px;padding:16px 22px;border-bottom:1px solid var(--line)}
    .wi-card-head .wi-card-icon{font-size:16px;color:var(--accent)}
    .wi-card-head h2{font-size:15px;font-weight:750;margin:0;letter-spacing:-.02em}
    .wi-card-body{padding:20px 22px}

    /* ── Sub-group header ── */
    .wi-group{display:flex;align-items:center;gap:8px;font-size:10px;font-weight:750;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin:0 0 16px;padding-bottom:8px;border-bottom:1px solid var(--line)}
    .wi-group+.grid{margin-bottom:0}
    .wi-group .wi-group-icon{font-size:13px}
    .wi-section-gap{margin-top:22px}

    /* ── Label with icon ── */
    .wi-label{display:flex;align-items:center;gap:5px;color:#555267;font-weight:650;font-size:11px;margin-bottom:6px}
    .wi-label .licon{font-size:12px;color:var(--muted)}

    /* ── Readonly serial ── */
    .readonly-number{background:#f8f7fb;color:#817d91}

    /* ── Partner mode tabs ── */
    .partner-mode-tabs{display:flex;gap:0;border:1px solid var(--line);border-radius:8px;overflow:hidden;width:fit-content;margin-bottom:18px}
    .partner-tab{padding:8px 18px;font:inherit;font-size:12px;font-weight:650;border:0;background:#fff;color:var(--muted);cursor:pointer;transition:background .12s,color .12s}
    .partner-tab:not(:last-child){border-right:1px solid var(--line)}
    .partner-tab.active{background:var(--accent);color:#fff}
    .partner-tab:hover:not(.active){background:#f7f5fb;color:var(--ink)}

    /* ── Partner panels ── */
    .partner-panel{transition:none}
    .partner-panel.hidden{display:none}
    .partner-autosave-note{display:flex;align-items:center;gap:7px;background:#f0faf5;border:1px solid #b6e5d2;border-radius:7px;padding:9px 12px;font-size:12px;color:#138a64;font-weight:600;margin-bottom:16px}
    .partner-summary{background:#f8f7fb;border:1px solid var(--line);border-radius:8px;padding:14px;margin-top:12px}
    .partner-empty-hint{color:var(--muted);font-size:12px;padding:10px 0}

    /* ── Save checkbox line ── */
    .save-partner-line{display:flex;align-items:center;gap:8px;color:#68657a;font-size:11px;margin-top:10px}
    .save-partner-line input{accent-color:var(--accent)}

    /* ── Email verify chip ── */
    .input-chip{display:flex;gap:0;border:1px solid #dfdee8;border-radius:7px;overflow:hidden}
    .input-chip .control{border:0;border-radius:0;flex:1}
    .input-chip .chip-btn{display:grid;place-items:center;padding:0 10px;background:#f0edf8;color:var(--accent);font-size:14px;cursor:pointer;border:0;border-left:1px solid #dfdee8}

    /* ── Footer ── */
    .wi-footer{display:flex;justify-content:flex-end;gap:9px;padding:20px 0 4px}

    @media(max-width:760px){.wi-card-body{padding:15px}}
</style>
@endpush

@section('content')
    @php
        $isEditing = $walkIn->exists;
        $budgetValue = old('budget');
        if ($budgetValue === null && $isEditing) {
            foreach ($options['budgetRanges'] as $key => $range) {
                if ($walkIn->budget_min === $range['min'] && $walkIn->budget_max === $range['max']) {
                    $budgetValue = $key;
                    break;
                }
            }
        }
        $partner = $walkIn->channelPartner;
        $partnerSearchDisplay = old('channel_partner_search',
            $partner ? trim($partner->agent_name . ($partner->firm_name ? ' — '.$partner->firm_name : '')) : ''
        );
    @endphp

    <div class="title-row">
        <div>
            <div class="crumb">
                <a class="table-link" href="{{ route('walk-ins.index') }}">Walk-In</a> /
                {{ $isEditing ? 'Edit' : 'New Walk In' }}
            </div>
            <h1>{{ $isEditing ? 'Edit Walk-In' : 'New Walk In' }}</h1>
        </div>
    </div>

    @if($options['projects']->isEmpty() || $options['sources']->isEmpty())
        <div class="banner fail" role="status">
            @if($options['projects']->isEmpty()) Add an active project before saving a Walk-In. @endif
            @if($options['sources']->isEmpty()) Add an active discovery source before saving a Walk-In. @endif
        </div>
    @endif

    <form method="post"
          action="{{ $isEditing ? route('walk-ins.update', $walkIn) : route('walk-ins.store') }}"
          data-walk-in-form
          novalidate>
        @csrf
        @if($isEditing)
            @method('PUT')
        @else
            <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
        @endif

        {{-- ══════════════════════════════════════════════════════════
             CARD 1 · VISIT DETAILS
        ══════════════════════════════════════════════════════════ --}}
        <div class="wi-card">
            <div class="wi-card-head">
                <span class="wi-card-icon">📅</span>
                <h2>Visit Details</h2>
            </div>
            <div class="wi-card-body">

                {{-- Essential Info --}}
                <div class="wi-group"><span class="wi-group-icon">ℹ</span> Essential Info</div>
                <div class="grid">
                    <div class="field">
                        <label class="wi-label" for="serial_number"><span class="licon">🔢</span> Sr No</label>
                        <input class="control readonly-number" id="serial_number"
                               value="{{ $walkIn->serial_number ?? 1 }}" readonly>
                    </div>
                    <div class="field span2">
                        <label class="wi-label" for="name"><span class="licon">👤</span> Prospect Name <span class="required">*</span></label>
                        <input class="control" id="name" name="name" maxlength="255" required
                               value="{{ old('name', $walkIn->name) }}"
                               placeholder="Full Name" autocomplete="name">
                        @error('name')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="visit_date"><span class="licon">📅</span> Date <span class="required">*</span></label>
                        <input class="control" id="visit_date" name="visit_date" type="date" required
                               value="{{ old('visit_date', $walkIn->visit_date?->format('Y-m-d') ?? today()->toDateString()) }}">
                        @error('visit_date')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="enquired_at"><span class="licon">📍</span> Enquired at</label>
                        <select class="control" id="enquired_at" name="enquired_at">
                            <option value="">--Select--</option>
                            @foreach($options['enquiredAtOptions'] as $enquiryLocation)
                                <option value="{{ $enquiryLocation }}"
                                    @selected(old('enquired_at', $walkIn->enquired_at) === $enquiryLocation)>
                                    {{ $enquiryLocation }}
                                </option>
                            @endforeach
                        </select>
                        @error('enquired_at')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Communication --}}
                <div class="wi-group wi-section-gap"><span class="wi-group-icon">📞</span> Communication</div>
                <div class="grid">
                    <div class="field span2">
                        <label class="wi-label" for="email"><span class="licon">✉</span> Email address</label>
                        <div class="input-chip">
                            <input class="control" id="email" name="email" type="email" maxlength="255"
                                   value="{{ old('email', $walkIn->email) }}"
                                   placeholder="example@email.com" autocomplete="email">
                            <button type="button" class="chip-btn" title="Verify email" tabindex="-1">✉</button>
                        </div>
                        @error('email')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="phone"><span class="licon">📱</span> Primary Contact No <span class="required">*</span></label>
                        <input class="control" id="phone" name="phone" type="tel" maxlength="50" required
                               value="{{ old('phone', $walkIn->phone) }}"
                               placeholder="Mobile Number" autocomplete="tel">
                        <div class="error" id="phoneExistsMsg" hidden></div>
                        @error('phone')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field span2">
                        <label class="wi-label" for="residential_address"><span class="licon">🏠</span> Residential Address <span class="required">*</span></label>
                        <textarea class="control textarea" id="residential_address" name="residential_address" required
                                  placeholder="Enter residential address">{{ old('residential_address', $walkIn->residential_address) }}</textarea>
                        @error('residential_address')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="pin_code"><span class="licon">📮</span> Pin Code</label>
                        <input class="control" id="pin_code" name="pin_code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                               value="{{ old('pin_code', $walkIn->pin_code) }}"
                               placeholder="Optional" autocomplete="postal-code">
                        @error('pin_code')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Preferences & Discovery --}}
                <div class="wi-group wi-section-gap"><span class="wi-group-icon">⚙</span> Preferences &amp; Discovery</div>
                <div class="grid">
                    <div class="field">
                        <label class="wi-label" for="project_id">Interested Project <span class="required">*</span></label>
                        <select class="control" id="project_id" name="project_id" required>
                            <option value="">--Select--</option>
                            @foreach($options['projects'] as $project)
                                <option value="{{ $project->id }}"
                                    @selected((string) old('project_id', $walkIn->project_id) === (string) $project->id)>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('project_id')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="tower_id">Building / Tower</label>
                        <select class="control" id="tower_id" name="tower_id">
                            <option value="">--Select Project First--</option>
                        </select>
                        @error('tower_id')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="unit_id">Preferred Unit</label>
                        <select class="control" id="unit_id" name="unit_id">
                            <option value="">--Select Building First--</option>
                        </select>
                        @error('unit_id')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="budget">Budget <span class="required">*</span></label>
                        <select class="control" id="budget" name="budget" required>
                            <option value="">--Select--</option>
                            @foreach($options['budgetRanges'] as $key => $range)
                                <option value="{{ $key }}"
                                    @selected((string) old('budget', $budgetValue) === (string) $key)>
                                    {{ $range['label'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('budget')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="reason_for_purchase">Reason for Purchase</label>
                        <select class="control" id="reason_for_purchase" name="reason_for_purchase">
                            <option value="">--Select--</option>
                            @foreach($options['reasonsForPurchase'] as $reason)
                                <option value="{{ $reason }}"
                                    @selected(old('reason_for_purchase', $walkIn->reason_for_purchase) === $reason)>
                                    {{ $reason }}
                                </option>
                            @endforeach
                        </select>
                        @error('reason_for_purchase')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="lead_source_id">Discovery Source <span class="required">*</span></label>
                        <select class="control" id="lead_source_id" name="lead_source_id" required>
                            <option value="">--Select--</option>
                            @foreach($options['sources'] as $source)
                                <option value="{{ $source->id }}"
                                    @selected((string) old('lead_source_id', $walkIn->lead_source_id) === (string) $source->id)>
                                    {{ $source->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('lead_source_id')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label class="wi-label" for="assigned_to">Assign To <span class="required">*</span></label>
                        <select class="control" id="assigned_to" name="assigned_to" required>
                            <option value="">--Select User--</option>
                            @foreach($options['users'] as $user)
                                <option value="{{ $user->id }}"
                                    @selected((string) old('assigned_to', $walkIn->assigned_to) === (string) $user->id)>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('assigned_to')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    {{-- Hidden legacy fields kept for backward compat --}}
                    <input type="hidden" name="location_preferred" value="{{ old('location_preferred', $walkIn->location_preferred ?? 'N/A') }}">
                    <input type="hidden" name="interested_in" value="{{ old('interested_in', $walkIn->interested_in ?? 'Other') }}">
                </div>

            </div>{{-- /.wi-card-body --}}
        </div>{{-- /.wi-card --}}

        {{-- ══════════════════════════════════════════════════════════
             CARD 2 · CHANNEL PARTNER DETAILS
        ══════════════════════════════════════════════════════════ --}}
        <div class="wi-card">
            <div class="wi-card-head">
                <span class="wi-card-icon">👥</span>
                <h2>Channel Partner Details</h2>
            </div>
            <div class="wi-card-body">

                {{-- Mode toggle --}}
                @php
                    $partnerMode = old('partner_mode',
                        $walkIn->channel_partner_id ? 'existing' :
                        ($walkIn->channel_partner_agent_name ? 'new' : 'existing')
                    );
                @endphp
                <div class="partner-mode-tabs" role="tablist">
                    <button type="button" role="tab"
                        class="partner-tab {{ $partnerMode === 'existing' ? 'active' : '' }}"
                        data-mode="existing" aria-selected="{{ $partnerMode === 'existing' ? 'true' : 'false' }}">
                        Select Existing Partner
                    </button>
                    <button type="button" role="tab"
                        class="partner-tab {{ $partnerMode === 'new' ? 'active' : '' }}"
                        data-mode="new" aria-selected="{{ $partnerMode === 'new' ? 'true' : 'false' }}">
                        + Add New Partner
                    </button>
                </div>
                <input type="hidden" name="partner_mode" id="partnerMode" value="{{ $partnerMode }}">

                {{-- ── PANEL: existing partner ── --}}
                <div id="panelExisting" class="partner-panel {{ $partnerMode === 'existing' ? '' : 'hidden' }}">
                    @if($options['partners']->isEmpty())
                        <p class="partner-empty-hint">No channel partners saved yet. Use the <strong>Add New Partner</strong> tab to register one.</p>
                    @else
                        <div class="field" style="max-width:460px">
                            <label class="wi-label" for="partnerSelect"><span class="licon">👤</span> Select Partner</label>
                            <select class="control" id="partnerSelect" name="channel_partner_id">
                                <option value="">-- Select a partner --</option>
                                @foreach($options['partners'] as $cp)
                                    <option value="{{ $cp->id }}"
                                        data-agent="{{ $cp->agent_name }}"
                                        data-firm="{{ $cp->firm_name }}"
                                        data-phone="{{ $cp->contact_number }}"
                                        data-email="{{ $cp->email }}"
                                        data-address="{{ $cp->address }}"
                                        data-rera="{{ $cp->broker_rera_number }}"
                                        @selected((string) old('channel_partner_id', $walkIn->channel_partner_id) === (string) $cp->id)>
                                        {{ $cp->agent_name }}{{ $cp->firm_name ? ' — '.$cp->firm_name : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('channel_partner_id')<div class="error">{{ $message }}</div>@enderror
                        </div>

                        {{-- Read-only summary of selected partner --}}
                        <div id="existingPartnerSummary" class="partner-summary {{ old('channel_partner_id', $walkIn->channel_partner_id) ? '' : 'hidden' }}">
                            <div class="grid">
                                <div class="field">
                                    <label class="wi-label"><span class="licon">🪪</span> Agent Name</label>
                                    <input class="control" id="view_agent_name" readonly tabindex="-1"
                                        value="{{ old('channel_partner_id') ? '' : ($walkIn->channel_partner_agent_name ?? '') }}">
                                </div>
                                <div class="field">
                                    <label class="wi-label"><span class="licon">🏢</span> Firm Name</label>
                                    <input class="control" id="view_firm_name" readonly tabindex="-1"
                                        value="{{ old('channel_partner_id') ? '' : ($walkIn->channel_partner_firm_name ?? '') }}">
                                </div>
                                <div class="field">
                                    <label class="wi-label"><span class="licon">📞</span> Contact</label>
                                    <input class="control" id="view_contact" readonly tabindex="-1"
                                        value="{{ old('channel_partner_id') ? '' : ($walkIn->channel_partner_contact_number ?? '') }}">
                                </div>
                                <div class="field">
                                    <label class="wi-label"><span class="licon">✉</span> Email</label>
                                    <input class="control" id="view_email" readonly tabindex="-1"
                                        value="{{ old('channel_partner_id') ? '' : ($walkIn->channel_partner_email ?? '') }}">
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ── PANEL: new partner ── --}}
                <div id="panelNew" class="partner-panel {{ $partnerMode === 'new' ? '' : 'hidden' }}">
                    {{-- hidden: clear the existing partner ID when in new mode --}}
                    <div class="partner-autosave-note">
                        ✓ New partner details will be automatically saved to the Channel Partner master for future use.
                    </div>
                    <div class="grid">
                        <div class="field">
                            <label class="wi-label" for="channel_partner_agent_name"><span class="licon">🪪</span> Agent Name</label>
                            <input class="control" id="channel_partner_agent_name" name="channel_partner_agent_name"
                                   maxlength="255"
                                   value="{{ old('channel_partner_agent_name', $partnerMode === 'new' ? $walkIn->channel_partner_agent_name : '') }}"
                                   placeholder="Enter Agent Name">
                            @error('channel_partner_agent_name')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label class="wi-label" for="channel_partner_firm_name"><span class="licon">🏢</span> Firm Name</label>
                            <input class="control" id="channel_partner_firm_name" name="channel_partner_firm_name"
                                   maxlength="255"
                                   value="{{ old('channel_partner_firm_name', $partnerMode === 'new' ? $walkIn->channel_partner_firm_name : '') }}"
                                   placeholder="Enter Firm Name">
                            @error('channel_partner_firm_name')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label class="wi-label" for="channel_partner_contact_number"><span class="licon">📞</span> Contact Number</label>
                            <input class="control" id="channel_partner_contact_number" name="channel_partner_contact_number"
                                   type="tel" maxlength="50"
                                   value="{{ old('channel_partner_contact_number', $partnerMode === 'new' ? $walkIn->channel_partner_contact_number : '') }}"
                                   placeholder="Mobile Number">
                            @error('channel_partner_contact_number')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label class="wi-label" for="channel_partner_email"><span class="licon">✉</span> Email Address</label>
                            <input class="control" id="channel_partner_email" name="channel_partner_email"
                                   type="email" maxlength="255"
                                   value="{{ old('channel_partner_email', $partnerMode === 'new' ? $walkIn->channel_partner_email : '') }}"
                                   placeholder="partner@example.com">
                            @error('channel_partner_email')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field span2">
                            <label class="wi-label" for="channel_partner_address"><span class="licon">📍</span> Address</label>
                            <input class="control" id="channel_partner_address" name="channel_partner_address"
                                   maxlength="500"
                                   value="{{ old('channel_partner_address', $partnerMode === 'new' ? $walkIn->channel_partner_address : '') }}"
                                   placeholder="Office / Shop Address">
                            @error('channel_partner_address')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field span2">
                            <label class="wi-label" for="channel_partner_rera_number"><span class="licon">🪪</span> Broker RERA Number <span style="font-weight:400;color:var(--muted)">(Optional)</span></label>
                            <input class="control" id="channel_partner_rera_number" name="channel_partner_rera_number"
                                   maxlength="255"
                                   value="{{ old('channel_partner_rera_number', $partnerMode === 'new' ? $walkIn->channel_partner_rera_number : '') }}"
                                   placeholder="Enter RERA Number">
                            @error('channel_partner_rera_number')<div class="error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    {{-- Always auto-save new partners --}}
                    <input type="hidden" name="save_channel_partner" value="1">
                </div>

                <div class="field" style="max-width:460px;margin-top:16px">
                    <label class="wi-label" for="sourcing_manager_id"><span class="licon">👤</span> Sourcing Manager</label>
                    <select class="control" id="sourcing_manager_id" name="sourcing_manager_id">
                        <option value="">--Select Sourcing Manager--</option>
                        @foreach($options['users'] as $user)
                            <option value="{{ $user->id }}"
                                @selected((string) old('sourcing_manager_id', $walkIn->sourcing_manager_id) === (string) $user->id)>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('sourcing_manager_id')<div class="error">{{ $message }}</div>@enderror
                </div>

            </div>{{-- /.wi-card-body --}}
        </div>{{-- /.wi-card --}}

        @can('overrideDuplicates', \App\Models\WalkIn::class)
            <div class="wi-card">
                <div class="wi-card-body">
                    <label class="save-partner-line">
                        <input type="checkbox" name="allow_duplicate" value="1" @checked(old('allow_duplicate'))>
                        Allow saving if a matching prospect is found
                    </label>
                    @error('allow_duplicate')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
        @endcan

        {{-- Footer --}}
        <div class="wi-footer">
            <a class="btn btn-outline" href="{{ route('walk-ins.index') }}" data-cancel>Cancel</a>
            <button class="btn btn-primary" type="submit" data-save-button>
                ✓ {{ $isEditing ? 'Save Changes' : 'Save Prospect' }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.querySelector('[data-walk-in-form]');

    // ── Channel partner mode tabs ────────────────────────────────────────

    const partnerModeInput = document.querySelector('#partnerMode');
    const panelExisting    = document.querySelector('#panelExisting');
    const panelNew         = document.querySelector('#panelNew');
    const partnerSelect    = document.querySelector('#partnerSelect');
    const existingSummary  = document.querySelector('#existingPartnerSummary');
    const initMode         = partnerModeInput?.value || 'existing';

    // Summary view fields (read-only display in existing panel)
    const summaryFields = {
        agent_name:  document.querySelector('#view_agent_name'),
        firm_name:   document.querySelector('#view_firm_name'),
        contact:     document.querySelector('#view_contact'),
        email:       document.querySelector('#view_email'),
    };

    function setNewPanelDisabled(disabled) {
        panelNew?.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(el => {
            el.disabled = disabled;
        });
        // The hidden save_channel_partner input must always submit when panel is active
        const saveHidden = panelNew?.querySelector('input[name="save_channel_partner"]');
        if (saveHidden) saveHidden.disabled = disabled;
    }

    function switchMode(mode) {
        partnerModeInput.value = mode;
        if (mode === 'existing') {
            panelExisting?.classList.remove('hidden');
            panelNew?.classList.add('hidden');
            setNewPanelDisabled(true);
        } else {
            panelNew?.classList.remove('hidden');
            panelExisting?.classList.add('hidden');
            setNewPanelDisabled(false);
            if (partnerSelect) partnerSelect.value = '';
            existingSummary?.classList.add('hidden');
        }
        document.querySelectorAll('.partner-tab').forEach(tab => {
            const active = tab.dataset.mode === mode;
            tab.classList.toggle('active', active);
            tab.setAttribute('aria-selected', String(active));
        });
    }

    // Init on page load — disable inactive panel inputs so they don't submit
    setNewPanelDisabled(initMode === 'existing');

    document.querySelectorAll('.partner-tab').forEach(tab => {
        tab.addEventListener('click', () => switchMode(tab.dataset.mode));
    });

    // Fill read-only summary when existing partner is selected
    function fillExistingSummary(opt) {
        if (!opt?.value) {
            existingSummary?.classList.add('hidden');
            return;
        }
        if (summaryFields.agent_name) summaryFields.agent_name.value = opt.dataset.agent || '';
        if (summaryFields.firm_name)  summaryFields.firm_name.value  = opt.dataset.firm  || '';
        if (summaryFields.contact)    summaryFields.contact.value    = opt.dataset.phone || '';
        if (summaryFields.email)      summaryFields.email.value      = opt.dataset.email || '';
        existingSummary?.classList.remove('hidden');
    }

    partnerSelect?.addEventListener('change', () => {
        const opt = partnerSelect.options[partnerSelect.selectedIndex];
        fillExistingSummary(opt?.value ? opt : null);
    });

    // On load: if we already have a selected partner, show summary
    if (partnerSelect?.value) {
        fillExistingSummary(partnerSelect.options[partnerSelect.selectedIndex]);
    }

    // ── Cascading project → tower → unit ────────────────────────────────

    const projectSel = document.querySelector('#project_id');
    const towerSel   = document.querySelector('#tower_id');
    const unitSel    = document.querySelector('#unit_id');

    // Saved values for edit-mode restore
    const savedTowerId = '{{ old('tower_id', $walkIn->tower_id ?? '') }}';
    const savedUnitId  = '{{ old('unit_id',  $walkIn->unit_id  ?? '') }}';

    function resetSelect(sel, placeholder) {
        sel.innerHTML = `<option value="">${placeholder}</option>`;
        sel.disabled = true;
    }

    function populateSelect(sel, items, valueKey, labelFn, savedValue) {
        sel.innerHTML = '<option value="">--Select--</option>';
        items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item[valueKey];
            opt.textContent = labelFn(item);
            if (String(item[valueKey]) === String(savedValue)) opt.selected = true;
            sel.appendChild(opt);
        });
        sel.disabled = false;
    }

    async function loadTowers(projectId, restoreTower, restoreUnit) {
        resetSelect(towerSel, '--Select Building First--');
        resetSelect(unitSel,  '--Select Building First--');
        if (!projectId) return;

        try {
            const res = await fetch(`/api/walk-ins/projects/${projectId}/towers`);
            const data = await res.json();
            if (!data.length) {
                towerSel.innerHTML = '<option value="">No buildings found</option>';
                return;
            }
            populateSelect(towerSel, data, 'id', t => t.name, restoreTower);
            if (restoreTower) await loadUnits(restoreTower, restoreUnit);
        } catch (e) { /* network error — leave disabled */ }
    }

    async function loadUnits(towerId, restoreUnit) {
        resetSelect(unitSel, '--Select Unit First--');
        if (!towerId) return;

        try {
            const res = await fetch(`/api/walk-ins/towers/${towerId}/units`);
            const data = await res.json();
            if (!data.length) {
                unitSel.innerHTML = '<option value="">No units found</option>';
                return;
            }
            populateSelect(unitSel, data, 'id', u => {
                const config = u.configuration || u.unit_type_name;
                let label = config ? `${u.unit_number} - ${config}` : u.unit_number;
                if (u.status && u.status !== 'available') label += ` (${u.status})`;
                return label;
            }, restoreUnit);
        } catch (e) { /* leave disabled */ }
    }

    projectSel?.addEventListener('change', () => loadTowers(projectSel.value, '', ''));
    towerSel?.addEventListener('change',   () => loadUnits(towerSel.value, ''));

    // On page load: restore saved selections (edit or validation-failed re-render)
    if (projectSel?.value) {
        loadTowers(projectSel.value, savedTowerId, savedUnitId);
    } else {
        towerSel && (towerSel.disabled = true);
        unitSel  && (unitSel.disabled  = true);
    }

    // ── Duplicate primary contact check ─────────────────────────────────
    const phoneInput = document.querySelector('#phone');
    const phoneMsg   = document.querySelector('#phoneExistsMsg');
    const currentWalkInId = '{{ $walkIn->exists ? $walkIn->id : '' }}';
    let phoneCheckSeq = 0;

    async function checkPhone() {
        const seq = ++phoneCheckSeq;
        const phone = phoneInput.value.trim();
        phoneMsg.hidden = true;
        if (!phone) return;
        try {
            const params = new URLSearchParams({ phone });
            if (currentWalkInId) params.set('exclude', currentWalkInId);
            const res = await fetch(`/api/walk-ins/check-phone?${params}`, { headers: { Accept: 'application/json' } });
            if (!res.ok || seq !== phoneCheckSeq) return;
            const data = await res.json();
            if (data.exists) {
                phoneMsg.textContent = `Number already exists for ${data.projects.join(', ')}.`;
                phoneMsg.hidden = false;
            }
        } catch (e) { /* ignore network errors; server validates on submit */ }
    }
    phoneInput?.addEventListener('blur', checkPhone);
    phoneInput?.addEventListener('input', () => { phoneMsg.hidden = true; });
    if (phoneInput?.value) checkPhone();

    // ── Dirty / unsaved-changes guard ───────────────────────────────────
    let dirty = false, submitting = false;
    form?.addEventListener('input',  () => { dirty = true; });
    form?.addEventListener('change', () => { dirty = true; });
    window.addEventListener('beforeunload', e => {
        if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
    });
    document.querySelector('[data-cancel]')?.addEventListener('click', e => {
        if (dirty && !window.confirm('Discard your unsaved changes?')) e.preventDefault();
    });
    form?.addEventListener('submit', () => {
        submitting = true;
        const btn = document.querySelector('[data-save-button]');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
    });
})();
</script>
@endpush
