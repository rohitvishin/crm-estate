@extends('layouts.crm')

@section('title', 'Projects')

@section('content')
    <div class="title-row">
        <div>
            <div class="crumb">Project Management</div>
            <h1>Projects</h1>
            <p>Manage project details, inventory, and delivery information.</p>
        </div>
        @if(auth()->user()->hasPermission('projects.create'))
            <a class="btn btn-primary" href="{{ route('projects.create') }}">＋ Add Project</a>
        @endif
    </div>

    <section class="card">
        <form method="get" action="{{ route('projects.index') }}" class="grid" style="align-items:end">
            <div class="field span2">
                <label for="search">Search name or project code</label>
                <input class="control" id="search" type="search" name="search" value="{{ $search }}" placeholder="Project name or code">
            </div>
            <div class="field">
                <label for="project_type">Project type</label>
                <select class="control" id="project_type" name="project_type">
                    <option value="">All types</option>
                    @foreach(['residential' => 'Residential', 'commercial' => 'Commercial', 'mixed_use' => 'Mixed use', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('project_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="city">City</label>
                <input class="control" id="city" name="city" value="{{ request('city') }}" placeholder="Filter by city">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="control" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach(['planning', 'active', 'under_construction', 'completed', 'on_hold', 'inactive'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline" href="{{ route('projects.index') }}">Clear</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    @foreach(['name' => 'Project', 'code' => 'Code', 'type' => 'Type', 'city' => 'City', 'towers' => 'Towers', 'floors' => 'Floors', 'units' => 'Units', 'status' => 'Status', 'created' => 'Created'] as $sortKey => $heading)
                        <th>
                            <a class="table-link" href="{{ route('projects.index', [...request()->query(), 'sort' => $sortKey, 'direction' => request('direction') === 'asc' ? 'desc' : 'asc']) }}">{{ $heading }} ↕</a>
                        </th>
                    @endforeach
                    <th>RERA number</th><th>Available</th><th>Reserved / booked</th><th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($projects as $project)
                    <tr>
                        <td><a class="table-link" href="{{ route('projects.show', $project) }}">{{ $project->name }}</a></td>
                        <td>{{ $project->code }}</td>
                        <td>{{ str($project->project_type ?? '—')->replace('_', ' ')->title() }}</td>
                        <td>{{ $project->city ?: '—' }}</td>
                        <td>{{ $project->towers_count }}</td>
                        <td>{{ $project->floors_count }}</td>
                        <td>{{ $project->units_count }}</td>
                        <td><span class="pill {{ $project->status }}">{{ str($project->status)->replace('_', ' ') }}</span></td>
                        <td>{{ $project->created_at->format('d M Y') }}</td>
                        <td>{{ $project->rera_number ?: '—' }}</td>
                        <td>{{ $project->available_units_count }}</td>
                        <td>{{ $project->booked_units_count }}</td>
                        <td class="actions-cell">
                            <a class="btn btn-soft btn-small" href="{{ route('projects.show', $project) }}">View</a>
                            @if(auth()->user()->hasPermission('projects.edit'))
                                <a class="btn btn-outline btn-small" href="{{ route('projects.edit', $project) }}">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="13">No projects match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $projects->links() }}</div>
    </section>
@endsection
