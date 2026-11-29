<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BookingPricingService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewBookingTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_pricing_is_decimal_safe_and_keeps_tds_out_of_display_total(): void
    {
        $result = app(BookingPricingService::class)->calculate([
            'agreement_value' => '100000.00', 'tds_amount' => '1000.00', 'gst_amount' => '5000.00',
            'other_charges' => '300.00', 'other_charges_gst' => '30.00', 'stamp_duty_percentage' => '5.0000',
        ]);

        $this->assertSame('5000.00', $result['stamp_duty_amount']);
        $this->assertSame('110330.00', $result['display_agreement_value']);
    }

    public function test_sales_users_can_access_booking_screen_but_accounts_cannot_create_bookings(): void
    {
        $sales = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'sales')->value('id')]);
        $response = $this->actingAs($sales)->get(route('bookings.create'))->assertOk()
            ->assertSee("document.querySelectorAll('.section-head').forEach(button => {", false)
            ->assertSee("button.setAttribute('aria-expanded', String(isOpen))", false)
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertSee('aria-label="Toggle sidebar"', false)
            ->assertDontSee("document.querySelector('#jodiUnit')", false);
        $this->assertSame(1, preg_match('/id="idempotencyKey" value="([a-zA-Z0-9]+)"/', $response->getContent(), $matches));
        $this->assertSame(64, strlen($matches[1]));
        $this->get(route('bookings.index'))->assertOk();

        $accounts = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'accounts')->value('id')]);
        $this->actingAs($accounts)->get(route('bookings.index'))->assertOk();
        $this->get(route('bookings.create'))->assertForbidden();
    }

    public function test_booking_list_shows_current_project_bookings_and_links_to_create_form(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-2026-001', 'Lakeview');
        DB::table('bookings')->where('id', $bookingId)->update(['booking_date' => '2026-03-10']);
        $customerId = DB::table('bookings')->where('id', $bookingId)->value('customer_id');
        DB::table('customers')->where('id', $customerId)
            ->update(['first_name' => '=HYPERLINK("https://example.test","Click")']);
        $this->createBookingListRecord($organizationId, 'BK-2026-002', 'Zephyr');

        $otherOrganizationId = DB::table('organizations')->insertGetId([
            'name' => 'Other Organization',
            'slug' => 'other-organization',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createBookingListRecord($otherOrganizationId, 'BK-2026-999', 'Private Project');

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('BK-2026-001')
            ->assertDontSee('BK-2026-002')
            ->assertDontSee('BK-2026-999')
            ->assertSee('action="'.route('bookings.export').'"', false)
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('href="'.route('bookings.show', $bookingId).'"', false)
            ->assertSee('href="'.route('bookings.index').'"', false)
            ->assertSee('<a class="btn btn-primary" href="'.route('bookings.create').'">＋ New Booking</a>', false);

        $export = $this->get(route('bookings.export', [
            'date_from' => '2026-03-10',
            'date_to' => '2026-03-10',
        ]));
        $export->assertDownload('bookings.csv')->assertStreamed();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('BK-2026-001', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('BK-2026-002', $csv);
        $this->assertStringNotContainsString('BK-2026-999', $csv);

        $outsideRange = $this->get(route('bookings.export', [
            'date_from' => '2026-03-11',
            'date_to' => '2026-03-12',
        ]));
        $outsideRange->assertDownload('bookings.csv');
        $this->assertStringNotContainsString('BK-2026-001', $outsideRange->streamedContent());

        $this->from(route('bookings.index'))->get(route('bookings.export', [
            'date_from' => '2026-03-11',
            'date_to' => '2026-03-10',
        ]))->assertRedirect(route('bookings.index'))
            ->assertSessionHasErrors(['date_to']);
    }

    public function test_booking_edit_form_loads_and_update_persists_owner_and_pricing_changes(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-EDIT-001', 'Edit Project');
        $customerId = DB::table('bookings')->where('id', $bookingId)->value('customer_id');

        $this->get(route('bookings.edit', $bookingId))
            ->assertOk()
            ->assertSee('Mira')
            ->assertSee('BK-EDIT-001');

        $this->put(route('bookings.update', $bookingId), [
            'owner' => [
                'name' => 'Nisha Patel',
                'email' => 'nisha@example.test',
                'mobile' => '+91 9876543210',
                'address' => '22 Garden Road',
            ],
            'pricing' => [
                'agreement_value' => '140000.00',
                'tds_amount' => '1000.00',
                'gst_amount' => '5000.00',
                'other_charges' => '300.00',
                'other_charges_gst' => '30.00',
                'stamp_duty_percentage' => '5.0000',
            ],
            'funding_source' => 'Self-funded',
            'booking_purpose' => 'Personal use',
            'payment_terms' => 'As agreed',
        ])->assertRedirect(route('bookings.show', $bookingId));

        $this->assertDatabaseHas('customers', [
            'id' => $customerId,
            'first_name' => 'Nisha',
            'last_name' => 'Patel',
            'email' => 'nisha@example.test',
            'phone' => '+91 9876543210',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'agreement_value' => '140000.00',
            'display_agreement_value' => '152330.00',
            'funding_source' => 'Self-funded',
            'booking_purpose' => 'Personal use',
            'payment_terms' => 'As agreed',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'action' => 'booking.updated',
        ]);
    }

    public function test_booking_success_message_is_rendered_on_the_booking_form(): void
    {
        $sales = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'sales')->value('id')]);

        $this->actingAs($sales)->get(route('bookings.create', ['created' => 'BK-2026-001']))
            ->assertOk()
            ->assertSee('const showBookingAlert = message => window.alert(message);', false)
            ->assertSee('showBookingAlert("Booking BK-2026-001 was saved successfully.");', false);
    }

    public function test_allocated_payments_update_schedule_status_and_booking_view(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-PAY-001', 'Payment Project');
        ['scheduleId' => $scheduleId, 'demandId' => $demandId] = $this->createScheduledDemand($organizationId, $bookingId);
        $payment = [
            'payment_date' => now()->toDateString(),
            'amount' => '40.00',
            'payment_type' => 'Principal',
            'payment_mode' => 'Cash',
            'demand_id' => $demandId,
        ];

        $this->post(route('bookings.payments.store', $bookingId), $payment)
            ->assertRedirect(route('bookings.show', ['booking' => $bookingId, 'tab' => 'payment-history']));
        $this->assertDatabaseHas('payment_allocations', ['demand_id' => $demandId, 'amount_allocated' => '40.00']);
        $this->assertDatabaseHas('booking_payment_schedules', ['id' => $scheduleId, 'status' => 'partially_paid']);
        $this->assertDatabaseHas('payments', ['booking_id' => $bookingId, 'amount' => '40.00', 'status' => 'confirmed']);
        $this->assertDatabaseHas('receipts', ['booking_id' => $bookingId, 'amount' => '40.00', 'status' => 'issued']);
        $this->get(route('bookings.show', $bookingId))->assertOk()->assertSee('>Partially Paid</span>', false);

        $payment['amount'] = '60.00';
        $this->post(route('bookings.payments.store', $bookingId), $payment)
            ->assertRedirect(route('bookings.show', ['booking' => $bookingId, 'tab' => 'payment-history']));
        $this->assertDatabaseHas('payment_allocations', ['demand_id' => $demandId, 'amount_allocated' => '60.00']);
        $this->assertDatabaseHas('booking_payment_schedules', ['id' => $scheduleId, 'status' => 'paid']);
        $this->assertDatabaseCount('payment_allocations', 2);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('receipts', 2);
        $this->get(route('bookings.show', $bookingId))->assertOk()->assertSee('>Paid</span>', false);
    }

    public function test_demand_can_be_created_from_an_eligible_booking_schedule(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-DEM-001', 'Demand Project');
        $now = now();
        $scheduleId = DB::table('booking_payment_schedules')->insertGetId([
            'organization_id' => $organizationId,
            'booking_id' => $bookingId,
            'installment_number' => 1,
            'description' => 'Booking installment',
            'calculation_type' => 'fixed',
            'principal_amount' => '100.00',
            'total_amount' => '100.00',
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->get(route('bookings.create-demand', $bookingId))
            ->assertOk()
            ->assertSee('Booking installment');

        $this->post(route('bookings.demands.store', $bookingId), [
            'schedule_id' => $scheduleId,
            'demand_date' => $now->toDateString(),
            'due_date' => $now->addDays(15)->toDateString(),
            'remarks' => 'First installment due',
        ])->assertRedirect(route('bookings.show', ['booking' => $bookingId, 'tab' => 'demand-history']));

        $this->assertDatabaseHas('demands', [
            'organization_id' => $organizationId,
            'booking_id' => $bookingId,
            'booking_payment_schedule_id' => $scheduleId,
            'principal_amount' => '100.00',
            'total_amount' => '100.00',
            'status' => 'issued',
            'remarks' => 'First installment due',
        ]);
        $this->assertDatabaseHas('demand_items', [
            'organization_id' => $organizationId,
            'description' => 'Booking installment',
            'amount' => '100.00',
        ]);
        $this->assertDatabaseHas('demand_status_history', [
            'organization_id' => $organizationId,
            'new_status' => 'issued',
            'remarks' => 'Demand raised from booking payment schedule.',
        ]);
    }

    public function test_advance_payment_does_not_change_an_unrelated_schedule_status(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-PAY-002', 'Advance Payment Project');
        ['scheduleId' => $scheduleId] = $this->createScheduledDemand($organizationId, $bookingId);

        $this->post(route('bookings.payments.store', $bookingId), [
            'payment_date' => now()->toDateString(),
            'amount' => '40.00',
            'payment_type' => 'Principal',
            'payment_mode' => 'Cash',
        ])->assertRedirect(route('bookings.show', ['booking' => $bookingId, 'tab' => 'payment-history']));

        $this->assertDatabaseHas('payments', ['booking_id' => $bookingId, 'amount' => '40.00', 'status' => 'confirmed']);
        $this->assertDatabaseHas('booking_payment_schedules', ['id' => $scheduleId, 'status' => 'pending']);
        $this->assertDatabaseCount('payment_allocations', 0);
    }

    public function test_booking_view_derives_schedule_status_from_existing_confirmed_allocations(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-PAY-003', 'Historical Payment Project');
        ['scheduleId' => $scheduleId, 'demandId' => $demandId] = $this->createScheduledDemand($organizationId, $bookingId);
        $customerId = DB::table('bookings')->where('id', $bookingId)->value('customer_id');
        $paymentId = DB::table('payments')->insertGetId([
            'organization_id' => $organizationId,
            'booking_id' => $bookingId,
            'customer_id' => $customerId,
            'payment_number' => 'PMT-EXISTING-001',
            'payment_date' => now()->toDateString(),
            'amount' => '40.00',
            'payment_mode' => 'Cash',
            'status' => 'confirmed',
            'received_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payment_allocations')->insert([
            'organization_id' => $organizationId,
            'payment_id' => $paymentId,
            'demand_id' => $demandId,
            'amount_allocated' => '40.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('bookings.show', $bookingId))
            ->assertOk()
            ->assertSee('>Partially Paid</span>', false);
        $this->assertDatabaseHas('booking_payment_schedules', ['id' => $scheduleId, 'status' => 'pending']);
    }

    public function test_pan_format_is_not_misrepresented_as_official_verification(): void
    {
        $user = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'sales')->value('id')]);

        $this->actingAs($user)->postJson('/api/customers/verify-pan', ['pan' => 'ABCDE1234F'])
            ->assertStatus(501)->assertJsonPath('status', 'unavailable');
    }

    public function test_authorized_user_can_download_a_booking_applicant_document(): void
    {
        Storage::fake('local');
        $organizationId = (int) DB::table('organizations')->value('id');
        $user = User::factory()->create([
            'status' => 'active',
            'role_id' => DB::table('roles')->where('slug', 'administrator')->value('id'),
        ]);
        $bookingId = $this->createBookingListRecord($organizationId, 'BK-DOC-001', 'Document Project');
        $booking = DB::table('bookings')->where('id', $bookingId)->first();
        $documentPath = 'customer-documents/owner-pan.pdf';
        Storage::disk('local')->put($documentPath, 'private document contents');

        DB::table('booking_applicants')->insert([
            'organization_id' => $organizationId,
            'booking_id' => $bookingId,
            'customer_id' => $booking->customer_id,
            'applicant_type' => 'primary',
            'ownership_percentage' => '100.0000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $documentId = DB::table('customer_documents')->insertGetId([
            'organization_id' => $organizationId,
            'customer_id' => $booking->customer_id,
            'document_type' => 'PAN',
            'file_path' => $documentPath,
            'verification_status' => 'verified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('customer-documents.download', $documentId))
            ->assertDownload('owner-pan.pdf');

        $otherOrganizationId = DB::table('organizations')->insertGetId([
            'name' => 'Other Organization',
            'slug' => 'other-organization',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherCustomerId = DB::table('customers')->insertGetId([
            'organization_id' => $otherOrganizationId,
            'first_name' => 'Private',
            'phone' => '9876543210',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherDocumentId = DB::table('customer_documents')->insertGetId([
            'organization_id' => $otherOrganizationId,
            'customer_id' => $otherCustomerId,
            'document_type' => 'PAN',
            'file_path' => $documentPath,
            'verification_status' => 'verified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('customer-documents.download', $otherDocumentId))->assertNotFound();
    }

    public function test_user_seeder_creates_internal_user_without_resetting_existing_password(): void
    {
        config(['crm.seed_user' => [
            'name' => 'CRM Administrator',
            'email' => 'crm-admin@example.test',
            'password' => 'temporary-seed-password',
            'role' => 'administrator',
        ]]);

        $this->seed(UserSeeder::class);

        $user = User::query()->where('email', 'crm-admin@example.test')->firstOrFail();
        $originalHash = $user->password;
        $this->assertSame('CRM Administrator', $user->name);
        $this->assertSame('administrator', $user->role->slug);
        $this->assertTrue(Hash::check('temporary-seed-password', $originalHash));

        config(['crm.seed_user.password' => 'different-seed-password']);
        $this->seed(UserSeeder::class);

        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_booking_is_confirmed_and_persists_pending_payments_and_scheme_schedule(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $projectId = DB::table('projects')->insertGetId([
            'organization_id' => $organizationId, 'name' => 'Lakeview', 'code' => 'LV-1', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $towerId = DB::table('towers')->insertGetId([
            'organization_id' => $organizationId, 'project_id' => $projectId, 'name' => 'Tower A', 'code' => 'A',
            'total_floors' => 10, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $unitId = DB::table('units')->insertGetId([
            'organization_id' => $organizationId, 'project_id' => $projectId, 'tower_id' => $towerId,
            'unit_number' => 'A-101', 'base_price' => '100000.00', 'status' => 'available',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $schemeId = DB::table('payment_schemes')->insertGetId([
            'organization_id' => $organizationId, 'project_id' => $projectId, 'name' => 'Construction linked',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('payment_scheme_milestones')->insert([
            'organization_id' => $organizationId, 'payment_scheme_id' => $schemeId, 'name' => 'Booking',
            'sequence_number' => 1, 'calculation_type' => 'percentage', 'percentage' => '10.0000',
            'tax_rate' => '0.0000', 'created_at' => now(),
        ]);
        DB::table('payment_scheme_milestones')->insert([
            'organization_id' => $organizationId, 'payment_scheme_id' => $schemeId, 'name' => 'Completion',
            'sequence_number' => 2, 'calculation_type' => 'percentage', 'percentage' => '90.0000',
            'tax_rate' => '0.0000', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $payload = [
            'idempotency_key' => str_repeat('a', 64), 'project_id' => $projectId, 'unit_id' => $unitId,
            'payment_scheme_id' => $schemeId, 'owner' => [
                'name' => 'Mira Shah', 'email' => 'mira@example.test', 'mobile' => '+91 9876543211',
                'address' => '12 Main Road', 'pan_number' => 'ABCDE1234F',
                'send_demand_email' => '1', 'send_demand_mobile' => '1',
            ],
            'additional_owners' => [[
                'name' => 'Dev Shah', 'email' => 'dev@example.test', 'mobile' => '+91 9876543212',
                'pan_number' => 'FGHIJ5678K',
            ]],
            'pricing' => [
                'agreement_value' => '100000.01', 'tds_amount' => '1000.00', 'gst_amount' => '5000.00',
                'other_charges' => '300.00', 'other_charges_gst' => '30.00', 'stamp_duty_percentage' => '5.0000',
            ],
            'payments' => [
                ['type' => 'Principal', 'amount' => '1000.00'], ['type' => 'Token', 'amount' => '500.00'],
            ],
            'booking_purpose' => 'Self use', 'payment_terms' => 'As agreed', 'is_registered' => '1',
            'new_partner' => ['agent_name' => 'Kiran Broker', 'firm_name' => 'Kiran Realty', 'contact_number' => '+91 9876543213'],
        ];

        $response = $this->postJson(route('api.bookings.store'), $payload);
        $response->assertCreated()->assertJsonPath(
            'redirect',
            route('bookings.create', ['created' => $response->json('booking.booking_number')]),
        );
        $this->assertStringStartsWith('BK-', $response->json('booking.booking_number'));
        $bookingId = $response->json('booking.id');

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId, 'organization_id' => $organizationId, 'unit_id' => $unitId,
            'booking_status' => 'confirmed', 'display_agreement_value' => '110330.01',
            'tds_amount' => '1000.00', 'is_registered' => 1,
        ]);
        $this->get(route('bookings.show', $bookingId))
            ->assertOk()
            ->assertSee('As agreed')
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertSee('class="nav-link active" href="'.route('bookings.index').'"', false);
        $this->assertDatabaseCount('booking_applicants', 2);
        $this->assertDatabaseCount('booking_initial_payments', 2);
        $this->assertDatabaseHas('booking_initial_payments', ['booking_id' => $bookingId, 'status' => 'pending']);
        $this->assertDatabaseHas('booking_status_history', [
            'booking_id' => $bookingId,
            'old_status' => null,
            'new_status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('booking_payment_schedules', ['booking_id' => $bookingId, 'principal_amount' => '10000.00']);
        $this->assertDatabaseHas('booking_payment_schedules', ['booking_id' => $bookingId, 'principal_amount' => '90000.01']);
        $this->assertDatabaseHas('units', ['id' => $unitId, 'status' => 'reserved']);
        $this->assertDatabaseHas('channel_partners', ['agent_name' => 'Kiran Broker', 'contact_number' => '+91 9876543213']);

        $retry = $this->postJson(route('api.bookings.store'), $payload);
        $retry->assertOk()->assertJsonPath('booking.id', $bookingId);

        $payload['idempotency_key'] = str_repeat('b', 64);
        $this->postJson(route('api.bookings.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('unit_id');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_invalid_pan_and_missing_required_owner_fields_are_rejected(): void
    {
        $organizationId = $this->authenticateSalesUser();
        $projectId = DB::table('projects')->insertGetId([
            'organization_id' => $organizationId, 'name' => 'Project', 'code' => 'P-1', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $towerId = DB::table('towers')->insertGetId([
            'organization_id' => $organizationId, 'project_id' => $projectId, 'name' => 'Tower', 'code' => 'T',
            'total_floors' => 2, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $unitId = DB::table('units')->insertGetId([
            'organization_id' => $organizationId, 'project_id' => $projectId, 'tower_id' => $towerId,
            'unit_number' => 'T-1', 'status' => 'available', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $schemeId = DB::table('payment_schemes')->insertGetId([
            'organization_id' => $organizationId, 'project_id' => $projectId, 'name' => 'Scheme',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $response = $this->postJson(route('api.bookings.store'), [
            'idempotency_key' => str_repeat('c', 64), 'project_id' => $projectId, 'unit_id' => $unitId,
            'payment_scheme_id' => $schemeId, 'owner' => ['name' => 'Test Owner', 'email' => 'bad-email', 'mobile' => '1', 'address' => '', 'pan_number' => 'NOTAPAN'],
            'pricing' => ['agreement_value' => '-1', 'tds_amount' => '0', 'gst_amount' => '0', 'other_charges' => '0', 'other_charges_gst' => '0', 'stamp_duty_percentage' => '101'],
        ]);
        $response->assertUnprocessable()->assertJsonValidationErrors(['owner.email', 'owner.mobile', 'owner.address', 'owner.pan_number', 'pricing.agreement_value', 'pricing.stamp_duty_percentage']);
        $this->assertDatabaseCount('bookings', 0);
    }

    private function authenticateSalesUser(): int
    {
        $user = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'sales')->value('id')]);
        $this->actingAs($user);

        return (int) DB::table('organizations')->value('id');
    }

    private function createBookingListRecord(int $organizationId, string $bookingNumber, string $projectName): int
    {
        $projectId = DB::table('projects')->insertGetId([
            'organization_id' => $organizationId,
            'name' => $projectName,
            'code' => str($bookingNumber)->slug(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $towerId = DB::table('towers')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'name' => 'Tower A',
            'code' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $unitId = DB::table('units')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'tower_id' => $towerId,
            'unit_number' => 'A-101',
            'status' => 'reserved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customerId = DB::table('customers')->insertGetId([
            'organization_id' => $organizationId,
            'first_name' => 'Mira',
            'last_name' => 'Shah',
            'phone' => '+91 9876543211',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('bookings')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'unit_id' => $unitId,
            'customer_id' => $customerId,
            'booking_number' => $bookingNumber,
            'booking_date' => now()->toDateString(),
            'booking_status' => 'confirmed',
            'agreement_value' => '125000.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array{scheduleId: int, demandId: int}
     */
    private function createScheduledDemand(int $organizationId, int $bookingId): array
    {
        $now = now();
        $scheduleId = DB::table('booking_payment_schedules')->insertGetId([
            'organization_id' => $organizationId,
            'booking_id' => $bookingId,
            'installment_number' => 1,
            'description' => 'First installment',
            'calculation_type' => 'fixed',
            'principal_amount' => '100.00',
            'total_amount' => '100.00',
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $demandId = DB::table('demands')->insertGetId([
            'organization_id' => $organizationId,
            'booking_id' => $bookingId,
            'booking_payment_schedule_id' => $scheduleId,
            'demand_number' => 'DEM-'.$bookingId,
            'demand_date' => $now->toDateString(),
            'due_date' => $now->toDateString(),
            'principal_amount' => '100.00',
            'total_amount' => '100.00',
            'status' => 'issued',
            'created_by' => auth()->id(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['scheduleId' => $scheduleId, 'demandId' => $demandId];
    }
}
