<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BookingPricingService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
            ->assertSee('href="'.route('bookings.show', $bookingId).'"', false)
            ->assertSee('href="'.route('bookings.index').'"', false)
            ->assertSee('<a class="btn btn-primary" href="'.route('bookings.create').'">＋ New Booking</a>', false);
    }

    public function test_booking_success_message_is_rendered_on_the_booking_form(): void
    {
        $sales = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'sales')->value('id')]);

        $this->actingAs($sales)->get(route('bookings.create', ['created' => 'BK-2026-001']))
            ->assertOk()
            ->assertSee('const showBookingAlert = message => window.alert(message);', false)
            ->assertSee('showBookingAlert("Booking BK-2026-001 was saved successfully.");', false);
    }

    public function test_pan_format_is_not_misrepresented_as_official_verification(): void
    {
        $user = User::factory()->create(['status' => 'active', 'role_id' => DB::table('roles')->where('slug', 'sales')->value('id')]);

        $this->actingAs($user)->postJson('/api/customers/verify-pan', ['pan' => 'ABCDE1234F'])
            ->assertStatus(501)->assertJsonPath('status', 'unavailable');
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

    public function test_booking_persists_applicants_pending_payment_and_scheme_schedule_and_locks_unit(): void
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
            'display_agreement_value' => '110330.01', 'tds_amount' => '1000.00', 'is_registered' => 1,
        ]);
        $this->get(route('bookings.show', $bookingId))
            ->assertOk()
            ->assertSee('As agreed')
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertSee('class="nav-link active" href="'.route('bookings.index').'"', false);
        $this->assertDatabaseCount('booking_applicants', 2);
        $this->assertDatabaseCount('booking_initial_payments', 2);
        $this->assertDatabaseHas('booking_initial_payments', ['booking_id' => $bookingId, 'status' => 'pending']);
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
}
