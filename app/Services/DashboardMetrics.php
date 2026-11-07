<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Models\WalkIn;
use App\Support\SingleOrganization;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardMetrics
{
    private const SOLD_BOOKING_STATUSES = ['confirmed', 'active'];

    public function __construct(private readonly SingleOrganization $organization) {}

    /**
     * @return array{total_walk_ins: int, converted_walk_ins: int, pending_walk_ins: int, conversion_rate: float}
     */
    public function conversionSummary(
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?int $projectId = null,
        ?int $salespersonId = null,
    ): array {
        $walkIns = $this->walkInQuery($projectId, $salespersonId)
            ->whereBetween('leads.created_at', [$start, $end]);
        $total = (clone $walkIns)->count('leads.id');
        $converted = $this->convertedWalkIns(clone $walkIns, $start, $end)->count('leads.id');

        return [
            'total_walk_ins' => $total,
            'converted_walk_ins' => $converted,
            'pending_walk_ins' => max(0, $total - $converted),
            'conversion_rate' => $total === 0 ? 0.0 : round(($converted / $total) * 100, 1),
        ];
    }

    public function walkInCount(
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?int $projectId = null,
        ?int $salespersonId = null,
    ): int {
        return $this->walkInQuery($projectId, $salespersonId)
            ->whereBetween('leads.created_at', [$start, $end])
            ->count('leads.id');
    }

    /**
     * @return array{from: string, to: string, label: string}
     */
    public function reportingPeriod(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        $timezone = config('app.timezone');
        $today = CarbonImmutable::now($timezone);

        [$start, $end, $label] = match ($period) {
            'last_week' => [
                $today->subWeek()->startOfWeek(Carbon::MONDAY),
                $today->subWeek()->endOfWeek(Carbon::SUNDAY),
                'Last Week',
            ],
            'this_month' => [$today->startOfMonth(), $today->endOfMonth(), 'This Month'],
            'last_month' => [
                $today->subMonth()->startOfMonth(),
                $today->subMonth()->endOfMonth(),
                'Last Month',
            ],
            'this_year' => [$today->startOfYear(), $today->endOfYear(), 'This Year'],
            'custom' => [
                CarbonImmutable::createFromFormat('!Y-m-d', (string) $startDate, $timezone),
                CarbonImmutable::createFromFormat('!Y-m-d', (string) $endDate, $timezone)->endOfDay(),
                'Custom Date Range',
            ],
            default => [
                $today->startOfWeek(Carbon::MONDAY),
                $today->endOfWeek(Carbon::SUNDAY),
                'This Week',
            ],
        };

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'label' => $label,
        ];
    }

    /**
     * @return Collection<int, array{
     *     project_id: int,
     *     project_name: string,
     *     tower_id: int|null,
     *     tower_name: string,
     *     unit_type: string,
     *     total_units: int,
     *     units_sold: int,
     *     available_units: int
     * }>
     */
    public function unitGroups(?int $projectId = null, ?int $towerId = null): Collection
    {
        $organizationId = $this->organization->id();
        $soldSubquery = <<<'SQL'
            EXISTS (
                SELECT 1
                FROM bookings
                WHERE bookings.organization_id = units.organization_id
                    AND bookings.booking_status IN (?, ?)
                    AND bookings.cancelled_at IS NULL
                    AND (
                        bookings.active_unit_id = units.id
                        OR bookings.unit_id = units.id
                        OR bookings.active_jodi_unit_id = units.id
                        OR bookings.jodi_unit_id = units.id
                    )
            )
            SQL;

        $rows = DB::table('units')
            ->join('projects', function ($join) use ($organizationId): void {
                $join->on('projects.id', '=', 'units.project_id')
                    ->where('projects.organization_id', '=', $organizationId);
            })
            ->leftJoin('towers', function ($join) use ($organizationId): void {
                $join->on('towers.id', '=', 'units.tower_id')
                    ->where('towers.organization_id', '=', $organizationId);
            })
            ->leftJoin('unit_types', function ($join) use ($organizationId): void {
                $join->on('unit_types.id', '=', 'units.unit_type_id')
                    ->where('unit_types.organization_id', '=', $organizationId);
            })
            ->where('units.organization_id', $organizationId)
            ->whereIn('projects.status', ['active', 'under_construction'])
            ->whereIn('units.status', ['available', 'on_hold', 'reserved', 'booked'])
            ->when($projectId, fn (Builder $query) => $query->where('units.project_id', $projectId))
            ->when($towerId, fn (Builder $query) => $query->where('units.tower_id', $towerId))
            ->select([
                'projects.id as project_id',
                'projects.name as project_name',
                'towers.id as tower_id',
                'towers.name as tower_name',
            ])
            ->selectRaw("COALESCE(unit_types.configuration, unit_types.name, 'Unspecified') as unit_type")
            ->selectRaw('COUNT(DISTINCT units.id) as total_units')
            ->selectRaw("COUNT(DISTINCT CASE WHEN {$soldSubquery} THEN units.id END) as units_sold", self::SOLD_BOOKING_STATUSES)
            ->groupBy(
                'projects.id',
                'projects.name',
                'towers.id',
                'towers.name',
                'unit_types.id',
                'unit_types.configuration',
                'unit_types.name',
            )
            ->orderBy('projects.name')
            ->orderBy('towers.name')
            ->orderBy('unit_type')
            ->get();

        return $rows->map(fn (object $row): array => [
            'project_id' => (int) $row->project_id,
            'project_name' => $row->project_name,
            'tower_id' => $row->tower_id ? (int) $row->tower_id : null,
            'tower_name' => $row->tower_name ?? 'Unassigned',
            'unit_type' => $row->unit_type,
            'total_units' => (int) $row->total_units,
            'units_sold' => (int) $row->units_sold,
            'available_units' => max(0, (int) $row->total_units - (int) $row->units_sold),
        ]);
    }

    /**
     * @return Collection<int, array{id: int, name: string}>
     */
    public function wingOptions(?int $projectId = null): Collection
    {
        return DB::table('towers')
            ->join('projects', function ($join): void {
                $join->on('projects.id', '=', 'towers.project_id')
                    ->on('projects.organization_id', '=', 'towers.organization_id');
            })
            ->where('towers.organization_id', $this->organization->id())
            ->whereIn('projects.status', ['active', 'under_construction'])
            ->when($projectId, fn (Builder $query) => $query->where('towers.project_id', $projectId))
            ->orderBy('towers.name')
            ->get(['towers.id', 'towers.name'])
            ->map(fn (object $tower): array => ['id' => (int) $tower->id, 'name' => $tower->name]);
    }

    /**
     * @return Collection<int, WalkIn>
     */
    public function latestWalkIns(?int $projectId = null, ?int $salespersonId = null): Collection
    {
        return WalkIn::query()
            ->where('organization_id', $this->organization->id())
            ->where('is_walk_in', true)
            ->when($projectId, fn (EloquentBuilder $query) => $query->where('project_id', $projectId))
            ->when($salespersonId, fn (EloquentBuilder $query) => $query->where('assigned_to', $salespersonId))
            ->with(['project' => fn ($query) => $query
                ->where('organization_id', $this->organization->id())
                ->select('id', 'name')])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get([
                'id',
                'project_id',
                'name',
                'phone',
                'interested_in',
                'preferred_configuration',
                'budget_min',
                'budget_max',
                'created_at',
            ]);
    }

    /**
     * @return array{
     *     total_walk_ins: int,
     *     converted_walk_ins: int,
     *     pending_walk_ins: int,
     *     conversion_rate: float,
     *     project_conversion: array<int, array{group_id: int|null, name: string, total_walk_ins: int, converted_walk_ins: int, pending_walk_ins: int, conversion_rate: float}>,
     *     salesperson_conversion: array<int, array{group_id: int|null, name: string, total_walk_ins: int, converted_walk_ins: int, pending_walk_ins: int, conversion_rate: float}>
     * }
     */
    public function conversionBreakdown(
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?int $projectId = null,
        ?int $salespersonId = null,
    ): array {
        return $this->conversionSummary($start, $end, $projectId, $salespersonId) + [
            'project_conversion' => $this->groupConversionRows('project', $start, $end, $projectId, $salespersonId),
            'salesperson_conversion' => $this->groupConversionRows('salesperson', $start, $end, $projectId, $salespersonId),
        ];
    }

    private function walkInQuery(?int $projectId, ?int $salespersonId): EloquentBuilder
    {
        return WalkIn::query()
            ->where('organization_id', $this->organization->id())
            ->where('is_walk_in', true)
            ->when($projectId, fn (EloquentBuilder $query) => $query->where('project_id', $projectId))
            ->when($salespersonId, fn (EloquentBuilder $query) => $query->where('assigned_to', $salespersonId));
    }

    private function convertedWalkIns(EloquentBuilder $query, CarbonImmutable $start, CarbonImmutable $end): EloquentBuilder
    {
        return $query
            ->whereExists($this->validBookingsForLead())
            ->where(function (EloquentBuilder $conversionDate) use ($start, $end): void {
                $conversionDate->whereBetween('leads.converted_at', [$start, $end])
                    ->orWhere(function (EloquentBuilder $bookingDate) use ($start, $end): void {
                        $bookingDate->whereNull('leads.converted_at')
                            ->whereExists(
                                $this->validBookingsForLead()
                                    ->whereBetween('bookings.booking_date', [$start->toDateString(), $end->toDateString()]),
                            );
                    });
            });
    }

    private function validBookingsForLead(): Builder
    {
        return DB::table('bookings')
            ->whereColumn('bookings.organization_id', 'leads.organization_id')
            ->whereColumn('bookings.customer_id', 'leads.customer_id')
            ->whereIn('bookings.booking_status', self::SOLD_BOOKING_STATUSES)
            ->whereNull('bookings.cancelled_at');
    }

    /**
     * @return array<int, array{group_id: int|null, name: string, total_walk_ins: int, converted_walk_ins: int, pending_walk_ins: int, conversion_rate: float}>
     */
    private function groupConversionRows(
        string $group,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?int $projectId,
        ?int $salespersonId,
    ): array {
        [$idColumn, $nameColumn, $joinTable, $joinAlias] = match ($group) {
            'project' => ['leads.project_id', 'projects.name', 'projects', 'projects'],
            default => ['leads.assigned_to', 'assignees.name', 'users as assignees', 'assignees'],
        };

        $baseQuery = fn (): Builder => $this->reportWalkIns($projectId, $salespersonId)
            ->leftJoin($joinTable, function ($joinClause) use ($joinAlias, $idColumn): void {
                $joinClause->on("{$joinAlias}.id", '=', $idColumn);
                if ($joinAlias === 'projects') {
                    $joinClause->on('projects.organization_id', '=', 'leads.organization_id');
                }
            });
        $grouped = fn (): Builder => $baseQuery()
            ->selectRaw("{$idColumn} as group_id, COALESCE({$nameColumn}, 'Unassigned') as group_name")
            ->groupBy($idColumn, $nameColumn);

        $totals = $grouped()
            ->selectRaw('COUNT(DISTINCT leads.id) as total_walk_ins')
            ->whereBetween('leads.created_at', [$start, $end])
            ->orderBy('group_name')
            ->get()
            ->keyBy('group_id');
        $converted = $this->convertedWalkInsQuery($baseQuery(), $start, $end)
            ->whereBetween('leads.created_at', [$start, $end])
            ->selectRaw("{$idColumn} as group_id, COUNT(DISTINCT leads.id) as converted_walk_ins")
            ->groupBy($idColumn)
            ->get()
            ->keyBy('group_id');

        return $totals->map(function (object $row, int|string|null $groupId) use ($converted): array {
            $convertedCount = (int) ($converted->get($groupId)?->converted_walk_ins ?? 0);
            $totalCount = (int) $row->total_walk_ins;

            return [
                'group_id' => $groupId === '' || $groupId === null ? null : (int) $groupId,
                'name' => $row->group_name,
                'total_walk_ins' => $totalCount,
                'converted_walk_ins' => $convertedCount,
                'pending_walk_ins' => max(0, $totalCount - $convertedCount),
                'conversion_rate' => $totalCount === 0 ? 0.0 : round(($convertedCount / $totalCount) * 100, 1),
            ];
        })->values()->all();
    }

    private function reportWalkIns(?int $projectId, ?int $salespersonId): Builder
    {
        return DB::table('leads')
            ->where('leads.organization_id', $this->organization->id())
            ->where('leads.is_walk_in', true)
            ->whereNull('leads.deleted_at')
            ->when($projectId, fn (Builder $query) => $query->where('leads.project_id', $projectId))
            ->when($salespersonId, fn (Builder $query) => $query->where('leads.assigned_to', $salespersonId));
    }

    private function convertedWalkInsQuery(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $query
            ->whereExists($this->validBookingsForLead())
            ->where(function (Builder $conversionDate) use ($start, $end): void {
                $conversionDate->whereBetween('leads.converted_at', [$start, $end])
                    ->orWhere(function (Builder $bookingDate) use ($start, $end): void {
                        $bookingDate->whereNull('leads.converted_at')
                            ->whereExists(
                                $this->validBookingsForLead()
                                    ->whereBetween('bookings.booking_date', [$start->toDateString(), $end->toDateString()]),
                            );
                    });
            });
    }

    /**
     * @return Collection<int, Project>
     */
    public function activeProjects(): Collection
    {
        return Project::query()
            ->where('organization_id', $this->organization->id())
            ->whereIn('status', ['active', 'under_construction'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return Collection<int, User>
     */
    public function activeSalespeople(): Collection
    {
        return User::query()
            ->where('status', 'active')
            ->whereNotNull('role_id')
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
