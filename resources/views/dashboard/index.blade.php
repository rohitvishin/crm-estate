@extends('layouts.crm')

@section('title', 'Dashboard')

@push('styles')
    <style>
        .dashboard-heading{margin-bottom:20px}.dashboard-section-title{margin:0 0 12px;font-size:16px}.dashboard-filters{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:18px}.dashboard-filters .field{min-width:180px;max-width:260px;flex:1}.dashboard-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:16px}.dashboard-kpi{min-height:190px;display:flex;flex-direction:column;justify-content:space-between;margin:0}.dashboard-kpi-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.dashboard-kpi h2{font-size:13px;line-height:1.45;color:#656276;margin:0;font-weight:650}.dashboard-kpi .kpi-value{font-size:38px;line-height:1.15;letter-spacing:-.055em;font-weight:760;color:#302d49;margin:15px 0 4px}.dashboard-kpi .kpi-subtitle{color:var(--muted);font-size:11px}.dashboard-kpi-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px}.dashboard-kpi-footer .btn{font-size:11px}.dashboard-kpi .kpi-icon{width:37px;height:37px;display:grid;place-items:center;border-radius:11px;background:#f0edf8;color:#6b5d9c;font-size:17px}.dashboard-kpi .conversion-rate{color:#5d5394}.dashboard-kpi .units-sold-value{font-size:31px}.dashboard-kpi .available-units{color:#16815e;font-weight:650}.dashboard-period{max-width:155px;min-height:32px;padding:5px 8px;font-size:11px}.dashboard-custom-range{display:flex;gap:8px;margin-top:12px}.dashboard-custom-range .field{min-width:0;flex:1}.dashboard-custom-range[hidden]{display:none}.dashboard-secondary-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.42fr);gap:16px;align-items:start}.dashboard-secondary-grid .card{min-width:0;margin:0}.dashboard-section-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:13px}.dashboard-section-heading h2{margin:0}.dashboard-section-heading .btn{font-size:11px}.dashboard-units-table{min-width:400px}.dashboard-leads-table{min-width:680px}.project-group-row td{padding:9px 10px 6px;background:#faf9fc;color:#60588f;font-weight:700;font-size:11px}.dashboard-empty{color:var(--muted);text-align:center;padding:24px 12px}.dashboard-error{background:#fff0f2;color:#a43d56;border-radius:8px;padding:12px 14px;margin-bottom:16px}.dashboard-error[hidden]{display:none}.dashboard-loading{height:12px;width:62%;border-radius:8px;background:linear-gradient(90deg,#f1eff6,#faf9fc,#f1eff6);background-size:200% 100%;animation:dashboard-shimmer 1.3s infinite}.dashboard-loading[hidden]{display:none}@keyframes dashboard-shimmer{to{background-position:-200% 0}}.dashboard-dialog{width:min(980px,calc(100% - 24px));max-height:88vh;overflow:auto;border:1px solid var(--line);border-radius:14px;padding:22px;background:#fff;color:var(--ink);box-shadow:0 20px 70px #17142a40}.dashboard-dialog::backdrop{background:#201c35a8}.dashboard-dialog-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:16px}.dashboard-dialog-head h2{font-size:19px;margin:0}.dashboard-dialog-head p{color:var(--muted);margin:4px 0 0;font-size:12px}.dashboard-dialog-controls{display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:16px}.dashboard-dialog-controls .field{min-width:130px}.dashboard-dialog-close{border:0;background:#f2f0f7;color:#625b86;border-radius:8px;width:34px;height:34px;font-size:18px;cursor:pointer}.dashboard-report-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:12px 0 20px}.dashboard-report-stat{border:1px solid var(--line);border-radius:9px;padding:12px}.dashboard-report-stat strong{display:block;font-size:20px}.dashboard-report-stat span{font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}.dashboard-dialog .table-wrap{margin-bottom:18px}.dashboard-dialog table{min-width:520px}.dashboard-dialog .unit-breakdown-table{min-width:760px}.dashboard-dialog h3{margin:15px 0 8px}.dashboard-error-inline{color:#a43d56;padding:12px 0}.dashboard-error-inline[hidden]{display:none}@media(max-width:1000px){.dashboard-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-kpis .dashboard-kpi:last-child{grid-column:span 2}.dashboard-secondary-grid{grid-template-columns:1fr 1.25fr}}@media(max-width:760px){.dashboard-secondary-grid{grid-template-columns:1fr}.dashboard-filters .field{min-width:145px}.dashboard-report-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-dialog{padding:16px}}@media(max-width:560px){.dashboard-kpis{grid-template-columns:1fr}.dashboard-kpis .dashboard-kpi:last-child{grid-column:auto}.dashboard-kpi{min-height:168px}.dashboard-filters{display:grid;grid-template-columns:1fr 1fr}.dashboard-filters .field{min-width:0;max-width:none}.dashboard-period{max-width:145px}.dashboard-custom-range{flex-direction:column}.dashboard-report-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-section-heading{align-items:flex-start}}
    </style>
@endpush

@section('content')
    <div class="title-row dashboard-heading">
        <div>
            <div class="crumb">Workspace / Overview</div>
            <h1>Dashboard</h1>
            <p>Real-time performance across your projects.</p>
        </div>
    </div>

    <section class="dashboard-filters" aria-label="Dashboard filters">
        <div class="field">
            <label for="dashboardProject">Project</label>
            <select class="control" id="dashboardProject">
                <option value="">All active projects</option>
                @foreach($projects as $project)
                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        @if($canViewWalkIns)
            <div class="field">
                <label for="dashboardSalesperson">Salesperson</label>
                <select class="control" id="dashboardSalesperson">
                    <option value="">All salespeople</option>
                    @foreach($salespeople as $salesperson)
                        <option value="{{ $salesperson->id }}">{{ $salesperson->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </section>

    <div id="dashboardError" class="dashboard-error" role="alert" hidden>
        <span id="dashboardErrorMessage"></span>
        <button class="btn btn-outline btn-small" id="dashboardRetry" type="button">Retry</button>
    </div>

    <h2 class="dashboard-section-title">Conversion Analytics</h2>
    <section class="dashboard-kpis" aria-label="Conversion analytics" aria-busy="true" id="dashboardKpis">
        <article class="card dashboard-kpi">
            <div>
                <div class="dashboard-kpi-head">
                    <h2 title="Converted walk-ins are prospects created this month with a linked confirmed or active booking.">Monthly Walk-ins to Booking Conversion</h2>
                    <span class="kpi-icon" aria-hidden="true">↗</span>
                </div>
                <div class="kpi-value conversion-rate" id="conversionRate">—</div>
                <div class="kpi-subtitle" id="conversionSummary">Loading monthly conversion…</div>
                <div class="dashboard-loading" data-skeleton></div>
            </div>
            <div class="dashboard-kpi-footer">
                <span class="muted" id="conversionCardMonth"></span>
                @if($canViewWalkIns)
                    <button class="btn btn-soft" id="openConversionBreakdown" type="button">View Monthly Conversions</button>
                @endif
            </div>
        </article>

        <article class="card dashboard-kpi">
            <div>
                <div class="dashboard-kpi-head">
                    <h2 id="walkInTitle" title="Walk-ins are counted by their record creation timestamp in the selected calendar period.">This Week Walk-ins</h2>
                    <select class="control dashboard-period" id="walkInPeriod" aria-label="Walk-in reporting period">
                        <option value="this_week">This Week</option>
                        <option value="last_week">Last Week</option>
                        <option value="this_month">This Month</option>
                        <option value="last_month">Last Month</option>
                        <option value="this_year">This Year</option>
                        <option value="custom">Custom Date Range</option>
                    </select>
                </div>
                <div class="kpi-value" id="walkInTotal">—</div>
                <div class="kpi-subtitle" id="walkInPeriodLabel">Loading walk-in activity…</div>
                <div class="dashboard-loading" data-skeleton></div>
                <div class="dashboard-custom-range" id="customDateRange" hidden>
                    <div class="field">
                        <label for="walkInStartDate">Start date</label>
                        <input class="control" type="date" id="walkInStartDate">
                    </div>
                    <div class="field">
                        <label for="walkInEndDate">End date</label>
                        <input class="control" type="date" id="walkInEndDate">
                    </div>
                </div>
            </div>
            <div class="dashboard-kpi-footer">
                <span class="muted">Prospects created</span>
                <span aria-hidden="true">◷</span>
            </div>
        </article>

        <article class="card dashboard-kpi">
            <div>
                <div class="dashboard-kpi-head">
                    <h2 title="Sold units are distinct inventory units linked to a confirmed or active booking; cancelled bookings are excluded.">Units Sold</h2>
                    <span class="kpi-icon" aria-hidden="true">⌂</span>
                </div>
                <div class="kpi-value units-sold-value" id="unitsSoldValue">—</div>
                <div class="kpi-subtitle"><span class="available-units" id="unitsAvailable">— available</span></div>
                <div class="dashboard-loading" data-skeleton></div>
            </div>
            <div class="dashboard-kpi-footer">
                <span class="muted">Sold / Total units</span>
                @if($canViewInventory)
                    <button class="btn btn-soft" id="openUnitBreakdown" type="button">View Breakdown</button>
                @endif
            </div>
        </article>
    </section>

    <div class="dashboard-secondary-grid">
        <section class="card" aria-labelledby="unitsSoldHeading">
            <div class="dashboard-section-heading">
                <h2 id="unitsSoldHeading">Units Sold</h2>
                @if($canViewInventory)
                    <button class="btn btn-outline btn-small" id="openUnitBreakdownSecondary" type="button">View Breakdown</button>
                @endif
            </div>
            <div class="table-wrap">
                <table class="dashboard-units-table">
                    <thead>
                    <tr><th>Wing</th><th>Type</th><th>Units Sold</th></tr>
                    </thead>
                    <tbody id="dashboardUnitsBody">
                    <tr><td class="dashboard-empty" colspan="3">Loading inventory…</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="dashboard-empty" id="dashboardUnitsEmpty" hidden>No inventory is available for this project.</div>
            @unless($canViewInventory)
                <p class="dashboard-empty">You do not have permission to view inventory data.</p>
            @endunless
        </section>

        <section class="card" aria-labelledby="leadsHeading">
            <div class="dashboard-section-heading">
                <h2 id="leadsHeading">Leads</h2>
                @if($canViewWalkIns)
                    <a class="btn btn-outline btn-small" href="{{ route('walk-ins.index') }}">View All Leads</a>
                @endif
            </div>
            <div class="table-wrap">
                <table class="dashboard-leads-table">
                    <thead>
                    <tr><th>Date</th><th>Prospect Name</th><th>Mobile</th><th>Interested In</th><th>Budget</th><th>Action</th></tr>
                    </thead>
                    <tbody id="dashboardLeadsBody">
                    <tr><td class="dashboard-empty" colspan="6">Loading latest walk-ins…</td></tr>
                    </tbody>
                </table>
            </div>
            @unless($canViewWalkIns)
                <p class="dashboard-empty">You do not have permission to view walk-in prospects.</p>
            @endunless
        </section>
    </div>

    @if($canViewWalkIns)
        <dialog class="dashboard-dialog" id="conversionDialog" aria-labelledby="conversionDialogTitle">
            <div class="dashboard-dialog-head">
                <div>
                    <h2 id="conversionDialogTitle">Monthly Conversion Breakdown</h2>
                    <p>Walk-ins created in the selected month and linked confirmed or active bookings.</p>
                </div>
                <button class="dashboard-dialog-close" type="button" data-close-dialog="conversionDialog" aria-label="Close conversion breakdown">×</button>
            </div>
            <div class="dashboard-dialog-controls">
                <div class="field">
                    <label for="conversionMonth">Month</label>
                    <select class="control" id="conversionMonth">
                        @foreach(range(1, 12) as $month)
                            <option value="{{ $month }}" @selected((int) now(config('app.timezone'))->format('n') === $month)>{{ \Carbon\Carbon::createFromDate((int) now(config('app.timezone'))->format('Y'), $month, 1)->format('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="conversionYear">Year</label>
                    <input class="control" type="number" id="conversionYear" min="1900" max="2100" value="{{ now(config('app.timezone'))->format('Y') }}">
                </div>
                <button class="btn btn-primary" id="loadConversionBreakdown" type="button">Apply</button>
            </div>
            <div class="dashboard-error-inline" id="conversionError" role="alert" hidden></div>
            <div id="conversionReport" hidden>
                <div class="dashboard-report-stats">
                    <div class="dashboard-report-stat"><strong id="reportMonth">—</strong><span>Month</span></div>
                    <div class="dashboard-report-stat"><strong id="reportTotalWalkIns">—</strong><span>Total walk-ins</span></div>
                    <div class="dashboard-report-stat"><strong id="reportConvertedWalkIns">—</strong><span>Converted walk-ins</span></div>
                    <div class="dashboard-report-stat"><strong id="reportPendingWalkIns">—</strong><span>Pending walk-ins</span></div>
                </div>
                <p><strong id="reportConversionRate">—</strong> conversion rate</p>
                <h3>Project-wise conversion</h3>
                <div class="table-wrap">
                    <table><thead><tr><th>Project</th><th>Total Walk-ins</th><th>Converted</th><th>Pending</th><th>Rate</th></tr></thead><tbody id="projectConversionRows"></tbody></table>
                </div>
                <h3>Salesperson-wise conversion</h3>
                <div class="table-wrap">
                    <table><thead><tr><th>Salesperson</th><th>Total Walk-ins</th><th>Converted</th><th>Pending</th><th>Rate</th></tr></thead><tbody id="salespersonConversionRows"></tbody></table>
                </div>
            </div>
        </dialog>
    @endif

    @if($canViewInventory)
        <dialog class="dashboard-dialog" id="unitDialog" aria-labelledby="unitDialogTitle">
            <div class="dashboard-dialog-head">
                <div>
                    <h2 id="unitDialogTitle">Units Sold Breakdown</h2>
                    <p>Inventory totals and distinct confirmed or active booking units.</p>
                </div>
                <button class="dashboard-dialog-close" type="button" data-close-dialog="unitDialog" aria-label="Close units breakdown">×</button>
            </div>
            <div class="dashboard-dialog-controls">
                <div class="field">
                    <label for="unitProjectFilter">Project</label>
                    <select class="control" id="unitProjectFilter">
                        <option value="">All active projects</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="unitWingFilter">Wing</label>
                    <select class="control" id="unitWingFilter"><option value="">All wings</option></select>
                </div>
                <button class="btn btn-primary" id="loadUnitBreakdown" type="button">Apply</button>
            </div>
            <div class="dashboard-error-inline" id="unitError" role="alert" hidden></div>
            <div class="dashboard-report-stats">
                <div class="dashboard-report-stat"><strong id="reportUnitTotal">—</strong><span>Total units</span></div>
                <div class="dashboard-report-stat"><strong id="reportUnitSold">—</strong><span>Units sold</span></div>
                <div class="dashboard-report-stat"><strong id="reportUnitAvailable">—</strong><span>Available</span></div>
            </div>
            <div class="table-wrap">
                <table class="unit-breakdown-table">
                    <thead><tr><th>Project</th><th>Wing</th><th>Type</th><th>Total Units</th><th>Units Sold</th><th>Available</th></tr></thead>
                    <tbody id="unitBreakdownRows"></tbody>
                </table>
            </div>
            <div class="dashboard-empty" id="unitBreakdownEmpty" hidden>No inventory is available for the selected filters.</div>
        </dialog>
    @endif
@endsection

@push('scripts')
    <script>
        (() => {
            const endpoints = @js([
                'overview' => route('api.dashboard.overview'),
                'monthlyConversions' => route('api.dashboard.monthly-conversions'),
                'walkIns' => route('api.dashboard.walk-ins'),
                'unitsSold' => route('api.dashboard.units-sold'),
                'conversionBreakdown' => route('api.dashboard.conversion-breakdown'),
                'unitBreakdown' => route('api.dashboard.unit-breakdown'),
            ]);
            const projectFilter = document.querySelector('#dashboardProject');
            const salespersonFilter = document.querySelector('#dashboardSalesperson');
            const periodFilter = document.querySelector('#walkInPeriod');
            const startDateFilter = document.querySelector('#walkInStartDate');
            const endDateFilter = document.querySelector('#walkInEndDate');
            const customDateRange = document.querySelector('#customDateRange');
            const kpis = document.querySelector('#dashboardKpis');
            const dashboardError = document.querySelector('#dashboardError');
            const dashboardErrorMessage = document.querySelector('#dashboardErrorMessage');
            const leadsBody = document.querySelector('#dashboardLeadsBody');
            const unitsBody = document.querySelector('#dashboardUnitsBody');
            const unitsEmpty = document.querySelector('#dashboardUnitsEmpty');
            let overviewRequestController = null;

            const formatNumber = value => new Intl.NumberFormat().format(Number(value || 0));
            const formatBudget = (minimum, maximum) => {
                if (minimum === null || minimum === undefined || minimum === '') return (maximum === null || maximum === undefined || maximum === '') ? 'Open' : '—';
                const format = value => new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 }).format(Number(value));
                return maximum === null || maximum === undefined || maximum === ''
                    ? `₹${format(minimum)}+`
                    : `₹${format(minimum)} – ₹${format(maximum)}`;
            };
            const createCell = (value) => {
                const cell = document.createElement('td');
                cell.textContent = value ?? '—';
                return cell;
            };
            const setError = (element, message) => {
                element.textContent = message;
                element.hidden = false;
            };
            const requestData = async (url, signal = undefined) => {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'The dashboard data could not be loaded.');
                }
                return payload.data;
            };
            const filterParams = () => {
                const params = new URLSearchParams();
                if (projectFilter?.value) params.set('project_id', projectFilter.value);
                if (salespersonFilter?.value) params.set('assigned_to', salespersonFilter.value);
                return params;
            };
            const clearDashboard = () => {
                document.querySelector('#conversionRate').textContent = '—';
                document.querySelector('#conversionSummary').textContent = '—';
                document.querySelector('#conversionCardMonth').textContent = '';
                document.querySelector('#walkInTotal').textContent = '—';
                document.querySelector('#walkInPeriodLabel').textContent = '—';
                document.querySelector('#unitsSoldValue').textContent = '—';
                document.querySelector('#unitsAvailable').textContent = '— available';
                leadsBody.replaceChildren();
                unitsBody.replaceChildren();
                unitsEmpty.hidden = true;
            };
            const renderLeads = (leads) => {
                leadsBody.replaceChildren();
                if (leads === null) {
                    const row = document.createElement('tr');
                    const cell = createCell('You do not have permission to view walk-in prospects.');
                    cell.colSpan = 6;
                    cell.className = 'dashboard-empty';
                    row.append(cell);
                    leadsBody.append(row);
                    return;
                }
                if (!leads.length) {
                    const row = document.createElement('tr');
                    const cell = createCell('No walk-in prospects found.');
                    cell.colSpan = 6;
                    cell.className = 'dashboard-empty';
                    row.append(cell);
                    leadsBody.append(row);
                    return;
                }
                leads.forEach((lead) => {
                    const row = document.createElement('tr');
                    row.append(createCell(lead.date ? new Date(`${lead.date}T00:00:00`).toLocaleDateString() : '—'));
                    row.append(createCell(lead.name));
                    row.append(createCell(lead.phone));
                    row.append(createCell(lead.interested_in));
                    row.append(createCell(formatBudget(lead.budget_min, lead.budget_max)));
                    const actionCell = document.createElement('td');
                    const link = document.createElement('a');
                    link.className = 'table-link';
                    link.href = lead.url;
                    link.textContent = 'View';
                    actionCell.append(link);
                    row.append(actionCell);
                    leadsBody.append(row);
                });
            };
            const renderUnits = (units) => {
                unitsBody.replaceChildren();
                if (units === null) {
                    const row = document.createElement('tr');
                    const cell = createCell('You do not have permission to view inventory data.');
                    cell.colSpan = 3;
                    cell.className = 'dashboard-empty';
                    row.append(cell);
                    unitsBody.append(row);
                    return;
                }
                if (!units.groups.length) {
                    unitsEmpty.hidden = false;
                    return;
                }
                unitsEmpty.hidden = true;
                let activeProject = null;
                units.groups.forEach((group) => {
                    if (activeProject !== group.project_name) {
                        activeProject = group.project_name;
                        const projectRow = document.createElement('tr');
                        const projectCell = createCell(activeProject);
                        projectCell.colSpan = 3;
                        projectCell.className = 'project-group-row';
                        projectRow.append(projectCell);
                        unitsBody.append(projectRow);
                    }
                    const row = document.createElement('tr');
                    row.append(createCell(group.tower_name));
                    row.append(createCell(group.unit_type));
                    row.append(createCell(`${formatNumber(group.units_sold)} / ${formatNumber(group.total_units)}`));
                    unitsBody.append(row);
                });
            };
            const buildOverviewUrl = () => {
                const params = filterParams();
                params.set('period', periodFilter.value);
                if (periodFilter.value === 'custom') {
                    params.set('start_date', startDateFilter.value);
                    params.set('end_date', endDateFilter.value);
                }
                return `${endpoints.overview}?${params.toString()}`;
            };
            const loadOverview = async () => {
                overviewRequestController?.abort();
                overviewRequestController = null;
                customDateRange.hidden = periodFilter.value !== 'custom';
                if (periodFilter.value === 'custom' && (!startDateFilter.value || !endDateFilter.value)) {
                    clearDashboard();
                    kpis.setAttribute('aria-busy', 'false');
                    setError(dashboardErrorMessage, 'Choose both a start date and an end date to view this custom range.');
                    dashboardError.hidden = false;
                    return;
                }
                dashboardError.hidden = true;
                clearDashboard();
                kpis.setAttribute('aria-busy', 'true');
                document.querySelectorAll('[data-skeleton]').forEach(skeleton => { skeleton.hidden = false; });
                const requestController = new AbortController();
                overviewRequestController = requestController;
                try {
                    const data = await requestData(buildOverviewUrl(), requestController.signal);
                    if (data.conversion) {
                        document.querySelector('#conversionRate').textContent = `${data.conversion.conversion_rate}%`;
                        document.querySelector('#conversionSummary').textContent =
                            `${formatNumber(data.conversion.converted_walk_ins)} converted of ${formatNumber(data.conversion.total_walk_ins)} walk-ins`;
                        document.querySelector('#conversionCardMonth').textContent = data.month;
                    } else {
                        document.querySelector('#conversionSummary').textContent = 'Access to walk-in data is restricted.';
                    }
                    if (data.walk_ins) {
                        document.querySelector('#walkInTotal').textContent = formatNumber(data.walk_ins.total);
                        document.querySelector('#walkInTitle').textContent = `${data.walk_ins.period.label} Walk-ins`;
                        document.querySelector('#walkInPeriodLabel').textContent =
                            `${data.walk_ins.period.label} · ${data.walk_ins.period.from} – ${data.walk_ins.period.to}`;
                    } else {
                        document.querySelector('#walkInPeriodLabel').textContent = 'Access to walk-in data is restricted.';
                    }
                    if (data.units) {
                        document.querySelector('#unitsSoldValue').textContent =
                            `${formatNumber(data.units.sold)} / ${formatNumber(data.units.total)}`;
                        document.querySelector('#unitsAvailable').textContent =
                            `${formatNumber(data.units.available)} available`;
                    } else {
                        document.querySelector('#unitsAvailable').textContent = 'Access to inventory data is restricted.';
                    }
                    renderLeads(data.recent_leads);
                    renderUnits(data.units);
                    dashboardError.hidden = true;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    clearDashboard();
                    setError(dashboardErrorMessage, error.message);
                    dashboardError.hidden = false;
                } finally {
                    if (overviewRequestController === requestController) {
                        overviewRequestController = null;
                        kpis.setAttribute('aria-busy', 'false');
                        document.querySelectorAll('[data-skeleton]').forEach(skeleton => { skeleton.hidden = true; });
                    }
                }
            };

            const conversionDialog = document.querySelector('#conversionDialog');
            const unitDialog = document.querySelector('#unitDialog');
            const conversionError = document.querySelector('#conversionError');
            const conversionReport = document.querySelector('#conversionReport');
            const monthFilter = document.querySelector('#conversionMonth');
            const yearFilter = document.querySelector('#conversionYear');
            const projectConversionRows = document.querySelector('#projectConversionRows');
            const salespersonConversionRows = document.querySelector('#salespersonConversionRows');

            const renderConversionRows = (target, rows) => {
                target.replaceChildren();
                if (!rows.length) {
                    const row = document.createElement('tr');
                    const cell = createCell('No records in this period.');
                    cell.colSpan = 5;
                    cell.className = 'dashboard-empty';
                    row.append(cell);
                    target.append(row);
                    return;
                }
                rows.forEach((item) => {
                    const row = document.createElement('tr');
                    row.append(createCell(item.name));
                    row.append(createCell(formatNumber(item.total_walk_ins)));
                    row.append(createCell(formatNumber(item.converted_walk_ins)));
                    row.append(createCell(formatNumber(item.pending_walk_ins)));
                    row.append(createCell(`${item.conversion_rate}%`));
                    target.append(row);
                });
            };
            const loadConversionBreakdown = async () => {
                conversionError.hidden = true;
                conversionReport.hidden = true;
                const params = filterParams();
                params.set('month', monthFilter.value);
                params.set('year', yearFilter.value);
                try {
                    const data = await requestData(`${endpoints.conversionBreakdown}?${params.toString()}`);
                    document.querySelector('#reportMonth').textContent = data.month;
                    document.querySelector('#reportTotalWalkIns').textContent = formatNumber(data.total_walk_ins);
                    document.querySelector('#reportConvertedWalkIns').textContent = formatNumber(data.converted_walk_ins);
                    document.querySelector('#reportPendingWalkIns').textContent = formatNumber(data.pending_walk_ins);
                    document.querySelector('#reportConversionRate').textContent = `${data.conversion_rate}%`;
                    renderConversionRows(projectConversionRows, data.project_conversion);
                    renderConversionRows(salespersonConversionRows, data.salesperson_conversion);
                    conversionReport.hidden = false;
                } catch (error) {
                    setError(conversionError, error.message);
                }
            };

            const unitProjectFilter = document.querySelector('#unitProjectFilter');
            const unitWingFilter = document.querySelector('#unitWingFilter');
            const unitError = document.querySelector('#unitError');
            const unitBreakdownRows = document.querySelector('#unitBreakdownRows');
            const unitBreakdownEmpty = document.querySelector('#unitBreakdownEmpty');
            const loadUnitBreakdown = async () => {
                unitError.hidden = true;
                unitBreakdownRows.replaceChildren();
                unitBreakdownEmpty.hidden = true;
                const params = new URLSearchParams();
                if (unitProjectFilter.value) params.set('project_id', unitProjectFilter.value);
                if (unitWingFilter.value) params.set('tower_id', unitWingFilter.value);
                try {
                    const data = await requestData(`${endpoints.unitBreakdown}?${params.toString()}`);
                    document.querySelector('#reportUnitTotal').textContent = formatNumber(data.total);
                    document.querySelector('#reportUnitSold').textContent = formatNumber(data.sold);
                    document.querySelector('#reportUnitAvailable').textContent = formatNumber(data.available);
                    const selectedWing = unitWingFilter.value;
                    unitWingFilter.replaceChildren(new Option('All wings', ''));
                    data.wings.forEach(wing => unitWingFilter.add(new Option(wing.name, wing.id)));
                    unitWingFilter.value = selectedWing;
                    if (!data.groups.length) {
                        unitBreakdownEmpty.hidden = false;
                        return;
                    }
                    data.groups.forEach((item) => {
                        const row = document.createElement('tr');
                        row.append(createCell(item.project_name));
                        row.append(createCell(item.tower_name));
                        row.append(createCell(item.unit_type));
                        row.append(createCell(formatNumber(item.total_units)));
                        row.append(createCell(formatNumber(item.units_sold)));
                        row.append(createCell(formatNumber(item.available_units)));
                        unitBreakdownRows.append(row);
                    });
                } catch (error) {
                    setError(unitError, error.message);
                }
            };

            projectFilter?.addEventListener('change', loadOverview);
            salespersonFilter?.addEventListener('change', loadOverview);
            periodFilter?.addEventListener('change', loadOverview);
            startDateFilter?.addEventListener('change', loadOverview);
            endDateFilter?.addEventListener('change', loadOverview);
            document.querySelector('#dashboardRetry').addEventListener('click', loadOverview);
            document.querySelector('#openConversionBreakdown')?.addEventListener('click', () => {
                conversionDialog.showModal();
                loadConversionBreakdown();
            });
            document.querySelector('#loadConversionBreakdown')?.addEventListener('click', loadConversionBreakdown);
            document.querySelector('#openUnitBreakdown')?.addEventListener('click', () => {
                unitProjectFilter.value = projectFilter.value;
                unitWingFilter.value = '';
                unitDialog.showModal();
                loadUnitBreakdown();
            });
            document.querySelector('#openUnitBreakdownSecondary')?.addEventListener('click', () => {
                unitProjectFilter.value = projectFilter.value;
                unitWingFilter.value = '';
                unitDialog.showModal();
                loadUnitBreakdown();
            });
            document.querySelector('#loadUnitBreakdown')?.addEventListener('click', loadUnitBreakdown);
            unitProjectFilter?.addEventListener('change', () => {
                unitWingFilter.value = '';
                loadUnitBreakdown();
            });
            unitWingFilter?.addEventListener('change', loadUnitBreakdown);
            document.querySelectorAll('[data-close-dialog]').forEach((button) => {
                button.addEventListener('click', () => document.querySelector(`#${button.dataset.closeDialog}`).close());
            });

            loadOverview();
        })();
    </script>
@endpush
