@extends('layouts.crm')

@section('title', 'Payment Schemes')

@section('content')
    @php
        $milestoneRows = old(
            'milestones',
            $editingScheme?->milestones->map(fn ($milestone) => [
                'name' => $milestone->name,
                'percentage' => $milestone->percentage,
            ])->all() ?? [['name' => '', 'percentage' => '']],
        );
        $canManageSchemes = auth()->user()->hasPermission('payment-schemes.manage');
    @endphp

    <div class="scheme-heading">
        <div>
            <div class="crumb">Management / Payment Schemes</div>
            <h1>Payment Schemes</h1>
            <p class="muted">
                {{ $currentProject ? 'Schemes available to '.$currentProject->name : 'Global payment schemes' }}
            </p>
        </div>
        @if($canManageSchemes)
            <button class="btn btn-primary" type="button" id="newSchemeButton">＋ Add New Scheme</button>
        @endif
    </div>

    <section class="card scheme-card">
        <div class="scheme-card-header">
            <h2><span class="scheme-icon">▤</span>Payment Schemes</h2>
            <form method="get" action="{{ route('payment-schemes.index') }}" class="scheme-search">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">
                <label class="sr-only" for="scheme-search">Search schemes</label>
                <input class="control" id="scheme-search" type="search" name="search" value="{{ $search }}" placeholder="Search schemes...">
                <button class="btn btn-outline btn-small" type="submit">Search</button>
            </form>
        </div>
        <div class="table-wrap">
            <table class="scheme-table">
                <thead>
                    <tr>
                        <th><a href="{{ route('payment-schemes.index', array_merge(request()->query(), ['sort' => 'name', 'direction' => $sort === 'name' && $direction === 'asc' ? 'desc' : 'asc'])) }}">Name <span aria-hidden="true">↕</span></a></th>
                        <th>Slabs</th>
                        <th>Default</th>
                        <th>Status</th>
                        <th><a href="{{ route('payment-schemes.index', array_merge(request()->query(), ['sort' => 'created', 'direction' => $sort === 'created' && $direction === 'asc' ? 'desc' : 'asc'])) }}">Created On <span aria-hidden="true">↕</span></a></th>
                        @if($canManageSchemes)<th>Actions</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($schemes as $scheme)
                        <tr>
                            <td>
                                <strong>{{ $scheme->name }}</strong>
                                @if($scheme->version > 1)<span class="scheme-version">v{{ $scheme->version }}</span>@endif
                                @if($scheme->project_id)<small>{{ $currentProject?->name ?? 'Project specific' }}</small>@else<small>All projects</small>@endif
                            </td>
                            <td>{{ $scheme->milestones_count }}</td>
                            <td>
                                @if($scheme->is_default)
                                    <span class="scheme-default">Default</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td><span class="pill {{ $scheme->is_active ? 'active' : 'inactive' }}">{{ $scheme->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>{{ $scheme->created_at?->format('d M, Y') }}</td>
                            @if($canManageSchemes)
                                <td>
                                    <div class="scheme-actions">
                                        <a class="scheme-icon-button" href="{{ route('payment-schemes.index', ['edit' => $scheme->id]) }}" aria-label="Edit {{ $scheme->name }}" title="Edit scheme">✎</a>
                                        <form method="post" action="{{ route('payment-schemes.default', $scheme) }}" onsubmit="return confirm('{{ $scheme->is_default ? 'Unset this default scheme?' : 'Set this as the default scheme for its scope?' }}')">
                                            @csrf @method('PATCH')
                                            <button class="scheme-text-action" type="submit">{{ $scheme->is_default ? 'Unset default' : 'Set default' }}</button>
                                        </form>
                                        <form method="post" action="{{ route('payment-schemes.status', $scheme) }}" onsubmit="return confirm('{{ $scheme->is_active ? 'Deactivate this scheme? Existing bookings will not change.' : 'Activate this scheme?' }}')">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $scheme->is_active ? '0' : '1' }}">
                                            <button class="scheme-text-action" type="submit">{{ $scheme->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="{{ $canManageSchemes ? 6 : 5 }}">No payment schemes found for this project.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $schemes->links() }}</div>
    </section>

    @if($canManageSchemes)
        <dialog class="scheme-modal" id="scheme-modal" @if($editingScheme || $errors->any()) data-open-on-load @endif aria-labelledby="scheme-modal-title">
            <form id="scheme-form" method="post"
                action="{{ $editingScheme ? route('payment-schemes.update', $editingScheme) : route('payment-schemes.store') }}">
                @csrf
                @if($editingScheme) @method('PUT') @endif
                <header class="scheme-modal-header">
                    <div>
                        <h2 id="scheme-modal-title">{{ $editingScheme ? 'Edit Scheme' : 'Create Scheme' }}</h2>
                        <p class="muted">Add payment milestones in the order they become due.</p>
                    </div>
                    <button class="scheme-close" type="button" aria-label="Close dialog" data-close-scheme>&times;</button>
                </header>
                <div class="scheme-modal-body">
                    <div class="field">
                        <label for="scheme-name">Name <span class="required">*</span></label>
                        <input class="control" id="scheme-name" name="name" maxlength="255" required value="{{ old('name', $editingScheme?->name) }}" placeholder="e.g. Construction Linked Plan">
                        @error('name')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="scheme-description">Description</label>
                        <textarea class="control textarea" id="scheme-description" name="description" maxlength="5000" placeholder="Optional notes about this scheme">{{ old('description', $editingScheme?->description) }}</textarea>
                    </div>
                    <div class="field">
                        <label for="scheme-project">Applies to</label>
                        <select class="control" id="scheme-project" @if(!$editingScheme) name="project_id" @else disabled @endif>
                            <option value="" @selected((string) old('project_id', $editingScheme?->project_id) === '')>All projects (global)</option>
                            @if($currentProject)
                                <option value="{{ $currentProject->id }}" @selected((string) old('project_id', $editingScheme?->project_id ?? $currentProject->id) === (string) $currentProject->id)>{{ $currentProject->name }}</option>
                            @endif
                        </select>
                        @if($editingScheme)<input type="hidden" name="project_id" value="{{ $editingScheme->project_id }}">@endif
                    </div>
                    @error('project_id')<div class="error">{{ $message }}</div>@enderror

                    <div class="milestone-section">
                        <div class="milestone-heading">
                            <h3>Milestones</h3>
                            <span class="milestone-columns"><span>SLAB NAME</span><span>SLAB PERCENT</span><span>CUMULATIVE</span></span>
                        </div>
                        <div class="milestone-rows" id="milestone-rows">
                            @foreach($milestoneRows as $index => $milestone)
                                <div class="milestone-row">
                                    <input class="control milestone-name" name="milestones[{{ $index }}][name]" maxlength="255" required value="{{ $milestone['name'] ?? '' }}" placeholder="Milestone name" aria-label="Milestone name">
                                    <input class="control milestone-percentage" name="milestones[{{ $index }}][percentage]" type="number" min="0" max="100" step="0.0001" required value="{{ $milestone['percentage'] ?? '' }}" placeholder="0" aria-label="Slab percentage">
                                    <output class="milestone-cumulative" aria-label="Cumulative percentage">0%</output>
                                    <div class="milestone-controls">
                                        <button class="milestone-move" type="button" data-move="up" aria-label="Move milestone up" title="Move up">↑</button>
                                        <button class="milestone-move" type="button" data-move="down" aria-label="Move milestone down" title="Move down">↓</button>
                                        <button class="milestone-remove" type="button" aria-label="Remove milestone" title="Remove milestone">&minus;</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('milestones')<div class="error">{{ $message }}</div>@enderror
                        @foreach($errors->get('milestones.*') as $messages)
                            @foreach($messages as $message)<div class="error">{{ $message }}</div>@endforeach
                        @endforeach
                        <div class="milestone-footer">
                            <div class="scheme-total">
                                <strong>Total:</strong>
                                <output id="scheme-total">0%</output>
                                <span id="scheme-total-status" role="status">Enter milestones totaling 100%.</span>
                            </div>
                            <button class="btn btn-soft" type="button" id="add-milestone">＋ Add Milestone</button>
                        </div>
                        <p class="scheme-precision">Percentages support up to four decimal places and must total exactly 100.0000%.</p>
                    </div>
                </div>
                <footer class="scheme-modal-footer">
                    <button class="btn btn-outline" type="button" data-close-scheme>Cancel</button>
                    <button class="btn btn-primary" type="submit" id="save-scheme">Save Scheme</button>
                </footer>
            </form>
        </dialog>
    @endif

    <style>
        .scheme-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:19px}.scheme-heading h1{font-size:24px;letter-spacing:-.04em;margin:0;font-weight:720}.scheme-heading p{margin:5px 0 0}.scheme-card{padding:0;overflow:hidden}.scheme-card-header{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:18px 20px;border-bottom:1px solid #efedf4}.scheme-card-header h2{display:flex;align-items:center;gap:10px;margin:0;font-size:16px}.scheme-icon{color:#777489;font-size:17px}.scheme-search{display:flex;gap:7px;align-items:center;width:min(330px,100%)}.scheme-search .control{min-width:0}.scheme-table{min-width:760px}.scheme-table th a{color:inherit;text-decoration:none}.scheme-table td:first-child strong{display:block;color:#533048;font-weight:750}.scheme-table td:first-child small{display:block;color:var(--muted);font-size:10px;margin-top:3px}.scheme-default{display:inline-block;padding:4px 9px;border-radius:20px;background:#f0edf8;color:#625692;font-weight:700;font-size:10px}.scheme-version{margin-left:5px;color:var(--muted);font-size:10px}.scheme-actions{display:flex;align-items:center;gap:9px;white-space:nowrap}.scheme-icon-button{display:grid;place-items:center;width:30px;height:30px;border:0;border-radius:7px;background:transparent;color:#625692;font-size:17px;text-decoration:none}.scheme-icon-button:hover,.scheme-text-action:hover{background:#f3f1f8}.scheme-actions form{margin:0}.scheme-text-action{border:0;border-radius:5px;background:transparent;color:#625692;font:inherit;font-size:10px;font-weight:650;padding:6px;cursor:pointer}.scheme-modal{width:min(590px,calc(100% - 24px));max-width:590px;max-height:min(92vh,920px);padding:0;border:0;border-radius:12px;background:#fff;color:var(--ink);box-shadow:0 20px 60px #17152b55}.scheme-modal::backdrop{background:#17152b80;backdrop-filter:blur(2px)}.scheme-modal form{display:flex;flex-direction:column;max-height:min(92vh,920px)}.scheme-modal-header{display:flex;align-items:flex-start;justify-content:space-between;gap:15px;padding:20px 22px 15px;border-bottom:1px solid #efedf4}.scheme-modal-header h2{margin:0;font-size:19px}.scheme-modal-header p{margin:4px 0 0;font-size:11px}.scheme-close{flex:none;width:34px;height:34px;border:1px solid #dedde6;border-radius:50%;background:#fff;color:#767386;font-size:22px;line-height:1;cursor:pointer}.scheme-modal-body{overflow-y:auto;padding:17px 22px 20px}.scheme-modal-body>.field{margin-bottom:13px}.scheme-modal-body textarea.control{height:66px;resize:vertical}.milestone-section{margin-top:19px}.milestone-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px}.milestone-heading h3{margin:0;font-size:13px}.milestone-columns{display:grid;grid-template-columns:minmax(0,1fr) 108px 75px;gap:10px;color:#777489;font-size:9px;font-weight:750;letter-spacing:.06em}.milestone-row{display:grid;grid-template-columns:minmax(0,1fr) 108px 75px 74px;gap:9px;align-items:center;margin-bottom:8px}.milestone-row .control{height:39px;min-height:39px;font-size:11px}.milestone-cumulative{text-align:center;color:#777489;font-size:11px;font-weight:750}.milestone-controls{display:flex;justify-content:flex-end;gap:2px}.milestone-move,.milestone-remove{width:24px;height:26px;border:0;border-radius:5px;background:#f4f3f7;color:#625692;font-weight:700;cursor:pointer}.milestone-remove{color:#9e3f56}.milestone-move:disabled{opacity:.35;cursor:default}.milestone-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:13px;padding-top:12px;border-top:1px solid #efedf4}.scheme-total{display:flex;align-items:center;gap:9px;flex-wrap:wrap}.scheme-total strong{font-size:12px}.scheme-total output{min-width:65px;padding:7px 9px;border-radius:6px;background:#eef0f3;color:#333145;font-weight:650}.scheme-total span{font-size:10px;color:#a43d56}.scheme-total.valid span{color:#16764f}.scheme-precision{margin:7px 0 0;color:#9996a8;font-size:10px}.scheme-modal-footer{display:flex;justify-content:flex-end;gap:9px;padding:14px 22px;border-top:1px solid #efedf4;background:#fff}.scheme-modal-footer .btn{min-width:96px}.scheme-modal .error{margin:5px 0}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}@media(max-width:650px){.scheme-heading{align-items:flex-start;flex-direction:column}.scheme-card-header{align-items:stretch;flex-direction:column;padding:15px}.scheme-search{width:100%}.scheme-modal-body{padding:15px}.scheme-modal-header,.scheme-modal-footer{padding-left:15px;padding-right:15px}.milestone-heading{align-items:flex-start;flex-direction:column}.milestone-columns{display:none}.milestone-row{grid-template-columns:minmax(0,1fr) 94px 65px;gap:7px}.milestone-cumulative{grid-column:3;grid-row:1}.milestone-controls{grid-column:1/-1;justify-content:flex-end;margin-top:-3px}.milestone-footer{align-items:flex-start;flex-direction:column}.scheme-total{gap:7px}}
    </style>

    @if($canManageSchemes)
        <script>
            (() => {
                const modal = document.querySelector('#scheme-modal');
                const form = document.querySelector('#scheme-form');
                const rows = document.querySelector('#milestone-rows');
                const totalOutput = document.querySelector('#scheme-total');
                const totalStatus = document.querySelector('#scheme-total-status');
                const totalContainer = document.querySelector('.scheme-total');
                const modalTitle = document.querySelector('#scheme-modal-title');
                const saveButton = document.querySelector('#save-scheme');
                const initialAction = form.action;
                let dirty = false;
                let saving = false;

                const basisPoints = value => {
                    if (!/^\d{1,3}(?:\.\d{0,4})?$/.test(value)) return 0;
                    const [whole, fraction = ''] = value.split('.');
                    return Number(whole) * 10000 + Number(fraction.padEnd(4, '0'));
                };
                const formatPercentage = amount => {
                    const whole = Math.floor(amount / 10000);
                    const fraction = String(amount % 10000).padStart(4, '0').replace(/0+$/, '');
                    return `${whole}${fraction ? `.${fraction}` : ''}%`;
                };
                const renumberRows = () => {
                    [...rows.children].forEach((row, index, list) => {
                        row.querySelector('.milestone-name').name = `milestones[${index}][name]`;
                        row.querySelector('.milestone-percentage').name = `milestones[${index}][percentage]`;
                        row.querySelector('[data-move="up"]').disabled = index === 0;
                        row.querySelector('[data-move="down"]').disabled = index === list.length - 1;
                    });
                };
                const recalculate = () => {
                    let cumulative = 0;
                    [...rows.children].forEach(row => {
                        cumulative += basisPoints(row.querySelector('.milestone-percentage').value);
                        row.querySelector('.milestone-cumulative').textContent = formatPercentage(cumulative);
                    });
                    totalOutput.textContent = formatPercentage(cumulative);
                    const valid = rows.children.length > 0 && cumulative === 1000000;
                    totalContainer.classList.toggle('valid', valid);
                    totalStatus.textContent = valid ? 'Valid total' : 'Milestones must total exactly 100%.';
                    return valid;
                };
                const createRow = () => {
                    const row = document.createElement('div');
                    row.className = 'milestone-row';
                    row.innerHTML = '<input class="control milestone-name" maxlength="255" required placeholder="Milestone name" aria-label="Milestone name"><input class="control milestone-percentage" type="number" min="0" max="100" step="0.0001" required placeholder="0" aria-label="Slab percentage"><output class="milestone-cumulative" aria-label="Cumulative percentage">0%</output><div class="milestone-controls"><button class="milestone-move" type="button" data-move="up" aria-label="Move milestone up" title="Move up">↑</button><button class="milestone-move" type="button" data-move="down" aria-label="Move milestone down" title="Move down">↓</button><button class="milestone-remove" type="button" aria-label="Remove milestone" title="Remove milestone">&minus;</button></div>';
                    rows.append(row);
                    return row;
                };
                const resetForCreate = () => {
                    form.reset();
                    form.action = @json(route('payment-schemes.store'));
                    form.querySelector('input[name="_method"]')?.remove();
                    const hiddenProjectId = form.querySelector('input[name="project_id"]');
                    hiddenProjectId?.remove();
                    const projectSelect = document.querySelector('#scheme-project');
                    if (projectSelect) {
                        projectSelect.disabled = false;
                        projectSelect.name = 'project_id';
                        projectSelect.value = @json($currentProject?->id ? (string) $currentProject->id : '');
                    }
                    document.querySelector('#scheme-name').value = '';
                    document.querySelector('#scheme-description').value = '';
                    rows.replaceChildren();
                    createRow();
                    modalTitle.textContent = 'Create Scheme';
                    dirty = false;
                    saving = false;
                    renumberRows();
                    recalculate();
                };

                document.querySelector('#newSchemeButton')?.addEventListener('click', () => {
                    resetForCreate();
                    modal.showModal();
                    document.querySelector('#scheme-name').focus();
                });
                document.querySelector('#add-milestone').addEventListener('click', () => {
                    const row = createRow();
                    renumberRows();
                    recalculate();
                    dirty = true;
                    row.querySelector('.milestone-name').focus();
                });
                rows.addEventListener('input', event => {
                    if (event.target.matches('.milestone-percentage')) recalculate();
                    dirty = true;
                });
                rows.addEventListener('click', event => {
                    const remove = event.target.closest('.milestone-remove');
                    const move = event.target.closest('.milestone-move');
                    if (remove) {
                        remove.closest('.milestone-row').remove();
                        if (!rows.children.length) createRow();
                        renumberRows();
                        recalculate();
                        dirty = true;
                        return;
                    }
                    if (move) {
                        const row = move.closest('.milestone-row');
                        if (move.dataset.move === 'up' && row.previousElementSibling) {
                            rows.insertBefore(row, row.previousElementSibling);
                        } else if (move.dataset.move === 'down' && row.nextElementSibling) {
                            rows.insertBefore(row.nextElementSibling, row);
                        }
                        renumberRows();
                        recalculate();
                        dirty = true;
                    }
                });
                form.addEventListener('input', () => { dirty = true; });
                document.querySelectorAll('[data-close-scheme]').forEach(button => button.addEventListener('click', () => {
                    if (!dirty || window.confirm('Discard your unsaved scheme changes?')) modal.close();
                }));
                modal.addEventListener('cancel', event => {
                    if (dirty && !window.confirm('Discard your unsaved scheme changes?')) event.preventDefault();
                });
                form.addEventListener('submit', event => {
                    if (!recalculate()) {
                        event.preventDefault();
                        totalStatus.focus?.();
                        return;
                    }
                    renumberRows();
                    saving = true;
                    dirty = false;
                    saveButton.disabled = true;
                    saveButton.textContent = 'Saving…';
                });
                modal.addEventListener('close', () => {
                    if (!saving && form.querySelector('input[name="_method"]')) {
                        form.action = initialAction;
                    }
                });

                renumberRows();
                recalculate();
                if (modal.hasAttribute('data-open-on-load')) modal.showModal();
            })();
        </script>
    @endif
@endsection
