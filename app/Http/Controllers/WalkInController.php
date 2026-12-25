<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWalkInRequest;
use App\Http\Requests\UpdateWalkInRequest;
use App\Http\Resources\WalkInResource;
use App\Models\ChannelPartner;
use App\Models\Customer;
use App\Models\LeadSource;
use App\Models\Project;
use App\Models\User;
use App\Models\WalkIn;
use App\Support\SingleOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalkInController extends Controller
{
    public function __construct(private readonly SingleOrganization $organization) {}

    public function index(Request $request): View|JsonResponse|AnonymousResourceCollection
    {
        Gate::authorize('viewAny', WalkIn::class);

        $budgetRanges = config('walk_ins.budget_ranges', []);
        $validator = Validator::make($request->query(), $this->listingFilterRules($budgetRanges));
        if ($validator->fails() && $this->expectsJson($request)) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $filters = $validator->validate();
        $organizationId = $this->organization->id();
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 15);

        $walkInQuery = $this->listingQuery($organizationId, $filters, $budgetRanges)
            ->with($this->listingRelations());

        $sortColumn = match ($sort) {
            'name' => 'name',
            'project' => Project::query()->select('name')->whereColumn('projects.id', 'leads.project_id')
                ->where('projects.organization_id', $organizationId),
            'assigned' => User::query()->select('name')->whereColumn('users.id', 'leads.assigned_to'),
            default => 'visit_date',
        };
        $walkIns = $walkInQuery
            ->orderBy($sortColumn, $direction)
            ->orderBy('id', $direction)
            ->paginate($perPage)
            ->withQueryString();

        if ($this->expectsJson($request)) {
            return WalkInResource::collection($walkIns);
        }

        $totalWalkIns = WalkIn::query()
            ->where('organization_id', $organizationId)
            ->where('is_walk_in', true)
            ->count();
        $projects = Project::query()->where('organization_id', $organizationId)->whereIn('status', ['active', 'under_construction'])->orderBy('name')->get(['id', 'name']);
        $users = User::query()->where('status', 'active')->whereNotNull('role_id')->orderBy('name')->get(['id', 'name']);

        return view('walk-ins.index', compact('walkIns', 'totalWalkIns', 'projects', 'users', 'filters', 'budgetRanges'));
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', WalkIn::class);

        $budgetRanges = config('walk_ins.budget_ranges', []);
        $filters = Validator::make($request->query(), $this->listingFilterRules($budgetRanges))->validate();
        $organizationId = $this->organization->id();
        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $sortColumn = match ($sort) {
            'name' => 'name',
            'project' => Project::query()->select('name')->whereColumn('projects.id', 'leads.project_id')
                ->where('projects.organization_id', $organizationId),
            'assigned' => User::query()->select('name')->whereColumn('users.id', 'leads.assigned_to'),
            default => 'visit_date',
        };
        $walkIns = $this->listingQuery($organizationId, $filters, $budgetRanges)
            ->with($this->listingRelations())
            ->orderBy($sortColumn, $direction)
            ->orderBy('id', $direction)
            ->lazy(500);

        return response()->streamDownload(function () use ($walkIns): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('Unable to open the walk-in export stream.');
            }

            fputcsv($output, [
                'Sr. No.',
                'Prospect Name',
                'Primary Contact Number',
                'Email Address',
                'Interested Project',
                'Interested In',
                'Budget',
                'Location Preferred',
                'Discovery Source',
                'Assigned To',
                'Visit Date',
                'Created Date',
            ]);

            foreach ($walkIns as $walkIn) {
                fputcsv($output, [
                    $this->safeCsvValue($walkIn->serial_number),
                    $this->safeCsvValue($walkIn->name),
                    $this->safeCsvValue($walkIn->phone),
                    $this->safeCsvValue($walkIn->email),
                    $this->safeCsvValue($walkIn->project?->name),
                    $this->safeCsvValue($walkIn->interested_in),
                    $this->safeCsvValue($walkIn->budget_label),
                    $this->safeCsvValue($walkIn->location_preferred),
                    $this->safeCsvValue($walkIn->discoverySource?->name),
                    $this->safeCsvValue($walkIn->assignedUser?->name),
                    $this->safeCsvValue($walkIn->visit_date?->format('Y-m-d')),
                    $this->safeCsvValue($walkIn->created_at?->format('Y-m-d')),
                ]);
            }

            fclose($output);
        }, 'walk-ins.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
    {
        Gate::authorize('create', WalkIn::class);

        $walkIn = new WalkIn(['visit_date' => today()]);
        $submissionToken = (string) Str::uuid();
        $options = $this->formOptions($walkIn);

        return view('walk-ins.form', compact('walkIn', 'submissionToken', 'options'));
    }

    public function store(StoreWalkInRequest $request): JsonResponse|Response
    {
        Gate::authorize('create', WalkIn::class);

        $data = $request->validated();
        $organizationId = $this->organization->id();
        $userId = (int) $request->user()->id;

        try {
            [$walkIn, $created] = DB::transaction(function () use ($data, $organizationId, $userId, $request): array {
                $existing = WalkIn::query()
                    ->where('organization_id', $organizationId)
                    ->where('submission_token', $data['submission_token'])
                    ->first();

                if ($existing) {
                    abort_unless((int) $existing->created_by === $userId, 409);

                    return [$existing, false];
                }

                $walkInData = $this->walkInData($data);
                $partnerData = $this->channelPartnerData($organizationId, $data);
                $walkIn = WalkIn::query()->create($walkInData + $partnerData + [
                    'organization_id' => $organizationId,
                    'submission_token' => $data['submission_token'],
                    'is_walk_in' => true,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
                $walkIn->forceFill(['serial_number' => 'WI-'.str_pad((string) $walkIn->id, 6, '0', STR_PAD_LEFT)])->save();
                $this->recordHistory($request, $walkIn, 'walk_in.created', [], [
                    'serial_number' => $walkIn->serial_number,
                    'status' => $walkIn->status,
                ]);

                return [$walkIn, true];
            }, 3);
        } catch (QueryException $exception) {
            $walkIn = WalkIn::query()
                ->where('organization_id', $organizationId)
                ->where('submission_token', $data['submission_token'])
                ->where('created_by', $userId)
                ->first();

            if (! $walkIn) {
                throw $exception;
            }

            $created = false;
        }

        $walkIn->load($this->detailRelations());
        if ($this->expectsJson($request)) {
            return WalkInResource::make($walkIn)->response()->setStatusCode($created ? 201 : 200);
        }

        return redirect()->route('walk-ins.show', $walkIn)
            ->with('success', $created ? 'Walk-In prospect saved successfully.' : 'This Walk-In prospect was already saved.');
    }

    public function show(Request $request, int $walkIn): View|JsonResponse
    {
        $walkIn = $this->findWalkIn($walkIn);
        Gate::authorize('view', $walkIn);
        $walkIn->load($this->detailRelations());

        if ($this->expectsJson($request)) {
            return WalkInResource::make($walkIn)->response();
        }

        return view('walk-ins.show', [
            'walkIn' => $walkIn,
        ]);
    }

    public function edit(int $walkIn): View
    {
        $walkIn = $this->findWalkIn($walkIn);
        Gate::authorize('update', $walkIn);
        $walkIn->load($this->detailRelations());
        $submissionToken = null;
        $options = $this->formOptions($walkIn);

        return view('walk-ins.form', compact('walkIn', 'submissionToken', 'options'));
    }

    public function update(UpdateWalkInRequest $request, int $walkIn): JsonResponse|Response
    {
        $walkIn = $this->findWalkIn($walkIn);
        Gate::authorize('update', $walkIn);

        $data = $request->validated();
        DB::transaction(function () use ($request, $walkIn, $data): void {
            $walkInData = $this->walkInData($data);
            $partnerData = $this->channelPartnerData($walkIn->organization_id, $data);
            $oldValues = $walkIn->only(array_keys($walkInData + $partnerData));
            $walkIn->fill($walkInData + $partnerData + ['updated_by' => $request->user()->id]);
            $walkIn->save();
            $this->recordHistory($request, $walkIn, 'walk_in.updated', $oldValues, $walkIn->getChanges());
        }, 3);
        $walkIn->load($this->detailRelations());

        if ($this->expectsJson($request)) {
            return WalkInResource::make($walkIn)->response();
        }

        return redirect()->route('walk-ins.show', $walkIn)->with('success', 'Walk-In prospect updated successfully.');
    }

    public function destroy(Request $request, int $walkIn): JsonResponse|Response
    {
        $walkIn = $this->findWalkIn($walkIn);
        Gate::authorize('delete', $walkIn);

        DB::transaction(function () use ($request, $walkIn): void {
            $this->recordHistory($request, $walkIn, 'walk_in.deleted', [
                'serial_number' => $walkIn->serial_number,
                'status' => $walkIn->status,
            ], []);
            $walkIn->delete();
        }, 3);

        if ($this->expectsJson($request)) {
            return response()->json(null, Response::HTTP_NO_CONTENT);
        }

        return redirect()->route('walk-ins.index')->with('success', 'Walk-In prospect deleted.');
    }

    public function convert(Request $request, int $walkIn): JsonResponse|Response
    {
        $walkIn = $this->findWalkIn($walkIn);
        Gate::authorize('convert', $walkIn);

        if ($walkIn->converted_at) {
            if ($this->expectsJson($request)) {
                return response()->json(['message' => 'This prospect has already been converted.'], Response::HTTP_CONFLICT);
            }

            return redirect()->route('walk-ins.show', $walkIn)->with('success', 'This prospect has already been converted.');
        }

        $organizationId = $this->organization->id();
        $userId = (int) $request->user()->id;
        [$customer, $converted] = DB::transaction(function () use ($walkIn, $organizationId, $userId, $request): array {
            $walkIn = WalkIn::query()
                ->where('organization_id', $organizationId)
                ->where('is_walk_in', true)
                ->lockForUpdate()
                ->findOrFail($walkIn->id);

            if ($walkIn->converted_at) {
                $customer = $walkIn->customer_id
                    ? Customer::query()->where('organization_id', $organizationId)->find($walkIn->customer_id)
                    : null;

                return [$customer, false];
            }

            $customer = Customer::query()
                ->where('organization_id', $organizationId)
                ->where(function (Builder $query) use ($walkIn): void {
                    $query->whereRaw(
                        "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, '+', ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = ?",
                        [$walkIn->normalized_phone],
                    )->orWhereRaw('LOWER(email) = ?', [mb_strtolower($walkIn->email)]);
                })
                ->lockForUpdate()
                ->orderBy('id')
                ->first();

            if (! $customer) {
                $name = preg_split('/\s+/', trim($walkIn->name), 2) ?: [$walkIn->name];
                $customer = Customer::query()->create([
                    'organization_id' => $organizationId,
                    'first_name' => $name[0],
                    'last_name' => $name[1] ?? null,
                    'email' => $walkIn->email,
                    'phone' => $walkIn->phone,
                    'alternate_phone' => $walkIn->residential_contact ?: $walkIn->office_contact,
                    'address' => $walkIn->residential_address,
                ]);
            }

            $oldValues = ['status' => $walkIn->status, 'customer_id' => $walkIn->customer_id];
            $walkIn->forceFill([
                'customer_id' => $customer->id,
                'status' => 'converted',
                'converted_at' => now(),
                'converted_by' => $userId,
                'updated_by' => $userId,
            ])->save();
            $this->recordHistory($request, $walkIn, 'walk_in.converted', $oldValues, [
                'customer_id' => $customer->id,
                'converted_at' => $walkIn->converted_at->toISOString(),
            ]);

            return [$customer, true];
        }, 3);

        if (! $converted) {
            if ($this->expectsJson($request)) {
                return response()->json(['message' => 'This prospect has already been converted.'], Response::HTTP_CONFLICT);
            }

            return redirect()->route('walk-ins.show', $walkIn)->with('success', 'This prospect has already been converted.');
        }

        if ($this->expectsJson($request)) {
            return response()->json([
                'message' => 'Walk-In prospect converted to customer.',
                'walk_in_id' => $walkIn->id,
                'customer_id' => $customer?->id,
            ]);
        }

        return redirect()->route('walk-ins.show', $walkIn)->with('success', 'Walk-In prospect converted to customer.');
    }

    /**
     * @return array<string, mixed>
     */
    private function walkInData(array $data): array
    {
        $budget = config('walk_ins.budget_ranges.'.$data['budget']);

        return Arr::only($data, [
            'project_id',
            'tower_id',
            'unit_id',
            'lead_source_id',
            'assigned_to',
            'sourcing_manager_id',
            'name',
            'email',
            'phone',
            'residential_contact',
            'office_contact',
            'residential_address',
            'pin_code',
            'office_address',
            'location_preferred',
            'interested_in',
            'reason_for_purchase',
            'visit_date',
            'enquired_at',
        ]) + [
            'normalized_phone' => preg_replace('/\D+/', '', $data['phone']),
            'budget_min' => $budget['min'],
            'budget_max' => $budget['max'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function channelPartnerData(int $organizationId, array $data): array
    {
        $partner = null;
        if (! empty($data['channel_partner_id'])) {
            $partner = ChannelPartner::query()
                ->where('organization_id', $organizationId)
                ->findOrFail($data['channel_partner_id']);
        } elseif (! empty($data['save_channel_partner']) && ! empty($data['channel_partner_agent_name'])) {
            $partner = ! empty($data['channel_partner_contact_number'])
                ? ChannelPartner::query()->where('organization_id', $organizationId)
                    ->whereRaw(
                        "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(contact_number, '+', ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = ?",
                        [preg_replace('/\D+/', '', $data['channel_partner_contact_number'])],
                    )->first()
                : null;

            $partner ??= ChannelPartner::query()->create([
                'organization_id' => $organizationId,
                'agent_name' => $data['channel_partner_agent_name'],
                'firm_name' => $data['channel_partner_firm_name'] ?? null,
                'contact_number' => $data['channel_partner_contact_number'] ?? null,
                'email' => $data['channel_partner_email'] ?? null,
                'address' => $data['channel_partner_address'] ?? null,
                'broker_rera_number' => $data['channel_partner_rera_number'] ?? null,
            ]);
        }

        if ($partner) {
            return [
                'channel_partner_id' => $partner->id,
                'channel_partner_agent_name' => $partner->agent_name,
                'channel_partner_firm_name' => $partner->firm_name,
                'channel_partner_contact_number' => $partner->contact_number,
                'channel_partner_email' => $partner->email,
                'channel_partner_address' => $partner->address,
                'channel_partner_rera_number' => $partner->broker_rera_number,
            ];
        }

        return [
            'channel_partner_id' => null,
            'channel_partner_agent_name' => $data['channel_partner_agent_name'] ?? null,
            'channel_partner_firm_name' => $data['channel_partner_firm_name'] ?? null,
            'channel_partner_contact_number' => $data['channel_partner_contact_number'] ?? null,
            'channel_partner_email' => $data['channel_partner_email'] ?? null,
            'channel_partner_address' => $data['channel_partner_address'] ?? null,
            'channel_partner_rera_number' => $data['channel_partner_rera_number'] ?? null,
        ];
    }

    public function checkPhone(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:50'],
            'exclude' => ['nullable', 'integer'],
        ]);
        $normalized = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($normalized) < 8) {
            return response()->json(['exists' => false, 'projects' => []]);
        }
        $projects = DB::table('leads')
            ->leftJoin('projects', 'projects.id', '=', 'leads.project_id')
            ->where('leads.organization_id', $this->organization->id())
            ->whereNull('leads.deleted_at')
            ->when($data['exclude'] ?? null, fn ($query, $id) => $query->where('leads.id', '!=', $id))
            ->where(fn ($query) => $query
                ->whereRaw('RIGHT(leads.normalized_phone, 10) = ?', [substr($normalized, -10)])
                ->orWhere('leads.phone', $data['phone']))
            ->pluck('projects.name')
            ->map(fn ($name) => $name ?: 'an unspecified project')
            ->unique()
            ->values();

        return response()->json(['exists' => $projects->isNotEmpty(), 'projects' => $projects]);
    }
    public function towersByProject(Request $request, int $project): JsonResponse
    {
        $organizationId = $this->organization->id();
        $towers = DB::table('towers')
            ->where('organization_id', $organizationId)
            ->where('project_id', $project)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($towers);
    }

    public function unitsByTower(Request $request, int $tower): JsonResponse
    {
        $organizationId = $this->organization->id();
        $units = DB::table('units')
            ->leftJoin('unit_types', 'unit_types.id', '=', 'units.unit_type_id')
            ->where('units.organization_id', $organizationId)
            ->where('units.tower_id', $tower)
            ->orderBy('units.unit_number')
            ->get([
                'units.id', 'units.unit_number', 'units.status', 'units.saleable_area', 'units.base_price',
                'unit_types.configuration', 'unit_types.name as unit_type_name',
            ]);

        return response()->json($units);
    }

    private function findWalkIn(int $id): WalkIn
    {
        return WalkIn::query()
            ->where('organization_id', $this->organization->id())
            ->where('is_walk_in', true)
            ->findOrFail($id);
    }

    private function expectsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    /**
     * @param  array<string, array{label: string, min: string, max: ?string}>  $budgetRanges
     * @return array<string, array<int, string>>
     */
    private function listingFilterRules(array $budgetRanges): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'project_id' => ['nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer'],
            'lead_source_id' => ['nullable', 'integer'],
            'visit_from' => ['nullable', 'date'],
            'visit_to' => ['nullable', 'date', 'after_or_equal:visit_from'],
            'budget' => ['nullable', 'string', 'in:'.implode(',', array_keys($budgetRanges))],
            'sort' => ['nullable', 'string', 'in:name,date,project,assigned'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50,100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, array{label: string, min: string, max: ?string}>  $budgetRanges
     */
    private function listingQuery(int $organizationId, array $filters, array $budgetRanges): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $query = WalkIn::query()
            ->where('organization_id', $organizationId)
            ->where('is_walk_in', true)
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $searchQuery) => $searchQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('project', fn (Builder $projectQuery) => $projectQuery
                        ->where('organization_id', $organizationId)
                        ->where('name', 'like', "%{$search}%")),
            ))
            ->when(isset($filters['project_id']), fn (Builder $query) => $query->where('project_id', $filters['project_id']))
            ->when(isset($filters['assigned_to']), fn (Builder $query) => $query->where('assigned_to', $filters['assigned_to']))
            ->when(isset($filters['lead_source_id']), fn (Builder $query) => $query->where('lead_source_id', $filters['lead_source_id']))
            ->when(isset($filters['visit_from']), fn (Builder $query) => $query->whereDate('visit_date', '>=', $filters['visit_from']))
            ->when(isset($filters['visit_to']), fn (Builder $query) => $query->whereDate('visit_date', '<=', $filters['visit_to']));

        if (isset($filters['budget'], $budgetRanges[$filters['budget']])) {
            $range = $budgetRanges[$filters['budget']];
            $query
                ->when(
                    $range['min'] === null,
                    fn (Builder $query) => $query->whereNull('budget_min'),
                    fn (Builder $query) => $query->where('budget_min', $range['min']),
                )
                ->when(
                    $range['max'] === null,
                    fn (Builder $query) => $query->whereNull('budget_max'),
                    fn (Builder $query) => $query->where('budget_max', $range['max']),
                );
        }

        return $query;
    }

    private function safeCsvValue(?string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/', $value ?? '') ? "'".$value : ($value ?? '');
    }

    /**
     * @return array<int, string>
     */
    private function listingRelations(): array
    {
        $organizationId = $this->organization->id();

        return [
            'project' => fn (BelongsTo $query) => $query->where('organization_id', $organizationId)->select(['id', 'name']),
            'discoverySource' => fn (BelongsTo $query) => $query->where('organization_id', $organizationId)->select(['id', 'name']),
            'assignedUser:id,name',
            'sourcingManager:id,name',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function detailRelations(): array
    {
        return [
            ...$this->listingRelations(),
            'channelPartner' => fn (BelongsTo $query) => $query->where('organization_id', $this->organization->id())
                ->select(['id', 'agent_name', 'firm_name', 'contact_number', 'email', 'address', 'broker_rera_number']),
            'creator:id,name',
            'updater:id,name',
            'converter:id,name',
        ];
    }

    /**
     * @return array{
     *     projects: Collection<int, Project>,
     *     users: Collection<int, User>,
     *     sources: Collection<int, LeadSource>,
     *     partners: Collection<int, ChannelPartner>,
     *     enquiredAtOptions: array<int, string>,
     *     interestedInOptions: array<int, string>,
     *     reasonsForPurchase: array<int, string>,
     *     budgetRanges: array<string, array{label: string, min: string, max: ?string}>
     * }
     */
    private function formOptions(WalkIn $walkIn): array
    {
        $organizationId = $this->organization->id();

        return [
            'projects' => Project::query()->where('organization_id', $organizationId)
                ->where(fn (Builder $query) => $query->whereIn('status', ['active', 'under_construction'])->when(
                    $walkIn->project_id,
                    fn (Builder $query) => $query->orWhere('id', $walkIn->project_id),
                ))->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->where(fn (Builder $query) => $query
                ->where(fn (Builder $active) => $active->where('status', 'active')->whereNotNull('role_id'))
                ->when($walkIn->assigned_to, fn (Builder $active) => $active->orWhere('id', $walkIn->assigned_to))
                ->when($walkIn->sourcing_manager_id, fn (Builder $active) => $active->orWhere('id', $walkIn->sourcing_manager_id)))
                ->orderBy('name')->get(['id', 'name']),
            'sources' => LeadSource::query()->where('organization_id', $organizationId)
                ->where(fn (Builder $query) => $query->where('status', 'active')->when(
                    $walkIn->lead_source_id,
                    fn (Builder $query) => $query->orWhere('id', $walkIn->lead_source_id),
                ))->orderBy('name')->get(['id', 'name']),
            'partners' => ChannelPartner::query()->where('organization_id', $organizationId)->orderBy('agent_name')->get(),
            'enquiredAtOptions' => config('walk_ins.enquired_at', []),
            'interestedInOptions' => config('walk_ins.interested_in', []),
            'reasonsForPurchase' => config('walk_ins.reasons_for_purchase', []),
            'budgetRanges' => config('walk_ins.budget_ranges', []),
        ];
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function recordHistory(Request $request, WalkIn $walkIn, string $action, array $oldValues, array $newValues): void
    {
        DB::table('audit_logs')->insert([
            'organization_id' => $walkIn->organization_id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'walk_in',
            'entity_id' => $walkIn->id,
            'old_values' => $oldValues ? json_encode($oldValues, JSON_THROW_ON_ERROR) : null,
            'new_values' => $newValues ? json_encode($newValues, JSON_THROW_ON_ERROR) : null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
