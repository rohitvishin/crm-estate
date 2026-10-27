<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Services\BookingCreationService;
use App\Services\PanVerificationService;
use App\Support\CurrentProject;
use App\Support\SingleOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly CurrentProject $currentProject,
    ) {}

    public function create(Request $request)
    {
        $organizationId = $this->organization->id();
        $projects = DB::table('projects')->where('organization_id', $organizationId)
            ->whereIn('status', ['active', 'under_construction'])->orderBy('name')->get(['id', 'name', 'code']);
        $selectedProjectId = $this->currentProject->current()?->id;
        $bookingProjectId = $projects->contains('id', $selectedProjectId)
            ? $selectedProjectId
            : $projects->first()?->id;
        $paymentTypes = config('booking.payment_types', ['Principal', 'Token', 'Other']);
        $fundingSources = config('booking.funding_sources', ['Self-funded', 'Home loan', 'Bank finance', 'Other']);
        $pricingRules = config('booking.pricing');
        $organization = DB::table('organizations')->where('id', $organizationId)->first(['name', 'logo']);

        return view('bookings.create', compact('projects', 'paymentTypes', 'fundingSources', 'pricingRules', 'organization', 'bookingProjectId'));
    }

    public function show(Request $request, int $booking)
    {
        $organizationId = $this->organization->id();
        $bookingRecord = DB::table('bookings')->join('projects', 'projects.id', '=', 'bookings.project_id')
            ->join('units', 'units.id', '=', 'bookings.unit_id')->join('customers', 'customers.id', '=', 'bookings.customer_id')
            ->where('bookings.organization_id', $organizationId)->where('bookings.id', $booking)
            ->first(['bookings.*', 'projects.name as project_name', 'units.unit_number', 'customers.first_name', 'customers.last_name']);
        abort_unless($bookingRecord, 404);
        $this->currentProject->select((int) $bookingRecord->project_id);

        $applicants = DB::table('booking_applicants')->join('customers', 'customers.id', '=', 'booking_applicants.customer_id')
            ->where('booking_applicants.organization_id', $organizationId)->where('booking_applicants.booking_id', $booking)
            ->get(['booking_applicants.applicant_type', 'customers.first_name', 'customers.last_name', 'customers.email', 'customers.phone']);
        $schedules = DB::table('booking_payment_schedules')->where('organization_id', $organizationId)
            ->where('booking_id', $booking)->orderBy('installment_number')->get();

        return view('bookings.show', compact('bookingRecord', 'applicants', 'schedules'));
    }

    public function projects(Request $request): JsonResponse
    {
        $organizationId = $this->organization->id();

        return response()->json(DB::table('projects')->where('organization_id', $organizationId)
            ->whereIn('status', ['active', 'under_construction'])
            ->orderBy('name')->get(['id', 'name', 'code']));
    }

    public function availableUnits(Request $request, int $project): JsonResponse
    {
        $organizationId = $this->organization->id();
        $query = DB::table('units')->join('projects', 'projects.id', '=', 'units.project_id')
            ->leftJoin('towers', 'towers.id', '=', 'units.tower_id')->leftJoin('floors', 'floors.id', '=', 'units.floor_id')
            ->leftJoin('unit_types', 'unit_types.id', '=', 'units.unit_type_id')
            ->where('units.organization_id', $organizationId)->where('units.project_id', $project)
            ->where('units.status', 'available')->whereIn('projects.status', ['active', 'under_construction'])
            ->whereNotExists(fn ($subquery) => $subquery->selectRaw('1')->from('unit_holds')
                ->whereColumn('unit_holds.unit_id', 'units.id')->where('unit_holds.organization_id', $organizationId)
                ->where('unit_holds.status', 'active')->where(fn ($hold) => $hold->whereNull('unit_holds.expires_at')->orWhere('unit_holds.expires_at', '>', now())))
            ->whereNotExists(fn ($subquery) => $subquery->selectRaw('1')->from('bookings')
                ->where(fn ($booking) => $booking->whereColumn('bookings.active_unit_id', 'units.id')
                    ->orWhereColumn('bookings.active_jodi_unit_id', 'units.id'))
                ->where('bookings.organization_id', $organizationId));

        return response()->json($query->orderBy('units.unit_number')->get([
            'units.id', 'units.unit_number', 'units.base_price', 'units.carpet_area', 'units.built_up_area', 'units.saleable_area',
            'units.tower_id', 'units.floor_id', 'units.unit_type_id', 'towers.name as tower_name', 'floors.name as floor_name',
            'floors.floor_number', 'unit_types.name as type_name', 'unit_types.configuration',
        ]));
    }

    public function unit(Request $request, int $unit): JsonResponse
    {
        $organizationId = $this->organization->id();
        $item = DB::table('units')->leftJoin('towers', 'towers.id', '=', 'units.tower_id')
            ->leftJoin('floors', 'floors.id', '=', 'units.floor_id')->leftJoin('unit_types', 'unit_types.id', '=', 'units.unit_type_id')
            ->where('units.organization_id', $organizationId)->where('units.id', $unit)->first([
                'units.*', 'towers.name as tower_name', 'floors.name as floor_name', 'floors.floor_number',
                'unit_types.name as type_name', 'unit_types.configuration',
            ]);
        abort_unless($item, 404);

        $schemes = DB::table('payment_schemes')->where('organization_id', $organizationId)->where('is_active', true)
            ->where('is_current', true)
            ->where(fn ($query) => $query->whereNull('project_id')->orWhere('project_id', $item->project_id))
            ->orderByRaw('CASE WHEN project_id = ? THEN 0 ELSE 1 END', [$item->project_id])
            ->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'project_id', 'is_default']);
        $projectDefaultId = DB::table('projects')->where('organization_id', $organizationId)
            ->where('id', $item->project_id)->value('default_payment_scheme_id');
        $defaultSchemeId = $schemes->contains('id', $projectDefaultId)
            ? (int) $projectDefaultId
            : (int) ($schemes->firstWhere('is_default', true)?->id ?? 0);

        return response()->json([
            'unit' => $item,
            'payment_schemes' => $schemes,
            'default_payment_scheme_id' => $defaultSchemeId ?: null,
        ]);
    }

    public function paymentSchemes(Request $request): JsonResponse
    {
        $organizationId = $this->organization->id();
        $projectId = $request->integer('project_id');
        $project = $projectId
            ? DB::table('projects')->where('organization_id', $organizationId)->where('id', $projectId)->first()
            : null;
        abort_if($projectId && ! $project, 404);
        $schemes = DB::table('payment_schemes')->where('organization_id', $organizationId)->where('is_active', true)
            ->where('is_current', true)
            ->when(
                $projectId,
                fn ($query) => $query->where(fn ($where) => $where->whereNull('project_id')->orWhere('project_id', $projectId)),
                fn ($query) => $query->whereNull('project_id'),
            )
            ->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'project_id', 'is_default']);

        return response()->json($schemes);
    }

    public function schemeMilestones(Request $request, int $scheme): JsonResponse
    {
        $organizationId = $this->organization->id();
        $projectId = $request->integer('project_id');
        $paymentScheme = DB::table('payment_schemes')->where('organization_id', $organizationId)
            ->where('id', $scheme)->where('is_active', true)->where('is_current', true)
            ->where(fn ($query) => $query->whereNull('project_id')->orWhere('project_id', $projectId))->first();
        abort_unless($paymentScheme, 404);

        return response()->json(DB::table('payment_scheme_milestones')->where('organization_id', $organizationId)
            ->where('payment_scheme_id', $scheme)->orderBy('sequence_number')->get([
                'sequence_number', 'name', 'calculation_type', 'percentage', 'fixed_amount', 'due_days', 'tax_rate',
            ]));
    }

    public function channelPartners(Request $request): JsonResponse
    {
        $organizationId = $this->organization->id();
        $search = trim((string) $request->query('q', ''));

        return response()->json(DB::table('channel_partners')->where('organization_id', $organizationId)
            ->when($search !== '', fn ($query) => $query->where(fn ($where) => $where->where('agent_name', 'like', "%$search%")
                ->orWhere('firm_name', 'like', "%$search%")))->orderBy('agent_name')->limit(50)->get([
                    'id', 'agent_name', 'firm_name', 'contact_number', 'email', 'address', 'broker_rera_number',
                ]));
    }

    public function verifyPan(Request $request, PanVerificationService $verification): JsonResponse
    {
        $request->validate(['pan' => ['required', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/']]);
        $result = $verification->verify(strtoupper($request->string('pan')->toString()));

        return response()->json($result, $result['status'] === 'unavailable' ? 501 : 200);
    }

    public function store(StoreBookingRequest $request, BookingCreationService $service): JsonResponse
    {
        $organizationId = $this->organization->id();
        $existing = $service->findByIdempotencyKey($organizationId, $request->validated('idempotency_key'));
        if ($existing) {
            return response()->json([
                'message' => 'Booking created successfully.',
                'booking' => ['id' => $existing->id, 'booking_number' => $existing->booking_number],
                'redirect' => route('bookings.create', ['created' => $existing->booking_number]),
            ], 200);
        }
        $bookingId = $service->create($request);
        $booking = DB::table('bookings')->where('id', $bookingId)->first(['id', 'booking_number']);

        return response()->json([
            'message' => 'Booking created successfully.',
            'booking' => ['id' => $booking->id, 'booking_number' => $booking->booking_number],
            'redirect' => route('bookings.create', ['created' => $booking->booking_number]),
        ], 201);
    }

    public function document(Request $request, int $document): mixed
    {
        $organizationId = $this->organizations->id($request->user());
        $authorized = $request->user()->hasPermission('customer-documents.view-sensitive');
        abort_unless($authorized, 403);
        $record = DB::table('customer_documents')->where('organization_id', $organizationId)->where('id', $document)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('booking_applicants')
                ->join('bookings', 'bookings.id', '=', 'booking_applicants.booking_id')
                ->whereColumn('booking_applicants.customer_id', 'customer_documents.customer_id')
                ->where('bookings.organization_id', $organizationId))
            ->first();
        abort_unless($record && Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path);
    }
}
