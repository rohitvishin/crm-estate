<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveInventoryRequest;
use App\Models\Project;
use App\Models\Unit;
use App\Support\CurrentProject;
use App\Support\SingleOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly CurrentProject $currentProject,
    ) {}

    public function index(Request $request)
    {
        $organizationId = $this->organization->id();
        $currentProject = $this->currentProject->current();
        $projectId = $currentProject?->id;
        $towerId = $request->integer('tower_id') ?: null;
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));
        $canManageInventory = $request->user()->hasPermission('inventory.manage');

        $units = $this->inventoryQuery($organizationId, $projectId, $towerId, $status, $search)
            ->with(['project:id,name,code', 'tower:id,name,code', 'floor:id,name,floor_number'])
            ->orderBy('project_id')
            ->orderBy('tower_id')
            ->orderBy('floor_id')
            ->orderBy('unit_number')
            ->get();

        $groups = $units->groupBy('project_id')->map(function ($projectUnits) {
            $project = $projectUnits->first()->project;

            return [
                'project' => $project,
                'towers' => $projectUnits->groupBy(fn (Unit $unit) => $unit->tower_id ?? 0)->map(function ($towerUnits) {
                    return [
                        'tower' => $towerUnits->first()->tower,
                        'floors' => $towerUnits->groupBy(fn (Unit $unit) => $unit->floor_id ?? 0)->map(fn ($floorUnits) => [
                            'floor' => $floorUnits->first()->floor,
                            'units' => $floorUnits,
                        ]),
                    ];
                }),
            ];
        });

        $towers = $projectId
            ? DB::table('towers')->where('organization_id', $organizationId)->where('project_id', $projectId)->orderBy('name')->get(['id', 'name'])
            : collect();
        $inventoryProjects = $canManageInventory && $currentProject
            ? Project::query()->where('organization_id', $organizationId)->whereKey($currentProject->id)->with([
                'towers' => fn ($query) => $query->where('organization_id', $organizationId)->orderBy('name')
                    ->with(['floors' => fn ($floors) => $floors->where('organization_id', $organizationId)->orderBy('floor_number')]),
                'unitTypes' => fn ($query) => $query->where('organization_id', $organizationId)->where('status', 'active')->orderBy('name'),
            ])->orderBy('name')->get()
            : collect();

        return view('inventory.index', compact(
            'towers',
            'groups',
            'projectId',
            'towerId',
            'status',
            'search',
            'canManageInventory',
            'inventoryProjects',
            'currentProject',
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $organizationId = $this->organization->id();
        $projectId = $this->currentProject->current()?->id;
        $towerId = $request->integer('tower_id') ?: null;
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));
        $units = $this->inventoryQuery($organizationId, $projectId, $towerId, $status, $search)
            ->with(['project:id,name,code', 'tower:id,name,code', 'floor:id,name,floor_number'])
            ->orderBy('project_id')
            ->orderBy('tower_id')
            ->orderBy('floor_id')
            ->orderBy('unit_number')
            ->get();

        return response()->streamDownload(function () use ($units): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Project', 'Tower', 'Floor', 'Unit number', 'Status', 'Configuration', 'Carpet area (sq. ft.)', 'Built-up area (sq. ft.)', 'Saleable area (sq. ft.)', 'Base price (Rs.)']);

            foreach ($units as $unit) {
                fputcsv($output, [
                    $this->safeCsvValue($unit->project?->name),
                    $this->safeCsvValue($unit->tower?->name),
                    $this->safeCsvValue($unit->floor?->name ?? ($unit->floor ? 'Floor '.$unit->floor->floor_number : 'Unassigned')),
                    $this->safeCsvValue($unit->unit_number),
                    $this->safeCsvValue($unit->status),
                    $this->safeCsvValue($unit->unitType?->configuration ?: $unit->unitType?->name),
                    $unit->carpet_area,
                    $unit->built_up_area,
                    $unit->saleable_area,
                    $unit->base_price,
                ]);
            }

            fclose($output);
        }, 'inventory.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(SaveInventoryRequest $request, int $project = 0): RedirectResponse
    {
        $data = $request->validated();
        $projectId = $project ?: (int) $data['project_id'];
        unset($data['project_id']);
        $projectRecord = $this->findProject($projectId);
        $organizationId = $this->organization->id();
        $userId = $request->user()->id;
        $unitTypeId = $data['unit_type_id'] ?? null;
        $unitType = $unitTypeId
            ? $projectRecord->unitTypes()->where('organization_id', $organizationId)->findOrFail($unitTypeId)
            : null;

        DB::transaction(function () use ($data, $projectRecord, $organizationId, $userId, $unitType): void {
            $unit = $projectRecord->units()->create($data + [
                'organization_id' => $organizationId,
                'base_price' => $unitType?->default_base_price ?? 0,
            ]);

            DB::table('unit_status_history')->insert([
                'organization_id' => $organizationId,
                'unit_id' => $unit->id,
                'old_status' => null,
                'new_status' => $unit->status,
                'changed_by' => $userId,
                'remarks' => 'Inventory unit created.',
                'created_at' => now(),
            ]);

            DB::table('unit_pricing')->insert([
                'organization_id' => $organizationId,
                'unit_id' => $unit->id,
                'base_price' => $unit->base_price,
                'floor_rise_charge' => 0,
                'other_charges' => 0,
                'effective_from' => now()->toDateString(),
                'created_by' => $userId,
                'created_at' => now(),
            ]);
        });

        $redirect = $project
            ? route('projects.show', $projectRecord).'#inventory'
            : route('inventory.index');

        return redirect()->to($redirect)->with('success', "Inventory unit {$data['unit_number']} added.");
    }

    public function update(SaveInventoryRequest $request, int $project, int $unit): RedirectResponse
    {
        $projectRecord = $this->findProject($project);
        $organizationId = $this->organization->id();
        $userId = $request->user()->id;
        $data = $request->validated();

        DB::transaction(function () use ($projectRecord, $unit, $organizationId, $userId, $data): void {
            $unitRecord = $projectRecord->units()->where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($unit);
            $oldBasePrice = $unitRecord->base_price;
            if (array_key_exists('unit_type_id', $data) && ($data['unit_type_id'] ?? null) != $unitRecord->unit_type_id) {
                $unitTypeId = $data['unit_type_id'] ?? null;
                $unitType = $unitTypeId
                    ? $projectRecord->unitTypes()->where('organization_id', $organizationId)->findOrFail($unitTypeId)
                    : null;
                $data['base_price'] = $unitType?->default_base_price ?? 0;
            } else {
                $data['base_price'] = $oldBasePrice;
            }

            if ($data['status'] !== $unitRecord->status && $this->hasActiveBooking($organizationId, $unitRecord->id)) {
                throw ValidationException::withMessages([
                    'status' => 'A unit linked to an active booking cannot have its status changed here.',
                ]);
            }

            if ($data['status'] === 'available' && $data['status'] !== $unitRecord->status && $this->hasActiveHold($organizationId, $unitRecord->id)) {
                throw ValidationException::withMessages([
                    'status' => 'Release the active unit hold before marking this unit available.',
                ]);
            }

            $oldStatus = $unitRecord->status;
            $unitRecord->update($data);

            if ($data['status'] !== $oldStatus) {
                DB::table('unit_status_history')->insert([
                    'organization_id' => $organizationId,
                    'unit_id' => $unitRecord->id,
                    'old_status' => $oldStatus,
                    'new_status' => $data['status'],
                    'changed_by' => $userId,
                    'remarks' => 'Inventory unit updated.',
                    'created_at' => now(),
                ]);
            }

            if ((float) $data['base_price'] !== (float) $oldBasePrice) {
                $this->recordPriceChange($organizationId, $unitRecord, (string) $data['base_price'], $userId);
            }
        });

        return redirect()->to(route('projects.show', $projectRecord).'#inventory')
            ->with('success', "Inventory unit {$data['unit_number']} updated.");
    }

    private function findProject(int $projectId): Project
    {
        return Project::query()->where('organization_id', $this->organization->id())->findOrFail($projectId);
    }

    private function inventoryQuery(int $organizationId, ?int $projectId, ?int $towerId, mixed $status, string $search): Builder
    {
        $statuses = ['available', 'on_hold', 'reserved', 'booked', 'cancelled', 'released'];

        return Unit::query()->where('organization_id', $organizationId)
            ->whereHas('project', fn (Builder $query) => $query->where('organization_id', $organizationId))
            ->with('unitType:id,name,configuration')
            ->when($projectId, fn (Builder $query) => $query->where('project_id', $projectId))
            ->when($towerId, fn (Builder $query) => $query->where('tower_id', $towerId)
                ->whereHas('tower', fn (Builder $tower) => $tower->where('organization_id', $organizationId)
                    ->when($projectId, fn (Builder $tower) => $tower->where('project_id', $projectId))))
            ->when(in_array($status, $statuses, true), fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where('unit_number', 'like', '%'.$search.'%'));
    }

    private function safeCsvValue(?string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/', $value ?? '') ? "'".$value : ($value ?? '');
    }

    private function hasActiveBooking(int $organizationId, int $unitId): bool
    {
        return DB::table('bookings')->where('organization_id', $organizationId)
            ->where(fn ($query) => $query->where('active_unit_id', $unitId)->orWhere('active_jodi_unit_id', $unitId))
            ->exists();
    }

    private function hasActiveHold(int $organizationId, int $unitId): bool
    {
        return DB::table('unit_holds')->where('organization_id', $organizationId)
            ->where('unit_id', $unitId)->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    private function recordPriceChange(int $organizationId, Unit $unit, string $basePrice, int $userId): void
    {
        $effectiveFrom = now()->toDateString();
        $activePrice = DB::table('unit_pricing')->where('organization_id', $organizationId)
            ->where('unit_id', $unit->id)->whereNull('effective_until')
            ->orderByDesc('effective_from')->lockForUpdate()->first();

        if ($activePrice && $activePrice->effective_from >= $effectiveFrom) {
            DB::table('unit_pricing')->where('id', $activePrice->id)->update(['base_price' => $basePrice]);

            return;
        }

        if ($activePrice) {
            DB::table('unit_pricing')->where('id', $activePrice->id)
                ->update(['effective_until' => now()->subDay()->toDateString()]);
        }

        DB::table('unit_pricing')->insert([
            'organization_id' => $organizationId,
            'unit_id' => $unit->id,
            'base_price' => $basePrice,
            'floor_rise_charge' => 0,
            'other_charges' => 0,
            'effective_from' => $effectiveFrom,
            'created_by' => $userId,
            'created_at' => now(),
        ]);
    }
}
