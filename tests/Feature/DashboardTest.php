<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_dashboard_overview_aggregates_walk_ins_confirmed_bookings_and_active_inventory(): void
    {
        $this->travelTo('2026-11-07 12:00:00');
        $user = $this->userWithPermissions(['dashboard.view', 'walk-ins.view', 'inventory.view']);
        $organizationId = $this->organizationId();
        $projectId = $this->createProject($organizationId, 'Harbour Heights', 'HARBOUR', 'active');
        $inactiveProjectId = $this->createProject($organizationId, 'Old Harbour', 'OLD', 'inactive');
        $towerId = $this->createTower($organizationId, $projectId, 'Wing A');
        $unitTypeId = $this->createUnitType($organizationId, $projectId, '2 BHK');
        $soldUnitId = $this->createUnit($organizationId, $projectId, $towerId, $unitTypeId, 'A-101', 'booked');
        $cancelledUnitId = $this->createUnit($organizationId, $projectId, $towerId, $unitTypeId, 'A-102', 'booked');
        $reservedUnitId = $this->createUnit($organizationId, $projectId, $towerId, $unitTypeId, 'A-103', 'reserved');
        $inactiveTowerId = $this->createTower($organizationId, $inactiveProjectId, 'Old Wing');
        $this->createUnit($organizationId, $inactiveProjectId, $inactiveTowerId, null, 'O-101', 'booked');
        $bookedCustomerId = $this->createCustomer($organizationId, 'Booked Customer');
        $cancelledCustomerId = $this->createCustomer($organizationId, 'Cancelled Customer');
        $this->createBooking($organizationId, $projectId, $soldUnitId, $bookedCustomerId, 'confirmed', 'BK-1');
        $this->createBooking($organizationId, $projectId, $soldUnitId, $bookedCustomerId, 'active', 'BK-2');
        $this->createBooking($organizationId, $projectId, $cancelledUnitId, $cancelledCustomerId, 'cancelled', 'BK-3', '2026-11-05 10:00:00');
        $convertedLead = $this->createWalkIn(
            $organizationId,
            $projectId,
            $user->id,
            'Converted Prospect',
            $bookedCustomerId,
            '2026-11-02 09:00:00',
            '2026-11-04 10:00:00',
        );
        $latestLead = $this->createWalkIn(
            $organizationId,
            $projectId,
            $user->id,
            'Latest Prospect',
            null,
            '2026-11-06 15:00:00',
        );
        $this->createWalkIn(
            $organizationId,
            $projectId,
            $user->id,
            'Previous Month Prospect',
            null,
            '2026-10-31 23:59:59',
        );
        DB::table('leads')->where('id', $convertedLead)->update(['status' => 'converted']);

        $response = $this->actingAs($user)->getJson(route('api.dashboard.overview', ['period' => 'this_week']));

        $response->assertOk()
            ->assertJsonPath('data.month', 'November 2026')
            ->assertJsonPath('data.conversion.total_walk_ins', 2)
            ->assertJsonPath('data.conversion.converted_walk_ins', 1)
            ->assertJsonPath('data.conversion.pending_walk_ins', 1)
            ->assertJsonPath('data.conversion.conversion_rate', 50)
            ->assertJsonPath('data.walk_ins.total', 2)
            ->assertJsonPath('data.units.total', 3)
            ->assertJsonPath('data.units.sold', 1)
            ->assertJsonPath('data.units.available', 2)
            ->assertJsonPath('data.units.groups.0.project_name', 'Harbour Heights')
            ->assertJsonPath('data.units.groups.0.units_sold', 1)
            ->assertJsonPath('data.recent_leads.0.name', 'Latest Prospect')
            ->assertJsonPath('data.recent_leads.1.name', 'Converted Prospect')
            ->assertJsonPath('data.recent_leads.0.url', route('walk-ins.show', $latestLead));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Conversion Analytics')
            ->assertSee('Monthly Walk-ins to Booking Conversion')
            ->assertSee('This Week Walk-ins')
            ->assertSee('Units Sold')
            ->assertSee('Leads');

        $this->getJson(route('api.dashboard.conversion-breakdown', [
            'month' => 11,
            'year' => 2026,
            'project_id' => $projectId,
            'assigned_to' => $user->id,
        ]))->assertOk()
            ->assertJsonPath('data.total_walk_ins', 2)
            ->assertJsonPath('data.project_conversion.0.name', 'Harbour Heights')
            ->assertJsonPath('data.project_conversion.0.converted_walk_ins', 1)
            ->assertJsonPath('data.salesperson_conversion.0.converted_walk_ins', 1);

        $this->getJson(route('api.dashboard.unit-breakdown', [
            'project_id' => $projectId,
            'tower_id' => $towerId,
        ]))->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.sold', 1)
            ->assertJsonPath('data.groups.0.available_units', 2);
    }

    public function test_walk_in_period_supports_custom_dates_and_project_and_salesperson_filters(): void
    {
        $this->travelTo('2026-11-07 12:00:00');
        $user = $this->userWithPermissions(['dashboard.view', 'walk-ins.view']);
        $organizationId = $this->organizationId();
        $projectId = $this->createProject($organizationId, 'Harbour Heights', 'HARBOUR', 'active');
        $otherProjectId = $this->createProject($organizationId, 'Garden Homes', 'GARDEN', 'active');
        $otherSalesperson = $this->userWithPermissions([]);

        $this->createWalkIn($organizationId, $projectId, $user->id, 'Inside Range', null, '2026-11-04 12:00:00');
        $this->createWalkIn($organizationId, $projectId, $user->id, 'Before Range', null, '2026-11-02 23:59:59');
        $this->createWalkIn($organizationId, $projectId, $otherSalesperson->id, 'Other Salesperson', null, '2026-11-04 13:00:00');
        $this->createWalkIn($organizationId, $otherProjectId, $user->id, 'Other Project', null, '2026-11-04 14:00:00');
        $this->createWalkIn($organizationId, $projectId, $user->id, 'Last Week', null, '2026-11-01 12:00:00');

        $this->actingAs($user)->getJson(route('api.dashboard.walk-ins', [
            'period' => 'custom',
            'start_date' => '2026-11-03',
            'end_date' => '2026-11-05',
            'project_id' => $projectId,
            'assigned_to' => $user->id,
        ]))->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.period.from', '2026-11-03')
            ->assertJsonPath('data.period.to', '2026-11-05');

        $this->getJson(route('api.dashboard.walk-ins', [
            'period' => 'custom',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'end_date']);

        $this->getJson(route('api.dashboard.walk-ins', [
            'period' => 'custom',
            'start_date' => '2026-11-06',
            'end_date' => '2026-11-05',
            'project_id' => $projectId,
            'assigned_to' => $user->id,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);
    }

    public function test_dashboard_endpoints_require_authentication_and_feature_permissions(): void
    {
        $this->getJson(route('api.dashboard.overview'))->assertUnauthorized();

        $dashboardUser = $this->userWithPermissions(['dashboard.view']);
        $this->actingAs($dashboardUser)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('id="conversionDialog"', false)
            ->assertDontSee('id="unitDialog"', false);
        $this->getJson(route('api.dashboard.unit-breakdown'))->assertForbidden();
        $this->getJson(route('api.dashboard.conversion-breakdown', ['month' => 11, 'year' => 2026]))->assertForbidden();

        $inventoryViewer = $this->userWithPermissions(['dashboard.view', 'inventory.view']);
        $this->actingAs($inventoryViewer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="unitDialog"', false)
            ->assertDontSee('id="conversionDialog"', false);

        $walkInViewer = $this->userWithPermissions(['dashboard.view', 'walk-ins.view']);
        $this->actingAs($walkInViewer)->getJson(route('api.dashboard.monthly-conversions', [
            'month' => 1,
            'year' => 1900,
        ]))->assertOk()
            ->assertJsonPath('data.total_walk_ins', 0)
            ->assertJsonPath('data.converted_walk_ins', 0)
            ->assertJsonPath('data.conversion_rate', 0);

        $userWithoutDashboardPermission = $this->userWithPermissions(['walk-ins.view']);
        $this->actingAs($userWithoutDashboardPermission)->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_rejects_project_filters_outside_the_single_organization(): void
    {
        $user = $this->userWithPermissions(['dashboard.view', 'walk-ins.view']);
        $otherOrganizationId = DB::table('organizations')->insertGetId([
            'name' => 'Other Organization',
            'slug' => 'other-dashboard-organization',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherProjectId = $this->createProject($otherOrganizationId, 'Private Project', 'PRIVATE', 'active');

        $this->actingAs($user)->getJson(route('api.dashboard.overview', ['project_id' => $otherProjectId]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['project_id']);
    }

    private function organizationId(): int
    {
        return (int) DB::table('organizations')->where('status', 'active')->orderBy('id')->value('id');
    }

    private function createProject(int $organizationId, string $name, string $code, string $status): int
    {
        return (int) DB::table('projects')->insertGetId([
            'organization_id' => $organizationId,
            'name' => $name,
            'code' => $code,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTower(int $organizationId, int $projectId, string $name): int
    {
        return (int) DB::table('towers')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUnitType(int $organizationId, int $projectId, string $name): int
    {
        return (int) DB::table('unit_types')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'name' => $name,
            'configuration' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUnit(
        int $organizationId,
        int $projectId,
        int $towerId,
        ?int $unitTypeId,
        string $number,
        string $status,
    ): int {
        return (int) DB::table('units')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'tower_id' => $towerId,
            'unit_type_id' => $unitTypeId,
            'unit_number' => $number,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCustomer(int $organizationId, string $name): int
    {
        return (int) DB::table('customers')->insertGetId([
            'organization_id' => $organizationId,
            'first_name' => $name,
            'phone' => '9999999999',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createBooking(
        int $organizationId,
        int $projectId,
        int $unitId,
        int $customerId,
        string $status,
        string $bookingNumber,
        ?string $cancelledAt = null,
    ): void {
        DB::table('bookings')->insert([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'unit_id' => $unitId,
            'customer_id' => $customerId,
            'booking_number' => $bookingNumber,
            'booking_date' => '2026-11-04',
            'booking_status' => $status,
            'cancelled_at' => $cancelledAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createWalkIn(
        int $organizationId,
        int $projectId,
        int $salespersonId,
        string $name,
        ?int $customerId,
        string $createdAt,
        ?string $convertedAt = null,
    ): int {
        return (int) DB::table('leads')->insertGetId([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'customer_id' => $customerId,
            'assigned_to' => $salespersonId,
            'name' => $name,
            'phone' => '9999999999',
            'status' => $convertedAt ? 'converted' : 'new',
            'is_walk_in' => true,
            'converted_at' => $convertedAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Dashboard Test Role',
            'slug' => 'dashboard-test-'.bin2hex(random_bytes(5)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permissions as $permission) {
            $permissionId = DB::table('permissions')->where('slug', $permission)->value('id');
            $this->assertNotNull($permissionId, "Permission {$permission} must be seeded.");
            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }

        return User::factory()->create(['status' => 'active', 'role_id' => $roleId]);
    }
}
