@extends('layouts.crm')

@section('title', 'Walk-In Management')

@push('styles')
    <style>
        .walkin-table{min-width:1450px}.filter-grid{align-items:end}.loading-note{color:var(--muted);font-size:11px;padding:8px 0}.sort-link{color:inherit;text-decoration:none}.sort-link:hover{color:var(--accent)}.filter-actions{display:flex;gap:8px;align-items:end}
    </style>
@endpush

@section('content')
    <div class="title-row">
        <div>
            <div class="crumb">Workspace / Walk-In Management</div>
            <h1>Walk-In Management</h1>
            <p>{{ number_format($totalWalkIns) }} total {{ str('walk-in')->plural($totalWalkIns) }}</p>
        </div>
        @if(auth()->user()->hasPermission('walk-ins.create'))
            <a class="btn btn-primary" href="{{ route('walk-ins.create') }}">＋ Add New Walk-In</a>
        @endif
    </div>

    <section class="card">
        <form method="get" action="{{ route('walk-ins.index') }}" class="grid filter-grid" id="walkInFilters">
            <div class="field span2">
                <label for="search">Search prospects</label>
                <input class="control" id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, mobile, email, or project">
            </div>
            <div class="field">
                <label for="project_id">Interested project</label>
                <select class="control" id="project_id" name="project_id">
                    <option value="">All projects</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="assigned_to">Assigned to</label>
                <select class="control" id="assigned_to" name="assigned_to">
                    <option value="">All salespeople</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) ($filters['assigned_to'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="lead_source_id">Discovery source</label>
                <select class="control" id="lead_source_id" name="lead_source_id">
                    <option value="">All sources</option>
                    @foreach($sources as $source)
                        <option value="{{ $source->id }}" @selected((string) ($filters['lead_source_id'] ?? '') === (string) $source->id)>{{ $source->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="visit_from">Visit date from</label>
                <input class="control" id="visit_from" type="date" name="visit_from" value="{{ $filters['visit_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="visit_to">Visit date to</label>
                <input class="control" id="visit_to" type="date" name="visit_to" value="{{ $filters['visit_to'] ?? '' }}">
            </div>
            <div class="field">
                <label for="budget">Budget</label>
                <select class="control" id="budget" name="budget">
                    <option value="">All budgets</option>
                    @foreach($budgetRanges as $key => $range)
                        <option value="{{ $key }}" @selected(($filters['budget'] ?? '') === $key)>{{ $range['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="per_page">Rows per page</label>
                <select class="control" id="per_page" name="per_page">
                    @foreach([10, 15, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) ($filters['per_page'] ?? 15) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </div>
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'date' }}">
            <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'desc' }}">
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline" href="{{ route('walk-ins.index') }}">Reset</a>
            </div>
        </form>
        <div class="loading-note" id="walkInLoading" role="status" hidden>Loading walk-ins…</div>
    </section>

    <section class="card">
        <div class="table-wrap">
            <table class="walkin-table">
                <thead>
                <tr>
                    <th>Sr. No.</th>
                    <th><a class="sort-link" href="{{ route('walk-ins.index', [...request()->query(), 'sort' => 'name', 'direction' => request('sort') === 'name' && request('direction') === 'asc' ? 'desc' : 'asc']) }}">Prospect Name ↕</a></th>
                    <th>Primary Contact Number</th>
                    <th>Email Address</th>
                    <th><a class="sort-link" href="{{ route('walk-ins.index', [...request()->query(), 'sort' => 'project', 'direction' => request('sort') === 'project' && request('direction') === 'asc' ? 'desc' : 'asc']) }}">Interested Project ↕</a></th>
                    <th>Interested In</th>
                    <th>Budget</th>
                    <th>Location Preferred</th>
                    <th>Discovery Source</th>
                    <th><a class="sort-link" href="{{ route('walk-ins.index', [...request()->query(), 'sort' => 'assigned', 'direction' => request('sort') === 'assigned' && request('direction') === 'asc' ? 'desc' : 'asc']) }}">Assigned To ↕</a></th>
                    <th><a class="sort-link" href="{{ route('walk-ins.index', [...request()->query(), 'sort' => 'date', 'direction' => request('sort') === 'date' && request('direction') === 'asc' ? 'desc' : 'asc']) }}">Visit Date ↕</a></th>
                    <th>Created Date</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($walkIns as $walkIn)
                    <tr>
                        <td>{{ $walkIn->serial_number }}</td>
                        <td><a class="table-link" href="{{ route('walk-ins.show', $walkIn) }}">{{ $walkIn->name }}</a></td>
                        <td>{{ $walkIn->phone }}</td>
                        <td>{{ $walkIn->email }}</td>
                        <td>{{ $walkIn->project?->name ?? '—' }}</td>
                        <td>{{ $walkIn->interested_in }}</td>
                        <td>{{ $walkIn->budget_label }}</td>
                        <td>{{ $walkIn->location_preferred }}</td>
                        <td>{{ $walkIn->discoverySource?->name ?? '—' }}</td>
                        <td>{{ $walkIn->assignedUser?->name ?? '—' }}</td>
                        <td>{{ $walkIn->visit_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $walkIn->created_at?->format('d M Y') ?? '—' }}</td>
                        <td class="actions-cell">
                            <a class="btn btn-soft btn-small" href="{{ route('walk-ins.show', $walkIn) }}">View</a>
                            @if(auth()->user()->hasPermission('walk-ins.edit'))
                                <a class="btn btn-outline btn-small" href="{{ route('walk-ins.edit', $walkIn) }}">Edit</a>
                            @endif
                            @if(auth()->user()->hasPermission('walk-ins.convert') && ! $walkIn->converted_at)
                                <form method="post" action="{{ route('walk-ins.convert', $walkIn) }}" data-confirm="Convert this prospect to a customer?">
                                    @csrf
                                    <button class="btn btn-soft btn-small" type="submit">Convert</button>
                                </form>
                            @endif
                            @if(auth()->user()->hasPermission('walk-ins.delete'))
                                <form method="post" action="{{ route('walk-ins.destroy', $walkIn) }}" data-confirm="Delete this Walk-In prospect? The record will be archived.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="empty" colspan="13">
                            @if($totalWalkIns === 0)
                                No Walk-In prospects have been created yet.
                                @if(auth()->user()->hasPermission('walk-ins.create'))
                                    <a class="table-link" href="{{ route('walk-ins.create') }}">Add your first Walk-In</a>.
                                @endif
                            @else
                                No Walk-In prospects match these filters. <a class="table-link" href="{{ route('walk-ins.index') }}">Clear filters</a>.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $walkIns->links() }}</div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelector('#walkInFilters')?.addEventListener('submit', () => {
            document.querySelector('#walkInLoading').hidden = false;
        });
        document.querySelectorAll('.pagination a, .sort-link').forEach((link) => {
            link.addEventListener('click', () => {
                document.querySelector('#walkInLoading').hidden = false;
            });
        });
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endpush
