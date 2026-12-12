<?php

namespace App\Http\Controllers;
// test
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Services\BookingCreationService;
use App\Services\BookingUpdateService;
use App\Services\CreateDemandService;
use App\Services\PanVerificationService;
use App\Services\RecordPaymentService;
use App\Support\CurrentProject;
use App\Support\SingleOrganization;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly CurrentProject $currentProject,
    ) {}

    public function index(): View
    {
        $organizationId = $this->organization->id();
        $currentProject = $this->currentProject->current();

        $bookings = $this->bookingListingQuery($organizationId, $currentProject?->id)
            ->select([
                'bookings.id',
                'bookings.booking_number',
                'bookings.booking_date',
                'bookings.booking_status',
                'bookings.agreement_value',
                'units.unit_number',
                'customers.first_name',
                'customers.last_name',
            ])
            ->orderByDesc('bookings.booking_date')
            ->orderByDesc('bookings.id')
            ->paginate(20);

        return view('bookings.index', compact('bookings', 'currentProject'));
    }

    public function export(Request $request): StreamedResponse
    {
        $organizationId = $this->organization->id();
        $filters = Validator::make($request->query(), [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ])->validate();
        $bookings = $this->bookingListingQuery($organizationId, $this->currentProject->current()?->id)
            ->when(isset($filters['date_from']), fn (Builder $query) => $query->whereDate('bookings.booking_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query) => $query->whereDate('bookings.booking_date', '<=', $filters['date_to']))
            ->select([
                'bookings.booking_number',
                'bookings.booking_date',
                'projects.name as project_name',
                'units.unit_number',
                'customers.first_name',
                'customers.last_name',
                'bookings.booking_status',
                'bookings.agreement_value',
            ])
            ->orderByDesc('bookings.booking_date')
            ->orderByDesc('bookings.id')
            ->lazy(500);

        return response()->streamDownload(function () use ($bookings): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('Unable to open the booking export stream.');
            }

            fputcsv($output, [
                'Booking Number',
                'Booking Date',
                'Project',
                'Unit Number',
                'Customer',
                'Status',
                'Agreement Value (Rs.)',
            ]);

            foreach ($bookings as $booking) {
                fputcsv($output, [
                    $this->safeCsvValue((string) $booking->booking_number),
                    $this->safeCsvValue((string) $booking->booking_date),
                    $this->safeCsvValue((string) $booking->project_name),
                    $this->safeCsvValue((string) $booking->unit_number),
                    $this->safeCsvValue(trim($booking->first_name.' '.$booking->last_name)),
                    $this->safeCsvValue(ucwords(str_replace('_', ' ', (string) $booking->booking_status))),
                    $booking->agreement_value,
                ]);
            }

            fclose($output);
        }, 'bookings.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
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

        return view('bookings.create', compact('projects', 'paymentTypes', 'fundingSources', 'pricingRules', 'bookingProjectId'));
    }

    public function show(Request $request, int $booking): View
    {
        $organizationId = $this->organization->id();
        $bookingRecord = $this->bookingDetailsQuery($organizationId)
            ->where('projects.organization_id', $organizationId)
            ->where('units.organization_id', $organizationId)
            ->where('customers.organization_id', $organizationId)
            ->where('bookings.id', $booking)
            ->first([
                'bookings.*',
                'projects.name as project_name',
                'projects.code as project_code',
                'units.unit_number',
                'units.saleable_area',
                'towers.name as tower_name',
                'payment_schemes.name as payment_scheme_name',
                'channel_partners.agent_name as channel_partner_name',
                'customers.first_name',
                'customers.last_name',
                'customers.email',
                'customers.phone',
                'customers.alternate_phone',
                'customers.date_of_birth',
                'customers.office_mobile',
                'customers.resident_mobile',
                'customers.address',
            ]);
        abort_unless($bookingRecord, 404);
        $this->currentProject->select((int) $bookingRecord->project_id);

        $applicants = DB::table('booking_applicants')->join('customers', 'customers.id', '=', 'booking_applicants.customer_id')
            ->where('booking_applicants.organization_id', $organizationId)
            ->where('customers.organization_id', $organizationId)
            ->where('booking_applicants.booking_id', $booking)
            ->orderByRaw("CASE WHEN booking_applicants.applicant_type = 'primary' THEN 0 ELSE 1 END")
            ->orderBy('booking_applicants.id')
            ->get([
                'booking_applicants.applicant_type',
                'booking_applicants.ownership_percentage',
                'customers.first_name',
                'customers.last_name',
                'customers.email',
                'customers.phone',
                'customers.alternate_phone',
                'customers.date_of_birth',
            ]);
        $confirmedAllocations = DB::table('demands')
            ->join('payment_allocations', 'payment_allocations.demand_id', '=', 'demands.id')
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('demands.organization_id', $organizationId)
            ->where('demands.booking_id', $booking)
            ->where('payment_allocations.organization_id', $organizationId)
            ->where('payments.organization_id', $organizationId)
            ->where('payments.booking_id', $booking)
            ->where('payments.status', 'confirmed')
            ->groupBy('demands.booking_payment_schedule_id')
            ->select('demands.booking_payment_schedule_id')
            ->selectRaw('SUM(payment_allocations.amount_allocated) as allocated_amount');

        $schedules = DB::table('booking_payment_schedules')
            ->leftJoinSub($confirmedAllocations, 'confirmed_allocations', function ($join) {
                $join->on('confirmed_allocations.booking_payment_schedule_id', '=', 'booking_payment_schedules.id');
            })
            ->where('booking_payment_schedules.organization_id', $organizationId)
            ->where('booking_payment_schedules.booking_id', $booking)
            ->orderBy('booking_payment_schedules.installment_number')
            ->select('booking_payment_schedules.*')
            ->selectRaw("
                CASE
                    WHEN COALESCE(confirmed_allocations.allocated_amount, 0) <= 0
                        THEN booking_payment_schedules.status
                    WHEN confirmed_allocations.allocated_amount >= booking_payment_schedules.principal_amount
                        THEN 'paid'
                    ELSE 'partially_paid'
                END AS display_status
            ")
            ->get();

        $payments = DB::table('payments')
            ->leftJoin('receipts', function ($join) use ($organizationId) {
                $join->on('receipts.payment_id', '=', 'payments.id')
                    ->where('receipts.organization_id', $organizationId);
            })
            ->where('payments.organization_id', $organizationId)
            ->where('payments.booking_id', $booking)
            ->orderBy('payments.payment_date')
            ->orderBy('payments.id')
            ->get([
                'payments.id',
                'payments.payment_number',
                'payments.payment_date',
                'payments.amount',
                'payments.payment_mode',
                'payments.transaction_reference',
                'payments.cheque_number',
                'payments.status as payment_status',
                'payments.notes',
                'receipts.receipt_number',
                'receipts.receipt_date',
                'receipts.id as receipt_id',
            ]);

        $demands = DB::table('demands')
            ->where('organization_id', $organizationId)
            ->where('booking_id', $booking)
            ->orderBy('demand_date')
            ->orderBy('id')
            ->get();

        $documents = DB::table('booking_documents')
            ->where('organization_id', $organizationId)
            ->where('booking_id', $booking)
            ->orderByDesc('created_at')
            ->get();

        $statusHistory = DB::table('booking_status_history')
            ->leftJoin('users', 'users.id', '=', 'booking_status_history.changed_by')
            ->where('booking_status_history.organization_id', $organizationId)
            ->where('booking_status_history.booking_id', $booking)
            ->orderByDesc('booking_status_history.created_at')
            ->get([
                'booking_status_history.*',
                'users.name as changed_by_name',
            ]);

        $notes = DB::table('booking_notes')
            ->leftJoin('users', 'users.id', '=', 'booking_notes.created_by')
            ->where('booking_notes.organization_id', $organizationId)
            ->where('booking_notes.booking_id', $booking)
            ->orderByDesc('booking_notes.created_at')
            ->get([
                'booking_notes.*',
                'users.name as created_by_name',
            ]);

        return view('bookings.show', compact(
            'bookingRecord', 'applicants', 'schedules',
            'payments', 'demands', 'documents', 'statusHistory', 'notes'
        ));
    }

    public function storeNote(Request $request, int $booking): RedirectResponse
    {
        $request->validate([
            'comment' => ['required', 'string', 'max:5000'],
            'next_follow_up' => ['nullable', 'date'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ]);

        $organizationId = $this->organization->id();

        // Confirm the booking belongs to this org
        $this->ensureBookingExists($organizationId, $booking);

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store(
                "organizations/{$organizationId}/booking-notes/{$booking}",
                'local'
            );
        }

        DB::table('booking_notes')->insert([
            'organization_id' => $organizationId,
            'booking_id' => $booking,
            'created_by' => $request->user()->id,
            'comment' => $request->input('comment'),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'next_follow_up' => $request->input('next_follow_up'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('bookings.show', ['booking' => $booking, 'tab' => 'notes'])
            ->with('success', 'Note saved successfully.');
    }

    // ── EDIT BOOKING ────────────────────────────────────────────────────

    public function edit(int $booking): View
    {
        $organizationId = $this->organization->id();
        $bookingRecord = $this->bookingDetailsQuery($organizationId)
            ->where('bookings.id', $booking)
            ->first([
                'bookings.*',
                'projects.name as project_name', 'projects.code as project_code',
                'units.unit_number', 'units.saleable_area', 'units.floor_id', 'units.unit_type_id',
                'towers.name as tower_name',
                'payment_schemes.name as payment_scheme_name',
                'channel_partners.agent_name as channel_partner_name',
                'channel_partners.firm_name as channel_partner_firm',
                'channel_partners.contact_number as channel_partner_contact',
                'channel_partners.email as channel_partner_email',
                'channel_partners.address as channel_partner_address',
                'channel_partners.broker_rera_number as channel_partner_rera',
                'customers.first_name', 'customers.last_name',
                'customers.email', 'customers.phone',
                'customers.alternate_phone', 'customers.date_of_birth',
                'customers.office_mobile', 'customers.resident_mobile',
                'customers.address',
                'customers.pan_number',
                'customers.send_demand_email',
                'customers.send_demand_mobile',
            ]);
        abort_unless($bookingRecord, 404);
        $this->currentProject->select((int) $bookingRecord->project_id);

        $applicants = DB::table('booking_applicants')
            ->join('customers', 'customers.id', '=', 'booking_applicants.customer_id')
            ->where('booking_applicants.organization_id', $organizationId)
            ->where('booking_applicants.booking_id', $booking)
            ->orderByRaw("CASE WHEN booking_applicants.applicant_type = 'primary' THEN 0 ELSE 1 END")
            ->orderBy('booking_applicants.id')
            ->get([
                'booking_applicants.applicant_type',
                'booking_applicants.ownership_percentage',
                'customers.id as customer_id',
                'customers.first_name', 'customers.last_name',
                'customers.email', 'customers.phone',
                'customers.alternate_phone', 'customers.date_of_birth',
                'customers.office_mobile', 'customers.resident_mobile',
                'customers.address', 'customers.pan_number',
                'customers.send_demand_email', 'customers.send_demand_mobile',
            ]);

        $projects = DB::table('projects')
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['active', 'under_construction'])
            ->orderBy('name')->get(['id', 'name', 'code']);

        $fundingSources = config('booking.funding_sources', ['Self-funded', 'Home loan', 'Bank finance', 'Other']);
        $pricingRules = config('booking.pricing');

        return view('bookings.edit', compact(
            'bookingRecord', 'applicants', 'projects', 'fundingSources', 'pricingRules'
        ));
    }

    public function update(UpdateBookingRequest $request, int $booking, BookingUpdateService $service): RedirectResponse
    {
        $organizationId = $this->organization->id();
        $this->ensureBookingExists($organizationId, $booking);

        $service->update($request, $booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Booking updated successfully.');
    }

    // ── RECORD PAYMENT ───────────────────────────────────────────────────

    public function recordPayment(int $booking): View
    {
        $organizationId = $this->organization->id();
        $bookingRecord = $this->bookingWithCoreDetailsQuery($organizationId)
            ->where('bookings.id', $booking)
            ->first([
                'bookings.id', 'bookings.booking_number', 'bookings.booking_status',
                'bookings.agreement_value', 'bookings.display_agreement_value',
                'bookings.customer_id',
                'projects.name as project_name',
                'units.unit_number',
                'customers.first_name', 'customers.last_name',
            ]);
        abort_unless($bookingRecord, 404);

        $totalPaid = (float) DB::table('payments')
            ->where('organization_id', $organizationId)
            ->where('booking_id', $booking)
            ->where('status', 'confirmed')
            ->sum('amount');

        $outstanding = max(0, (float) ($bookingRecord->display_agreement_value ?: $bookingRecord->agreement_value) - $totalPaid);

        $demands = DB::table('demands')
            ->where('organization_id', $organizationId)
            ->where('booking_id', $booking)
            ->whereIn('status', ['issued', 'partial'])
            ->orderBy('due_date')
            ->get();

        $paymentModes = ['Cash', 'Cheque', 'NEFT', 'RTGS', 'IMPS', 'UPI', 'Bank Transfer', 'Online Payment', 'Other'];
        $paymentTypes = config('booking.payment_types', ['Principal', 'GST', 'TDS', 'Other Charges', 'Interest']);

        return view('bookings.record-payment', compact(
            'bookingRecord', 'totalPaid', 'outstanding', 'demands', 'paymentModes', 'paymentTypes'
        ));
    }

    public function storePayment(Request $request, int $booking, RecordPaymentService $service): RedirectResponse
    {
        $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'gt:0'],
            'payment_type' => ['required', 'string'],
            'payment_mode' => ['required', 'string'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'cheque_number' => ['nullable', 'string', 'max:100'],
            'cheque_date' => ['nullable', 'date'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
            'demand_id' => ['nullable', 'integer'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $organizationId = $this->organization->id();
        $this->ensureBookingExists($organizationId, $booking);

        $result = $service->record($request, $booking);

        return redirect()
            ->route('bookings.show', ['booking' => $booking, 'tab' => 'payment-history'])
            ->with('success', "Payment {$result['payment_number']} recorded. Receipt {$result['receipt_number']} issued.");
    }

    // ── CREATE DEMAND ────────────────────────────────────────────────────

    public function createDemand(int $booking, CreateDemandService $service): View
    {
        $organizationId = $this->organization->id();
        $bookingRecord = $this->bookingWithCoreDetailsQuery($organizationId)
            ->leftJoin('payment_schemes', 'payment_schemes.id', '=', 'bookings.payment_scheme_id')
            ->where('bookings.id', $booking)
            ->first([
                'bookings.id', 'bookings.booking_number', 'bookings.booking_date',
                'bookings.booking_status', 'bookings.agreement_value', 'bookings.display_agreement_value',
                'projects.name as project_name',
                'units.unit_number',
                'customers.first_name', 'customers.last_name',
                'payment_schemes.name as payment_scheme_name',
            ]);
        abort_unless($bookingRecord, 404);

        $eligibleSchedules = $service->eligibleSchedules($booking);

        return view('bookings.create-demand', compact('bookingRecord', 'eligibleSchedules'));
    }

    public function storeDemand(Request $request, int $booking, CreateDemandService $service): RedirectResponse
    {
        $request->validate([
            'schedule_id' => ['required', 'integer'],
            'demand_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:demand_date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $organizationId = $this->organization->id();
        $this->ensureBookingExists($organizationId, $booking);

        $result = $service->create($request, $booking);

        return redirect()
            ->route('bookings.show', ['booking' => $booking, 'tab' => 'demand-history'])
            ->with('success', "Demand {$result['demand_number']} created successfully.");
    }

    // ── API: Eligible demand schedules ───────────────────────────────────

    public function eligibleDemands(int $booking, CreateDemandService $service): JsonResponse
    {
        $organizationId = $this->organization->id();
        $this->ensureBookingExists($organizationId, $booking);

        return response()->json($service->eligibleSchedules($booking)->values());
    }

    public function demandPreview(Request $request, int $booking, CreateDemandService $service): JsonResponse
    {
        $organizationId = $this->organization->id();
        $this->ensureBookingExists($organizationId, $booking);

        $scheduleId = (int) $request->query('schedule_id', 0);
        $preview = $service->preview($booking, $scheduleId);

        return response()->json($preview);
    }

    // ─────────────────────────────────────────────────────────────────────

    public function projects(): JsonResponse
    {
        $organizationId = $this->organization->id();

        return response()->json(DB::table('projects')->where('organization_id', $organizationId)
            ->whereIn('status', ['active', 'under_construction'])
            ->orderBy('name')->get(['id', 'name', 'code']));
    }

    public function availableUnits(int $project): JsonResponse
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

    public function unit(int $unit): JsonResponse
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
        $organizationId = $this->organization->id();
        $authorized = $request->user()->hasPermission('customer-documents.view-sensitive');
        abort_unless($authorized, 403);
        $record = DB::table('customer_documents')->where('organization_id', $organizationId)->where('id', $document)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('booking_applicants')
                ->join('bookings', 'bookings.id', '=', 'booking_applicants.booking_id')
                ->whereColumn('booking_applicants.customer_id', 'customer_documents.customer_id')
                ->where('booking_applicants.organization_id', $organizationId)
                ->where('bookings.organization_id', $organizationId))
            ->first();
        abort_unless($record && Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path);
    }

    private function bookingWithCoreDetailsQuery(int $organizationId): Builder
    {
        return DB::table('bookings')
            ->join('projects', 'projects.id', '=', 'bookings.project_id')
            ->join('units', 'units.id', '=', 'bookings.unit_id')
            ->join('customers', 'customers.id', '=', 'bookings.customer_id')
            ->where('bookings.organization_id', $organizationId);
    }

    private function bookingListingQuery(int $organizationId, ?int $projectId): Builder
    {
        return $this->bookingWithCoreDetailsQuery($organizationId)
            ->where('projects.organization_id', $organizationId)
            ->where('units.organization_id', $organizationId)
            ->where('customers.organization_id', $organizationId)
            ->when($projectId, fn (Builder $query) => $query->where('bookings.project_id', $projectId));
    }

    private function safeCsvValue(?string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/', $value ?? '') ? "'".$value : ($value ?? '');
    }

    private function bookingDetailsQuery(int $organizationId): Builder
    {
        return $this->bookingWithCoreDetailsQuery($organizationId)
            ->leftJoin('towers', 'towers.id', '=', 'units.tower_id')
            ->leftJoin('payment_schemes', 'payment_schemes.id', '=', 'bookings.payment_scheme_id')
            ->leftJoin('channel_partners', 'channel_partners.id', '=', 'bookings.channel_partner_id');
    }

    private function ensureBookingExists(int $organizationId, int $bookingId): void
    {
        abort_unless(
            DB::table('bookings')
                ->where('organization_id', $organizationId)
                ->where('id', $bookingId)
                ->exists(),
            404
        );
    }
}
