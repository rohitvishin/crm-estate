@extends('layouts.crm')

@section('title', $project->name)

@section('content')
    <div class="title-row">
        <div>
            <div class="crumb"><a class="table-link" href="{{ route('projects.index') }}">Projects</a> / Project overview</div>
            <h1>{{ $project->name }}</h1>
            <p>{{ $project->code }} · {{ $project->city ?: 'Location not set' }}</p>
        </div>
        <div class="actions">
            <span class="pill {{ $project->status }}">{{ str($project->status)->replace('_', ' ') }}</span>
            @if(auth()->user()->hasPermission('projects.edit'))
                <a class="btn btn-outline" href="{{ route('projects.edit', $project) }}">Edit project</a>
            @endif
            @if(auth()->user()->hasPermission('projects.deactivate'))
                <form method="post" action="{{ route('projects.status', $project) }}" onsubmit="return confirm('Change this project status? Existing records will be retained.')">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $project->status === 'inactive' ? 'active' : 'inactive' }}">
                    <button class="btn btn-soft" type="submit">{{ $project->status === 'inactive' ? 'Activate' : 'Deactivate' }}</button>
                </form>
            @endif
        </div>
    </div>

    <div class="stats">
        <div class="stat"><strong>{{ $project->towers_count }}</strong><span>Towers</span></div>
        <div class="stat"><strong>{{ $project->floors_count }}</strong><span>Floors</span></div>
        <div class="stat"><strong>{{ $project->units_count }}</strong><span>Total units</span></div>
        <div class="stat"><strong>{{ $project->available_units_count }}</strong><span>Available</span></div>
        <div class="stat"><strong>{{ $project->on_hold_units_count }}</strong><span>On hold</span></div>
        <div class="stat"><strong>{{ $project->booked_units_count }}</strong><span>Reserved / booked</span></div>
    </div>
    <div class="stats" style="grid-template-columns:repeat(1,minmax(0,200px))">
        <div class="stat"><strong>{{ $project->released_units_count }}</strong><span>Cancelled / released</span></div>
    </div>

    <nav class="section-nav" aria-label="Project sections">
        <a href="#overview">Overview</a>
        <a href="#towers">Towers and floors</a>
        <a href="#inventory">Inventory</a>
        @if($canViewDocuments)<a href="#documents">Documents</a>@endif
        <a href="#settings">Settings</a>
    </nav>

    <section class="card" id="overview">
        <h2>Overview</h2>
        <div class="grid">
            <div><label>Project type</label><div>{{ str($project->project_type ?? '—')->replace('_', ' ')->title() }}</div></div>
            <div><label>Address</label><div>{{ collect([$project->address_line_1, $project->address_line_2, $project->city, $project->state, $project->pincode, $project->country])->filter()->implode(', ') ?: '—' }}</div></div>
            <div><label>RERA number</label><div>{{ $project->rera_number ?: '—' }}</div><div class="help">A number entered here is not confirmation of legal compliance.</div></div>
            <div><label>RERA validity</label><div>{{ $project->rera_valid_until?->format('d M Y') ?? '—' }}</div></div>
            <div><label>Launch date</label><div>{{ $project->launch_date?->format('d M Y') ?? '—' }}</div></div>
            <div><label>Construction start</label><div>{{ $project->construction_start_date?->format('d M Y') ?? '—' }}</div></div>
            <div><label>Expected completion</label><div>{{ $project->expected_completion_date?->format('d M Y') ?? $project->completion_date?->format('d M Y') ?? '—' }}</div></div>
            <div><label>Actual completion</label><div>{{ $project->actual_completion_date?->format('d M Y') ?? '—' }}</div></div>
            <div><label>Possession start</label><div>{{ $project->possession_start_date?->format('d M Y') ?? '—' }}</div></div>
            <div><label>Project contact</label><div>{{ $project->contact_name ?: '—' }}</div><div class="help">{{ $project->contact_email }} {{ $project->contact_phone ? '· '.$project->contact_phone : '' }}</div></div>
            <div class="field span2"><label>Description</label><div>{{ $project->description ?: '—' }}</div></div>
        </div>
        @if($project->cover_image_path)
            <p><a class="table-link" href="{{ route('projects.cover.download', $project) }}">Download project cover image</a></p>
        @endif
    </section>

    <section class="card" id="towers">
        <h2>Towers and floors</h2>
        @if(auth()->user()->hasPermission('projects.towers.manage'))
            <form class="nested" method="post" action="{{ route('projects.towers.store', $project) }}">
                @csrf
                <h3>Add tower</h3>
                <div class="inline-form">
                    <div class="field"><label>Tower name *</label><input class="control" required name="name" maxlength="255" value="{{ old('name') }}"></div>
                    <div class="field"><label>Tower code *</label><input class="control" required name="code" maxlength="50" value="{{ old('code') }}"></div>
                    <div class="field"><label>Planned floors</label><input class="control" required type="number" min="0" max="500" name="total_floors" value="{{ old('total_floors', 0) }}"></div>
                    <div class="field"><label>Status</label><select class="control" name="status">@foreach(['active','inactive','under_construction','completed','on_hold'] as $status)<option value="{{ $status }}">{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select></div>
                    <button class="btn btn-primary" type="submit">Add tower</button>
                </div>
                <div class="field" style="margin-top:10px"><label>Tower description</label><input class="control" name="description" value="{{ old('description') }}"></div>
            </form>
        @endif

        @forelse($project->towers as $tower)
            <article class="nested">
                <div class="nested-head">
                    <h3>{{ $tower->name }} <span class="muted">({{ $tower->code ?: 'No code' }})</span></h3>
                    <div><span class="pill {{ $tower->status }}">{{ str($tower->status)->replace('_', ' ') }}</span> <span class="muted">{{ $tower->units_count }} units ({{ $tower->available_units_count }} available, {{ $tower->booked_units_count }} reserved/booked) · {{ $tower->floors->count() }} configured floors</span></div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Floor</th><th>Status</th><th>Total units</th><th>Available</th><th>Reserved / booked</th><th>Description</th><th></th></tr></thead>
                        <tbody>
                        @forelse($tower->floors as $floor)
                            <tr>
                                <td>{{ $floor->name ?: 'Floor '.$floor->floor_number }} <span class="muted">(#{{ $floor->floor_number }})</span></td>
                                <td><span class="pill {{ $floor->status }}">{{ str($floor->status)->replace('_', ' ') }}</span></td>
                                <td>{{ $floor->units_count }}</td><td>{{ $floor->available_units_count }}</td>
                                <td>{{ $floor->booked_units_count }}</td><td>{{ $floor->description ?: '—' }}</td>
                                <td>
                                    @if(auth()->user()->hasPermission('projects.towers.manage'))
                                        <details><summary class="table-link">Edit floor</summary>
                                            <form class="inline-form" style="margin-top:8px" method="post" action="{{ route('projects.floors.update', [$project, $tower, $floor]) }}">
                                                @csrf @method('PUT')
                                                <div class="field"><label>Floor number</label><input class="control" type="number" min="-100" max="500" required name="floor_number" value="{{ $floor->floor_number }}"></div>
                                                <div class="field"><label>Display name</label><input class="control" name="name" value="{{ $floor->name }}"></div>
                                                <div class="field"><label>Status</label><select class="control" name="status">@foreach(['active','inactive','on_hold'] as $status)<option value="{{ $status }}" @selected($floor->status === $status)>{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select></div>
                                                <div class="field"><label>Description</label><input class="control" name="description" value="{{ $floor->description }}"></div>
                                                <button class="btn btn-soft" type="submit">Save floor</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="7">No floors configured. Basement and ground floors can use negative or zero floor numbers.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if(auth()->user()->hasPermission('projects.towers.manage'))
                    <details class="nested">
                        <summary class="table-link">Edit tower details</summary>
                        <form class="inline-form" style="margin-top:10px" method="post" action="{{ route('projects.towers.update', [$project, $tower]) }}">
                            @csrf @method('PUT')
                            <div class="field"><label>Name</label><input class="control" required name="name" value="{{ $tower->name }}"></div>
                            <div class="field"><label>Code</label><input class="control" required name="code" value="{{ $tower->code }}"></div>
                            <div class="field"><label>Planned floors</label><input class="control" required type="number" min="0" max="500" name="total_floors" value="{{ $tower->total_floors }}"></div>
                            <div class="field"><label>Status</label><select class="control" name="status">@foreach(['active','inactive','under_construction','completed','on_hold'] as $status)<option value="{{ $status }}" @selected($tower->status === $status)>{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select></div>
                            <div class="field"><label>Description</label><input class="control" name="description" value="{{ $tower->description }}"></div>
                            <button class="btn btn-soft" type="submit">Save tower</button>
                        </form>
                    </details>
                    <form class="inline-form" method="post" action="{{ route('projects.floors.store', [$project, $tower]) }}">
                        @csrf
                        <div class="field"><label>Add floor number</label><input class="control" type="number" min="-100" max="500" required name="floor_number" placeholder="Basement -1, ground 0"></div>
                        <div class="field"><label>Floor display name</label><input class="control" name="name" placeholder="Basement, Ground, Podium"></div>
                        <div class="field"><label>Status</label><select class="control" name="status">@foreach(['active','inactive','on_hold'] as $status)<option value="{{ $status }}">{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select></div>
                        <div class="field"><label>Description</label><input class="control" name="description"></div>
                        <button class="btn btn-soft" type="submit">Add floor</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="empty">No towers have been configured yet.</div>
        @endforelse
    </section>

    <section class="card" id="inventory">
        <h2>Inventory</h2>
        <p class="muted">Availability is calculated from actual unit status and active unit holds; reserved units are included with booked units.</p>
        @if($canManageInventory)
            @php($selectedInventoryType = $project->unitTypes->firstWhere('id', (int) old('unit_type_id')))
            <details class="nested" {{ $errors->any() && old('_inventory_form') === 'create' ? 'open' : '' }}>
                <summary class="table-link">＋ Add inventory unit</summary>
                <form class="grid" style="margin-top:12px" method="post" action="{{ route('projects.inventory.store', $project) }}">
                    @csrf
                    <input type="hidden" name="_inventory_form" value="create">
                    <div class="field">
                        <label for="new-tower">Tower <span class="required">*</span></label>
                        <select class="control" id="new-tower" name="tower_id" required>
                            <option value="">Select tower</option>
                            @foreach($project->towers as $tower)
                                <option value="{{ $tower->id }}" @selected(old('tower_id') == $tower->id)>{{ $tower->name }} ({{ $tower->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="new-floor">Floor</label>
                        <select class="control" id="new-floor" name="floor_id">
                            <option value="">Select floor</option>
                            @foreach($project->towers as $tower)
                                @foreach($tower->floors as $floor)
                                    <option value="{{ $floor->id }}" @selected(old('floor_id') == $floor->id)>{{ $tower->name }} · {{ $floor->name ?: 'Floor '.$floor->floor_number }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="new-unit-type">Configuration</label>
                        <select class="control" id="new-unit-type" name="unit_type_id" data-inventory-configuration>
                            <option value="">Select configuration</option>
                            @foreach($project->unitTypes as $type)
                                @if($type->status === 'active')
                                    <option value="{{ $type->id }}"
                                        data-carpet-area="{{ $type->default_carpet_area }}"
                                        data-built-up-area="{{ $type->default_built_up_area }}"
                                        data-saleable-area="{{ $type->default_saleable_area }}"
                                        @selected(old('unit_type_id') == $type->id)>{{ $type->name }}{{ $type->configuration ? ' · '.$type->configuration : '' }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="new-unit-number">Unit number <span class="required">*</span></label>
                        <input class="control" id="new-unit-number" name="unit_number" maxlength="100" required value="{{ old('unit_number') }}" placeholder="A-101">
                    </div>
                    <div class="field"><label for="new-carpet-area">Carpet area (sq. ft.)</label><input class="control" id="new-carpet-area" data-inventory-area="carpet_area" type="number" min="0.01" step="0.01" name="carpet_area" value="{{ old('carpet_area', $selectedInventoryType?->default_carpet_area) }}"></div>
                    <div class="field"><label for="new-built-area">Built-up area (sq. ft.)</label><input class="control" id="new-built-area" data-inventory-area="built_up_area" type="number" min="0.01" step="0.01" name="built_up_area" value="{{ old('built_up_area', $selectedInventoryType?->default_built_up_area) }}"></div>
                    <div class="field"><label for="new-saleable-area">Saleable area (sq. ft.)</label><input class="control" id="new-saleable-area" data-inventory-area="saleable_area" type="number" min="0.01" step="0.01" name="saleable_area" value="{{ old('saleable_area', $selectedInventoryType?->default_saleable_area) }}"></div>
                    <div class="field">
                        <label for="new-unit-status">Status</label>
                        <select class="control" id="new-unit-status" name="status">
                            @foreach(['available', 'on_hold'] as $status)
                                <option value="{{ $status }}" @selected(old('status', 'available') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field span2"><label for="new-unit-description">Description</label><input class="control" id="new-unit-description" name="description" maxlength="10000" value="{{ old('description') }}"></div>
                    <div class="actions"><button class="btn btn-primary" type="submit">Add unit</button></div>
                </form>
            </details>
        @endif
        <form class="grid" method="get" action="{{ route('projects.show', $project) }}" style="align-items:end">
            <div class="field"><label for="unit-search">Unit number</label><input class="control" id="unit-search" name="search" value="{{ $unitFilters['search'] ?? '' }}"></div>
            <div class="field"><label for="unit-status">Availability status</label><select class="control" id="unit-status" name="status"><option value="">All statuses</option>@foreach(['available','reserved','booked','on_hold','cancelled','released'] as $status)<option value="{{ $status }}" @selected(($unitFilters['status'] ?? '') === $status)>{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select></div>
            <div class="field"><label for="tower-filter">Tower</label><select class="control" id="tower-filter" name="tower_id"><option value="">All towers</option>@foreach($project->towers as $tower)<option value="{{ $tower->id }}" @selected((string) ($unitFilters['tower_id'] ?? '') === (string) $tower->id)>{{ $tower->name }}</option>@endforeach</select></div>
            <div class="field"><label for="floor-filter">Floor</label><select class="control" id="floor-filter" name="floor_id"><option value="">All floors</option>@foreach($project->towers as $tower)@foreach($tower->floors as $floor)<option value="{{ $floor->id }}" @selected((string) ($unitFilters['floor_id'] ?? '') === (string) $floor->id)>{{ $tower->name }} · {{ $floor->name ?: 'Floor '.$floor->floor_number }}</option>@endforeach @endforeach</select></div>
            <div class="field"><label for="unit-type-filter">Configuration</label><select class="control" id="unit-type-filter" name="unit_type_id"><option value="">All configurations</option>@foreach($project->unitTypes as $type)<option value="{{ $type->id }}" @selected((string) ($unitFilters['unit_type_id'] ?? '') === (string) $type->id)>{{ $type->name }}</option>@endforeach</select></div>
            <div class="actions"><button class="btn btn-primary" type="submit">Filter units</button><a class="btn btn-outline" href="{{ route('projects.show', $project) }}#inventory">Clear</a></div>
        </form>
        <div class="table-wrap" style="margin-top:15px">
            <table>
                <thead><tr><th>Unit number</th><th>Tower</th><th>Floor</th><th>Configuration</th><th>Carpet area</th><th>Saleable area</th><th>Base price</th><th>Status</th>@if($canManageInventory)<th>Actions</th>@endif</tr></thead>
                <tbody>
                @forelse($units as $unit)
                    <tr>
                        <td>{{ $unit->unit_number }}</td><td>{{ $unit->tower?->name ?? '—' }}</td>
                        <td>{{ $unit->floor?->name ?? ($unit->floor ? 'Floor '.$unit->floor->floor_number : '—') }}</td>
                        <td>{{ $unit->unitType?->configuration ?: $unit->unitType?->name ?: '—' }}</td>
                        <td>{{ $unit->carpet_area ? number_format((float) $unit->carpet_area, 2).' sq. ft.' : '—' }}</td>
                        <td>{{ $unit->saleable_area ? number_format((float) $unit->saleable_area, 2).' sq. ft.' : '—' }}</td>
                        <td>Rs. {{ number_format((float) $unit->base_price, 2) }}</td>
                        <td><span class="pill {{ $unit->status }}">{{ str($unit->status)->replace('_', ' ') }}</span></td>
                        @if($canManageInventory)
                            <td>
                                <details>
                                    <summary class="table-link">Edit</summary>
                                    <form class="grid" style="min-width:500px;margin-top:10px" method="post" action="{{ route('projects.inventory.update', [$project, $unit]) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="_inventory_form" value="edit">
                                        <div class="field">
                                            <label>Tower</label>
                                            <select class="control" name="tower_id" required>
                                                @foreach($project->towers as $tower)
                                                    <option value="{{ $tower->id }}" @selected($unit->tower_id === $tower->id)>{{ $tower->name }} ({{ $tower->code }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Floor</label>
                                            <select class="control" name="floor_id">
                                                <option value="">No floor</option>
                                                @foreach($project->towers as $tower)
                                                    @foreach($tower->floors as $floor)
                                                        <option value="{{ $floor->id }}" @selected($unit->floor_id === $floor->id)>{{ $tower->name }} · {{ $floor->name ?: 'Floor '.$floor->floor_number }}</option>
                                                    @endforeach
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Configuration</label>
                                            <select class="control" name="unit_type_id" data-inventory-configuration>
                                                <option value="">No configuration</option>
                                                @foreach($project->unitTypes as $type)
                                                    <option value="{{ $type->id }}"
                                                        data-carpet-area="{{ $type->default_carpet_area }}"
                                                        data-built-up-area="{{ $type->default_built_up_area }}"
                                                        data-saleable-area="{{ $type->default_saleable_area }}"
                                                        @selected($unit->unit_type_id === $type->id)>{{ $type->name }}{{ $type->configuration ? ' · '.$type->configuration : '' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field"><label>Unit number</label><input class="control" required maxlength="100" name="unit_number" value="{{ $unit->unit_number }}"></div>
                                        <div class="field"><label>Carpet area</label><input class="control" data-inventory-area="carpet_area" type="number" min="0.01" step="0.01" name="carpet_area" value="{{ $unit->carpet_area }}"></div>
                                        <div class="field"><label>Built-up area</label><input class="control" data-inventory-area="built_up_area" type="number" min="0.01" step="0.01" name="built_up_area" value="{{ $unit->built_up_area }}"></div>
                                        <div class="field"><label>Saleable area</label><input class="control" data-inventory-area="saleable_area" type="number" min="0.01" step="0.01" name="saleable_area" value="{{ $unit->saleable_area }}"></div>
                                        <div class="field">
                                            <label>Status</label>
                                            <select class="control" name="status">
                                                @foreach(array_unique(['available', 'on_hold', 'cancelled', 'released', $unit->status]) as $status)
                                                    <option value="{{ $status }}" @selected($unit->status === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                                                @endforeach
                                            </select>
                                            <div class="help">Active bookings and holds restrict status changes.</div>
                                        </div>
                                        <div class="field span2"><label>Description</label><input class="control" maxlength="10000" name="description" value="{{ $unit->description }}"></div>
                                        <div class="actions"><button class="btn btn-soft" type="submit">Save unit</button></div>
                                    </form>
                                </details>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td class="empty" colspan="{{ $canManageInventory ? 9 : 8 }}">No inventory records match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $units->links() }}</div>
    </section>

    <section class="card" id="unit-configurations">
        <h2>Unit configurations</h2>
        @if(auth()->user()->hasPermission('projects.unit-types.manage'))
            <form class="nested" method="post" action="{{ route('projects.unit-types.store', $project) }}">
                @csrf
                <h3>Add a configuration</h3>
                <div class="grid">
                    <div class="field"><label>Name *</label><input class="control" required name="name" placeholder="2 Bedroom Apartment"></div>
                    <div class="field"><label>Code *</label><input class="control" required name="code" placeholder="2BHK"></div>
                    <div class="field"><label>Configuration</label><input class="control" name="configuration" placeholder="2 BHK"></div>
                    <div class="field"><label>Property type *</label><select class="control" name="property_type">@foreach(['residential','commercial','mixed_use','other'] as $type)<option value="{{ $type }}">{{ str($type)->replace('_',' ')->title() }}</option>@endforeach</select></div>
                    <div class="field"><label>Bedrooms</label><input class="control" type="number" min="0" max="30" name="bedrooms"></div>
                    <div class="field"><label>Bathrooms</label><input class="control" type="number" min="0" max="30" name="bathrooms"></div>
                    <div class="field"><label>Default carpet area</label><input class="control" type="number" min="0.01" step="0.01" name="default_carpet_area"></div>
                    <div class="field"><label>Default built-up area</label><input class="control" type="number" min="0.01" step="0.01" name="default_built_up_area"></div>
                    <div class="field"><label>Default saleable area</label><input class="control" type="number" min="0.01" step="0.01" name="default_saleable_area"></div>
                    <div class="field"><label>Base price (Rs.) *</label><input class="control" required type="number" min="0" step="0.01" name="default_base_price"></div>
                    <div class="field"><label>Status</label><select class="control" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                    <div class="field span2"><label>Description</label><input class="control" name="description"></div>
                    <button class="btn btn-primary" type="submit">Add configuration</button>
                </div>
            </form>
        @endif
        @forelse($project->unitTypes as $type)
            <details class="nested">
                <summary><strong>{{ $type->name }}</strong> · {{ $type->code ?: '—' }} · {{ $type->units_count }} units · <span class="pill {{ $type->status }}">{{ $type->status }}</span></summary>
                @if(auth()->user()->hasPermission('projects.unit-types.manage'))
                    <form class="grid" style="margin-top:12px" method="post" action="{{ route('projects.unit-types.update', [$project, $type]) }}">
                        @csrf @method('PUT')
                        <div class="field"><label>Name</label><input class="control" required name="name" value="{{ $type->name }}"></div>
                        <div class="field"><label>Code</label><input class="control" required name="code" value="{{ $type->code }}"></div>
                        <div class="field"><label>Configuration</label><input class="control" name="configuration" value="{{ $type->configuration }}"></div>
                        <div class="field"><label>Property type</label><select class="control" name="property_type">@foreach(['residential','commercial','mixed_use','other'] as $propertyType)<option value="{{ $propertyType }}" @selected($type->property_type === $propertyType)>{{ str($propertyType)->replace('_',' ')->title() }}</option>@endforeach</select></div>
                        <div class="field"><label>Bedrooms</label><input class="control" type="number" min="0" max="30" name="bedrooms" value="{{ $type->bedrooms }}"></div>
                        <div class="field"><label>Bathrooms</label><input class="control" type="number" min="0" max="30" name="bathrooms" value="{{ $type->bathrooms }}"></div>
                        <div class="field"><label>Carpet area</label><input class="control" type="number" min="0.01" step="0.01" name="default_carpet_area" value="{{ $type->default_carpet_area }}"></div>
                        <div class="field"><label>Built-up area</label><input class="control" type="number" min="0.01" step="0.01" name="default_built_up_area" value="{{ $type->default_built_up_area }}"></div>
                        <div class="field"><label>Saleable area</label><input class="control" type="number" min="0.01" step="0.01" name="default_saleable_area" value="{{ $type->default_saleable_area }}"></div>
                        <div class="field"><label>Base price (Rs.)</label><input class="control" required type="number" min="0" step="0.01" name="default_base_price" value="{{ $type->default_base_price }}"></div>
                        <div class="field"><label>Status</label><select class="control" name="status"><option value="active" @selected($type->status === 'active')>Active</option><option value="inactive" @selected($type->status === 'inactive')>Inactive</option></select></div>
                        <div class="field span2"><label>Description</label><input class="control" name="description" value="{{ $type->description }}"></div>
                        <button class="btn btn-soft" type="submit">Save configuration</button>
                    </form>
                @endif
            </details>
        @empty
            <div class="empty">No unit configurations have been defined.</div>
        @endforelse
    </section>

    @if($canViewDocuments)
        <section class="card" id="documents">
            <h2>Project documents</h2>
            @if($canManageDocuments)
                <form class="nested" method="post" enctype="multipart/form-data" action="{{ route('projects.documents.store', $project) }}">
                    @csrf
                    <div class="grid">
                        <div class="field"><label>Document name *</label><input class="control" required name="document_name" maxlength="255"></div>
                        <div class="field"><label>Document type *</label><select class="control" required name="document_type">@foreach(['rera_certificate'=>'RERA certificate','project_plan'=>'Project plan','approved_layout'=>'Approved layout','brochure'=>'Brochure','photograph'=>'Project photograph','other'=>'Other'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                        <div class="field"><label>File *</label><input class="control" required type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"></div>
                        <div class="field"><label class="check-line"><input type="checkbox" name="is_sensitive" value="1"> Sensitive document (restricted access)</label><button class="btn btn-primary" type="submit">Upload document</button></div>
                    </div>
                    <div class="help">PDF, images, Word, or Excel up to 20 MB. Files are stored privately.</div>
                </form>
            @endif
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Document</th><th>Type</th><th>Access</th><th>Uploaded by</th><th>Added</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($documents as $document)
                        <tr>
                            <td>{{ $document->document_name }}</td>
                            <td>{{ str($document->document_type)->replace('_', ' ')->title() }}</td>
                            <td>{{ $document->is_sensitive ? 'Restricted' : 'Standard' }}</td>
                            <td>{{ $document->uploader?->name ?? '—' }}</td>
                            <td>{{ $document->created_at?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $document->archived_at ? 'Archived' : 'Active' }}</td>
                            <td class="actions-cell">
                                <a class="btn btn-soft btn-small" href="{{ route('projects.documents.download', [$project, $document]) }}">Download</a>
                                @if(!$document->archived_at && $canManageDocuments)
                                    <form method="post" action="{{ route('projects.documents.archive', [$project, $document]) }}" onsubmit="return confirm('Archive this document? The file will be retained.')">
                                        @csrf @method('PATCH')<button class="btn btn-outline btn-small" type="submit">Archive</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="7">No project documents are available.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="card" id="settings">
        <h2>Project settings</h2>
        <div class="grid">
            <div><label>Default payment scheme</label><div>{{ $project->defaultPaymentScheme?->name ?? 'None selected' }}</div></div>
            <div><label>Contact</label><div>{{ $project->contact_name ?: '—' }} {{ $project->contact_email ? '· '.$project->contact_email : '' }}</div></div>
            <div class="field span2"><label>Project notes</label><div>{{ $project->notes ?: '—' }}</div></div>
        </div>
        @if(auth()->user()->hasPermission('projects.edit'))
            <a class="btn btn-outline" style="margin-top:14px" href="{{ route('projects.edit', $project) }}">Edit project settings</a>
        @endif
    </section>

<script>
    document.querySelectorAll('[data-inventory-configuration]').forEach((configuration) => {
        configuration.addEventListener('change', () => {
            const option = configuration.selectedOptions[0];
            const form = configuration.closest('form');
            const areas = {
                carpet_area: 'carpetArea',
                built_up_area: 'builtUpArea',
                saleable_area: 'saleableArea',
            };

            Object.entries(areas).forEach(([area, source]) => {
                const field = form.querySelector(`[data-inventory-area="${area}"]`);

                field.value = option.dataset[source] || '';
            });
        });
    });
</script>
@endsection
