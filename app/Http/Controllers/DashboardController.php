<?php

namespace App\Http\Controllers;

use App\Models\WalkIn;
use App\Services\DashboardMetrics;
use App\Support\SingleOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PERIODS = ['this_week', 'last_week', 'this_month', 'last_month', 'this_year', 'custom'];

    public function __construct(private readonly SingleOrganization $organization) {}

    public function index(DashboardMetrics $metrics, Request $request): View
    {
        $canViewWalkIns = $request->user()->can('viewAny', WalkIn::class);

        return view('dashboard.index', [
            'projects' => $metrics->activeProjects(),
            'salespeople' => $canViewWalkIns ? $metrics->activeSalespeople() : collect(),
            'canViewWalkIns' => $canViewWalkIns,
            'canViewInventory' => $request->user()->hasPermission('inventory.view'),
        ]);
    }

    public function overview(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        $filters = $request->validate($this->filterRules() + [
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'start_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $period = $filters['period'] ?? 'this_week';
        $periodRange = $metrics->reportingPeriod($period, $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        $periodStart = CarbonImmutable::parse($periodRange['from'], config('app.timezone'))->startOfDay();
        $periodEnd = CarbonImmutable::parse($periodRange['to'], config('app.timezone'))->endOfDay();
        $monthStart = CarbonImmutable::now(config('app.timezone'))->startOfMonth();
        $monthEnd = CarbonImmutable::now(config('app.timezone'))->endOfMonth();
        $projectId = isset($filters['project_id']) ? (int) $filters['project_id'] : null;
        $salespersonId = isset($filters['assigned_to']) ? (int) $filters['assigned_to'] : null;
        $canViewWalkIns = $request->user()->can('viewAny', WalkIn::class);
        $canViewInventory = $request->user()->hasPermission('inventory.view');

        $unitGroups = $canViewInventory ? $metrics->unitGroups($projectId) : null;
        $unitTotal = $unitGroups?->sum('total_units');
        $unitSold = $unitGroups?->sum('units_sold');
        $latestWalkIns = $canViewWalkIns
            ? $metrics->latestWalkIns($projectId, $salespersonId)->map(fn (WalkIn $walkIn): array => [
                'id' => $walkIn->id,
                'date' => $walkIn->created_at?->toDateString(),
                'name' => $walkIn->name,
                'phone' => $walkIn->phone,
                'interested_in' => $walkIn->preferred_configuration ?: $walkIn->interested_in,
                'budget_min' => $walkIn->budget_min,
                'budget_max' => $walkIn->budget_max,
                'project' => $walkIn->project?->name,
                'url' => route('walk-ins.show', $walkIn),
            ])->values()
            : null;

        return response()->json(['data' => [
            'month' => $monthStart->format('F Y'),
            'conversion' => $canViewWalkIns
                ? $metrics->conversionSummary($monthStart, $monthEnd, $projectId, $salespersonId)
                : null,
            'walk_ins' => $canViewWalkIns ? [
                'total' => $metrics->walkInCount($periodStart, $periodEnd, $projectId, $salespersonId),
                'period' => $periodRange,
            ] : null,
            'units' => $unitGroups === null ? null : [
                'total' => (int) $unitTotal,
                'sold' => (int) $unitSold,
                'available' => max(0, (int) $unitTotal - (int) $unitSold),
                'groups' => $unitGroups,
            ],
            'recent_leads' => $latestWalkIns,
        ]]);
    }

    public function monthlyConversions(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        Gate::authorize('viewAny', WalkIn::class);
        $filters = $request->validate($this->filterRules() + [
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:1900,2100'],
        ]);
        [$start, $end] = $this->monthRange((int) $filters['year'], (int) $filters['month']);

        return response()->json(['data' => [
            'month' => $start->format('F Y'),
            ...$metrics->conversionSummary(
                $start,
                $end,
                isset($filters['project_id']) ? (int) $filters['project_id'] : null,
                isset($filters['assigned_to']) ? (int) $filters['assigned_to'] : null,
            ),
        ]]);
    }

    public function walkIns(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        Gate::authorize('viewAny', WalkIn::class);
        $filters = $request->validate($this->filterRules() + [
            'period' => ['required', Rule::in(self::PERIODS)],
            'start_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $period = $metrics->reportingPeriod($filters['period'], $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        return response()->json(['data' => [
            'total' => $metrics->walkInCount(
                CarbonImmutable::parse($period['from'], config('app.timezone'))->startOfDay(),
                CarbonImmutable::parse($period['to'], config('app.timezone'))->endOfDay(),
                isset($filters['project_id']) ? (int) $filters['project_id'] : null,
                isset($filters['assigned_to']) ? (int) $filters['assigned_to'] : null,
            ),
            'period' => $period,
        ]]);
    }

    public function unitsSold(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        $this->authorizeInventory($request);
        $filters = $request->validate($this->filterRules());
        $groups = $metrics->unitGroups(isset($filters['project_id']) ? (int) $filters['project_id'] : null);
        $total = (int) $groups->sum('total_units');
        $sold = (int) $groups->sum('units_sold');

        return response()->json(['data' => [
            'total' => $total,
            'sold' => $sold,
            'available' => max(0, $total - $sold),
            'groups' => $groups,
        ]]);
    }

    public function conversionBreakdown(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        Gate::authorize('viewAny', WalkIn::class);
        $filters = $request->validate($this->filterRules() + [
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:1900,2100'],
        ]);
        [$start, $end] = $this->monthRange((int) $filters['year'], (int) $filters['month']);

        return response()->json(['data' => [
            'month' => $start->format('F Y'),
            ...$metrics->conversionBreakdown(
                $start,
                $end,
                isset($filters['project_id']) ? (int) $filters['project_id'] : null,
                isset($filters['assigned_to']) ? (int) $filters['assigned_to'] : null,
            ),
        ]]);
    }

    public function unitBreakdown(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        $this->authorizeInventory($request);
        $projectId = $request->integer('project_id') ?: null;
        $towerRule = Rule::exists('towers', 'id')->where('organization_id', $this->organization->id());
        if ($projectId !== null) {
            $towerRule->where('project_id', $projectId);
        }
        $filters = $request->validate($this->filterRules() + [
            'tower_id' => ['nullable', 'integer', $towerRule],
        ]);
        $selectedProjectId = isset($filters['project_id']) ? (int) $filters['project_id'] : null;
        $groups = $metrics->unitGroups(
            $selectedProjectId,
            isset($filters['tower_id']) ? (int) $filters['tower_id'] : null,
        );
        $total = (int) $groups->sum('total_units');
        $sold = (int) $groups->sum('units_sold');

        return response()->json(['data' => [
            'total' => $total,
            'sold' => $sold,
            'available' => max(0, $total - $sold),
            'groups' => $groups,
            'wings' => $metrics->wingOptions($selectedProjectId),
        ]]);
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    private function filterRules(): array
    {
        $organizationId = $this->organization->id();

        return [
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where('organization_id', $organizationId),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn (QueryBuilder $query) => $query
                    ->where('status', 'active')
                    ->whereNotNull('role_id')),
            ],
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function monthRange(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, config('app.timezone'));

        return [$start, $start->endOfMonth()];
    }

    private function authorizeInventory(Request $request): void
    {
        abort_unless($request->user()->hasPermission('inventory.view'), 403);
    }
}
