@extends('layouts.crm')

@section('title', 'Inventory')

@section('content')
    @php
        $statusLabels = [
            'available' => 'Available',
            'on_hold' => 'On hold',
            'reserved' => 'Reserved',
            'booked' => 'Booked',
            'cancelled' => 'Cancelled',
            'released' => 'Released',
        ];
    @endphp

    <div class="inventory-heading">
        <div>
            <div class="crumb">Workspace / Inventory</div>
            <h1>Inventory</h1>
            <p class="muted">Overview of units in {{ $currentProject?->name ?? 'the selected project' }}.</p>
        </div>
        <div class="inventory-heading-actions">
            @if($canManageInventory && $currentProject)
                <button class="btn btn-primary" type="button" data-open-inventory-modal>＋ Add inventory</button>
                <dialog class="inventory-add-modal" id="inventory-add-modal" @if($errors->any() && old('_inventory_form') === 'create') data-open-on-load @endif>
                    <form class="inventory-add-form" method="post" action="{{ route('inventory.store') }}">
                        @csrf
                        <input type="hidden" name="_inventory_form" value="create">
                        <div class="inventory-modal-header">
                            <div>
                                <h2 id="inventory-modal-title">Add inventory unit</h2>
                                <p class="muted">Choose a unit configuration, then enter the unit details.</p>
                            </div>
                            <button class="inventory-modal-close" type="button" aria-label="Close dialog" data-close-inventory-modal>&times;</button>
                        </div>
                        <div class="inventory-add-fields">
                            <input type="hidden" name="project_id" value="{{ $currentProject->id }}" data-inventory-project>
                            <div class="field">
                                <label for="add-tower">Tower <span class="required">*</span></label>
                                <select class="control" id="add-tower" name="tower_id" required data-inventory-tower>
                                    <option value="">Select tower</option>
                                    @foreach($inventoryProjects as $project)
                                        @foreach($project->towers as $tower)
                                            <option value="{{ $tower->id }}" data-project-id="{{ $project->id }}" @selected(old('tower_id') == $tower->id)>{{ $tower->name }}{{ $tower->code ? ' · '.$tower->code : '' }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="add-floor">Floor</label>
                                <select class="control" id="add-floor" name="floor_id" data-inventory-floor>
                                    <option value="">Select floor</option>
                                    @foreach($inventoryProjects as $project)
                                        @foreach($project->towers as $tower)
                                            @foreach($tower->floors as $floor)
                                                <option value="{{ $floor->id }}" data-project-id="{{ $project->id }}" data-tower-id="{{ $tower->id }}" @selected(old('floor_id') == $floor->id)>{{ $tower->name }} · {{ $floor->name ?: 'Floor '.$floor->floor_number }}</option>
                                            @endforeach
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="add-unit-type">Configuration</label>
                                <select class="control" id="add-unit-type" name="unit_type_id" data-inventory-configuration>
                                    <option value="">Select configuration</option>
                                    @foreach($inventoryProjects as $project)
                                        @foreach($project->unitTypes as $type)
                                            <option value="{{ $type->id }}"
                                                data-project-id="{{ $project->id }}"
                                                data-carpet-area="{{ $type->default_carpet_area }}"
                                                data-built-up-area="{{ $type->default_built_up_area }}"
                                                data-saleable-area="{{ $type->default_saleable_area }}"
                                                data-base-price="{{ $type->default_base_price }}"
                                                @selected(old('unit_type_id') == $type->id)>{{ $project->name }} · {{ $type->name }}{{ $type->configuration ? ' / '.$type->configuration : '' }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="add-unit-number">Unit number <span class="required">*</span></label>
                                <input class="control" id="add-unit-number" name="unit_number" maxlength="100" required value="{{ old('unit_number') }}" placeholder="A-101">
                            </div>
                            <div class="field"><label for="add-carpet-area">Carpet area (sq. ft.)</label><input class="control" id="add-carpet-area" data-inventory-area="carpet_area" type="number" min="0.01" step="0.01" name="carpet_area" value="{{ old('carpet_area') }}"></div>
                            <div class="field"><label for="add-built-area">Built-up area (sq. ft.)</label><input class="control" id="add-built-area" data-inventory-area="built_up_area" type="number" min="0.01" step="0.01" name="built_up_area" value="{{ old('built_up_area') }}"></div>
                            <div class="field"><label for="add-saleable-area">Saleable area (sq. ft.)</label><input class="control" id="add-saleable-area" data-inventory-area="saleable_area" type="number" min="0.01" step="0.01" name="saleable_area" value="{{ old('saleable_area') }}"></div>
                            <div class="field">
                                <label>Status</label>
                                <select class="control" name="status">
                                    @foreach(['available', 'on_hold'] as $unitStatus)
                                        <option value="{{ $unitStatus }}" @selected(old('status', 'available') === $unitStatus)>{{ $statusLabels[$unitStatus] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field modal-full"><label for="add-description">Description</label><input class="control" id="add-description" name="description" maxlength="10000" value="{{ old('description') }}"></div>
                        </div>
                        <div class="inventory-modal-actions">
                            <button class="btn btn-outline" type="button" data-close-inventory-modal>Cancel</button>
                            <button class="btn btn-primary" type="submit">Add unit</button>
                        </div>
                    </form>
                </dialog>
            @endif
            <div class="inventory-legend" aria-label="Inventory status legend">
                @foreach($statusLabels as $key => $label)
                    <span><i class="unit-status-swatch {{ $key }}"></i>{{ $label }}</span>
                @endforeach
            </div>
            <a class="btn btn-primary" href="{{ route('inventory.export', request()->query()) }}">↓ Export</a>
        </div>
    </div>

    <section class="inventory-filters">
        <form class="grid" method="get" action="{{ route('inventory.index') }}" style="align-items:end">
            <div class="field">
                <label for="inventory-tower">Tower</label>
                <select class="control" id="inventory-tower" name="tower_id" @disabled(!$projectId)>
                    <option value="">All towers</option>
                    @foreach($towers as $tower)
                        <option value="{{ $tower->id }}" @selected((string) $towerId === (string) $tower->id)>{{ $tower->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="inventory-status">Status</label>
                <select class="control" id="inventory-status" name="status">
                    <option value="">All statuses</option>
                    @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="inventory-search">Unit number</label>
                <input class="control" id="inventory-search" type="search" name="search" value="{{ $search }}" placeholder="Search unit number">
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline" href="{{ route('inventory.index') }}">Clear</a>
            </div>
        </form>
    </section>

    @forelse($groups as $group)
        <section class="inventory-project">
            <div class="inventory-project-heading">
                <h2>{{ $group['project']->name }}</h2>
                <span>{{ $group['project']->code }}</span>
                <a class="table-link" href="{{ route('projects.show', $group['project']) }}">Project details ↗</a>
            </div>

            @foreach($group['towers'] as $towerGroup)
                <article class="inventory-tower">
                    <h3>{{ $towerGroup['tower']?->name ?? 'Unassigned tower' }} <span>{{ $towerGroup['tower']?->code }}</span></h3>

                    @foreach($towerGroup['floors'] as $floorGroup)
                        <div class="inventory-floor">
                            <h4>{{ $floorGroup['floor']?->name ?: ($floorGroup['floor'] ? 'Floor '.$floorGroup['floor']->floor_number : 'Unassigned floor') }}</h4>
                            <div class="inventory-unit-grid">
                                @foreach($floorGroup['units'] as $unit)
                                    <div class="inventory-unit {{ $unit->status }}" title="{{ $unit->unit_number }} · {{ $statusLabels[$unit->status] ?? str($unit->status)->title() }} · Rs. {{ number_format((float) $unit->base_price, 2) }}">
                                        {{ $unit->unit_number }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </article>
            @endforeach
        </section>
    @empty
        <section class="inventory-empty">
            <strong>No inventory found</strong>
            <span>Try changing the filters or add units from a project’s inventory section.</span>
        </section>
    @endforelse

    <style>
        .inventory-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:20px}.inventory-heading h1{font-size:24px;letter-spacing:-.04em;margin:0;font-weight:720}.inventory-heading p{margin:5px 0 0}.inventory-heading-actions{position:relative;display:flex;align-items:center;gap:15px;flex-wrap:wrap;justify-content:flex-end}.inventory-add-modal{width:min(680px,calc(100% - 32px));max-width:680px;max-height:min(90vh,850px);padding:0;border:1px solid var(--line);border-radius:14px;background:#fff;color:var(--ink);box-shadow:0 20px 60px #25233a38}.inventory-add-modal::backdrop{background:#17152b80;backdrop-filter:blur(2px)}.inventory-add-form{display:block;width:auto;max-height:inherit;overflow:auto;padding:22px;border:0;border-radius:inherit;background:#fff;box-shadow:none}.inventory-modal-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding-bottom:16px;border-bottom:1px solid #efedf4;margin-bottom:18px}.inventory-modal-header h2{margin:0;font-size:18px}.inventory-modal-header p{margin:4px 0 0;font-size:12px}.inventory-modal-close{flex:none;width:32px;height:32px;border:0;border-radius:7px;background:#f4f3f8;color:#625b7a;font-size:22px;line-height:1;cursor:pointer}.inventory-add-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px 16px}.inventory-add-fields .modal-full{grid-column:1/-1}.inventory-modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:20px;padding-top:15px;border-top:1px solid #efedf4}.inventory-legend{display:flex;align-items:center;gap:13px;flex-wrap:wrap}.inventory-legend span{display:inline-flex;align-items:center;gap:6px;color:#686579;font-size:10px;font-weight:700;text-transform:uppercase;white-space:nowrap}.unit-status-swatch{display:inline-block;width:12px;height:12px;border:1px solid #e1e0e8;border-radius:4px;background:#fff}.unit-status-swatch.on_hold{background:#b9e8f7;border-color:#a3d8e9}.unit-status-swatch.reserved{background:#ffb000;border-color:#efa500}.unit-status-swatch.booked{background:#218449;border-color:#218449}.unit-status-swatch.cancelled,.unit-status-swatch.released{background:#e2e8f0;border-color:#cbd5e1}.inventory-filters{background:#fff;border:1px solid var(--line);border-radius:12px;padding:17px 19px;margin-bottom:16px}.inventory-filters .grid{grid-template-columns:repeat(4,minmax(130px,1fr)) auto}.inventory-project{background:#fff;border:1px solid var(--line);border-radius:13px;padding:21px;margin-bottom:16px;box-shadow:0 3px 15px #38305208}.inventory-project-heading{display:flex;align-items:center;gap:10px;border-bottom:1px solid #efedf4;padding-bottom:13px;margin-bottom:13px}.inventory-project-heading h2{font-size:16px;margin:0}.inventory-project-heading>span{color:var(--muted);font-size:11px}.inventory-project-heading a{margin-left:auto;font-size:11px}.inventory-tower{padding:5px 0 13px}.inventory-tower h3{margin:7px 0 15px;font-size:13px}.inventory-tower h3 span{color:var(--muted);font-weight:500}.inventory-floor{margin:0 0 20px}.inventory-floor:last-child{margin-bottom:3px}.inventory-floor h4{margin:0 0 8px;color:#c5cfda;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.inventory-unit-grid{display:flex;align-items:center;gap:11px;flex-wrap:wrap}.inventory-unit{display:grid;place-items:center;min-width:86px;height:45px;padding:0 14px;border:1px solid #eeedf3;border-radius:7px;background:#fff;color:#25233a;font-size:13px;font-weight:650;box-shadow:0 2px 4px #25233a12}.inventory-unit.on_hold{background:#b9e8f7;border-color:#a3d8e9;color:#244b5a}.inventory-unit.reserved{background:#ffb000;border-color:#efa500;color:#fff}.inventory-unit.booked{background:#218449;border-color:#218449;color:#fff}.inventory-unit.cancelled,.inventory-unit.released{background:#e2e8f0;border-color:#cbd5e1;color:#596273}.inventory-empty{display:flex;flex-direction:column;align-items:center;gap:5px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:45px 20px;color:var(--muted)}.inventory-empty strong{color:var(--ink);font-size:14px}@media(max-width:1050px){.inventory-heading{align-items:flex-start;flex-direction:column}.inventory-heading-actions{justify-content:flex-start}.inventory-filters .grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.inventory-project{padding:15px}.inventory-heading-actions{align-items:flex-start;flex-direction:column}.inventory-legend{gap:9px}.inventory-filters .grid{grid-template-columns:1fr}.inventory-project-heading{flex-wrap:wrap}.inventory-unit{min-width:72px;height:41px}.inventory-add-modal{width:calc(100% - 20px);max-height:92vh;margin:auto}.inventory-add-form{padding:17px}.inventory-add-fields{grid-template-columns:1fr}.inventory-add-fields .modal-full{grid-column:auto}.inventory-modal-actions{position:sticky;bottom:-17px;background:#fff;padding:12px 0 0}}
    </style>

    <script>
        const inventoryModal = document.querySelector('#inventory-add-modal');
        const openInventoryModal = document.querySelector('[data-open-inventory-modal]');
        if (inventoryModal && openInventoryModal) {
            openInventoryModal.addEventListener('click', () => inventoryModal.showModal());
            inventoryModal.querySelectorAll('[data-close-inventory-modal]').forEach((button) => {
                button.addEventListener('click', () => inventoryModal.close());
            });
            inventoryModal.addEventListener('click', (event) => {
                if (event.target === inventoryModal) {
                    inventoryModal.close();
                }
            });
            if (inventoryModal.hasAttribute('data-open-on-load')) {
                inventoryModal.showModal();
            }
        }

        const addForm = document.querySelector('.inventory-add-form');
        if (addForm) {
            const projectSelect = addForm.querySelector('[data-inventory-project]');
            const towerSelect = addForm.querySelector('[data-inventory-tower]');
            const floorSelect = addForm.querySelector('[data-inventory-floor]');
            const configurationSelect = addForm.querySelector('[data-inventory-configuration]');

            const filterOptions = (select, matches) => {
                Array.from(select.options).forEach((option, index) => {
                    if (index === 0) {
                        return;
                    }

                    const visible = matches(option);
                    option.hidden = !visible;
                    option.disabled = !visible;
                });
            };

            const filterDependentFields = () => {
                const projectId = projectSelect.value;
                const towerId = towerSelect.value;

                filterOptions(towerSelect, (option) => option.dataset.projectId === projectId);
                filterOptions(floorSelect, (option) => option.dataset.projectId === projectId && option.dataset.towerId === towerId);
                filterOptions(configurationSelect, (option) => option.dataset.projectId === projectId);
            };

            projectSelect.addEventListener('change', () => {
                towerSelect.value = '';
                floorSelect.value = '';
                configurationSelect.value = '';
                filterDependentFields();
                updateConfigurationDefaults();
            });
            towerSelect.addEventListener('change', () => {
                floorSelect.value = '';
                filterDependentFields();
            });

            const updateConfigurationDefaults = () => {
                const option = configurationSelect.selectedOptions[0];
                const fields = {
                    carpet_area: 'carpetArea',
                    built_up_area: 'builtUpArea',
                    saleable_area: 'saleableArea',
                };

                Object.entries(fields).forEach(([area, source]) => {
                    addForm.querySelector(`[data-inventory-area="${area}"]`).value = option?.dataset[source] || '';
                });
            };

            configurationSelect.addEventListener('change', updateConfigurationDefaults);
            filterDependentFields();
        }
    </script>
@endsection
