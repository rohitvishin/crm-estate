<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPaymentSchedule;
use App\Models\Customer;
use App\Models\PaymentScheme;
use App\Models\PaymentSchemeMilestone;
use App\Models\Project;
use App\Models\Tower;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentSchemeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_manager_can_create_search_and_render_a_scheme_with_ordered_milestones(): void
    {
        $user = $this->userWithPermissions(['payment-schemes.view', 'payment-schemes.manage']);
        $project = $this->createProject('Payment Scheme Project', 'PS-CREATE');
        $this->actingAs($user)->get(route('payment-schemes.index'))
            ->assertOk()
            ->assertSee('Payment Schemes')
            ->assertSee('Search schemes...')
            ->assertSee('Add New Scheme')
            ->assertSee('scheme-modal', false);

        $response = $this->post(route('payment-schemes.store'), [
            'name' => 'Construction Linked',
            'description' => 'Four stage installment plan.',
            'project_id' => $project->id,
            'milestones' => [
                ['name' => 'Booking', 'percentage' => '33.3333'],
                ['name' => 'Possession', 'percentage' => '66.6667'],
            ],
        ]);
        $response->assertRedirect(route('payment-schemes.index'))->assertSessionHas('success');

        $scheme = PaymentScheme::query()->where('name', 'Construction Linked')->firstOrFail();
        $this->assertSame(1, $scheme->version);
        $this->assertTrue($scheme->is_current);
        $this->assertDatabaseHas('payment_scheme_milestones', [
            'payment_scheme_id' => $scheme->id,
            'sequence_number' => 1,
            'name' => 'Booking',
            'percentage' => '33.3333',
        ]);
        $this->assertDatabaseHas('payment_scheme_milestones', [
            'payment_scheme_id' => $scheme->id,
            'sequence_number' => 2,
            'name' => 'Possession',
            'percentage' => '66.6667',
        ]);

        $this->get(route('payment-schemes.index', ['search' => 'Construction']))
            ->assertOk()->assertSee('Construction Linked')->assertDontSee('No payment schemes found');
    }

    public function test_editing_an_unused_scheme_updates_its_milestones_without_creating_a_version(): void
    {
        $user = $this->userWithPermissions(['payment-schemes.view', 'payment-schemes.manage']);
        $project = $this->createProject('Unused Scheme Project', 'PS-UNUSED');
        $scheme = $this->createScheme($project, 'Before Edit', [
            ['name' => 'First', 'percentage' => '50.0000'],
            ['name' => 'Second', 'percentage' => '50.0000'],
        ]);
        $this->actingAs($user)->get(route('payment-schemes.index'));

        $this->put(route('payment-schemes.update', $scheme), [
            'name' => 'After Edit',
            'description' => 'Updated terms.',
            'project_id' => $project->id,
            'milestones' => [
                ['name' => 'Deposit', 'percentage' => '25.0000'],
                ['name' => 'Completion', 'percentage' => '75.0000'],
            ],
        ])->assertRedirect(route('payment-schemes.index'));

        $scheme->refresh();
        $this->assertSame('After Edit', $scheme->name);
        $this->assertSame(1, $scheme->version);
        $this->assertTrue($scheme->is_current);
        $this->assertSame(['Deposit', 'Completion'], $scheme->milestones->pluck('name')->all());
    }

    public function test_editing_a_scheme_used_by_a_booking_creates_a_new_version_and_preserves_its_schedule(): void
    {
        $user = $this->userWithPermissions(['payment-schemes.view', 'payment-schemes.manage']);
        $project = $this->createProject('Versioned Scheme Project', 'PS-VERSION');
        $tower = Tower::query()->create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'name' => 'Tower A',
            'code' => 'A',
        ]);
        $unit = Unit::query()->create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'status' => 'reserved',
        ]);
        $customer = Customer::query()->create([
            'organization_id' => $project->organization_id,
            'first_name' => 'Test',
            'phone' => '9876543210',
        ]);
        $scheme = $this->createScheme($project, 'Versioned Plan', [
            ['name' => 'Original booking slab', 'percentage' => '100.0000'],
        ]);
        $scheme->update(['is_default' => true]);
        $project->update(['default_payment_scheme_id' => $scheme->id]);
        $booking = Booking::query()->create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'unit_id' => $unit->id,
            'customer_id' => $customer->id,
            'payment_scheme_id' => $scheme->id,
            'booking_number' => 'BK-VERSION-1',
            'booking_date' => today(),
            'booking_status' => 'confirmed',
            'base_price' => '100000.00',
            'agreement_value' => '100000.00',
        ]);
        $oldMilestone = $scheme->milestones()->firstOrFail();
        $schedule = BookingPaymentSchedule::query()->create([
            'organization_id' => $project->organization_id,
            'booking_id' => $booking->id,
            'payment_scheme_milestone_id' => $oldMilestone->id,
            'installment_number' => 1,
            'description' => 'Original booking slab',
            'calculation_type' => 'percentage',
            'percentage' => '100.0000',
            'principal_amount' => '100000.00',
            'tax_amount' => '0.00',
            'total_amount' => '100000.00',
            'status' => 'pending',
        ]);
        $this->actingAs($user)->get(route('payment-schemes.index'));

        $this->put(route('payment-schemes.update', $scheme), [
            'name' => 'Versioned Plan',
            'description' => 'New milestone terms.',
            'project_id' => $project->id,
            'milestones' => [
                ['name' => 'New booking slab', 'percentage' => '40.0000'],
                ['name' => 'New completion slab', 'percentage' => '60.0000'],
            ],
        ])->assertRedirect(route('payment-schemes.index'))->assertSessionHas('success');

        $currentScheme = PaymentScheme::query()->where('name', 'Versioned Plan')->where('is_current', true)->firstOrFail();
        $this->assertNotSame($scheme->id, $currentScheme->id);
        $this->assertSame(2, $currentScheme->version);
        $this->assertTrue($currentScheme->is_default);
        $this->assertFalse($scheme->fresh()->is_current);
        $this->assertSame($currentScheme->id, $project->fresh()->default_payment_scheme_id);
        $this->assertDatabaseHas('payment_scheme_milestones', [
            'id' => $oldMilestone->id,
            'name' => 'Original booking slab',
            'percentage' => '100.0000',
        ]);
        $this->assertDatabaseHas('booking_payment_schedules', [
            'id' => $schedule->id,
            'payment_scheme_milestone_id' => $oldMilestone->id,
            'description' => 'Original booking slab',
            'percentage' => '100.0000',
            'principal_amount' => '100000.00',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_scheme_id' => $scheme->id,
        ]);
    }

    #[DataProvider('invalidSchemeMilestones')]
    public function test_invalid_percentage_schemes_are_rejected_without_writing(
        array $milestones,
        string $expectedError,
    ): void {
        $user = $this->userWithPermissions(['payment-schemes.view', 'payment-schemes.manage']);
        $project = $this->createProject('Invalid Scheme Project', 'PS-INVALID');
        $this->actingAs($user)->get(route('payment-schemes.index'));

        $this->from(route('payment-schemes.index'))->post(route('payment-schemes.store'), [
            'name' => 'Invalid Scheme',
            'project_id' => $project->id,
            'milestones' => $milestones,
        ])->assertSessionHasErrors($expectedError);

        $this->assertDatabaseMissing('payment_schemes', ['name' => 'Invalid Scheme']);
    }

    public static function invalidSchemeMilestones(): array
    {
        return [
            'negative percentage' => [[
                ['name' => 'Deposit', 'percentage' => '-5'],
                ['name' => 'Completion', 'percentage' => '105'],
            ], 'milestones.0.percentage'],
            'empty milestone name' => [[
                ['name' => '', 'percentage' => '100'],
            ], 'milestones.0.name'],
            'total below 100 percent' => [[
                ['name' => 'Deposit', 'percentage' => '95'],
            ], 'milestones'],
            'total above 100 percent' => [[
                ['name' => 'Deposit', 'percentage' => '100'],
                ['name' => 'Completion', 'percentage' => '5'],
            ], 'milestones'],
        ];
    }

    public function test_only_managers_can_modify_schemes_and_default_selection_is_unique_per_scope(): void
    {
        $viewer = $this->userWithPermissions(['payment-schemes.view']);
        $project = $this->createProject('Default Scheme Project', 'PS-DEFAULT');
        $first = $this->createScheme($project, 'Default One', [['name' => 'Full', 'percentage' => '100']]);
        $second = $this->createScheme($project, 'Default Two', [['name' => 'Full', 'percentage' => '100']]);
        $this->actingAs($viewer)->get(route('payment-schemes.index'))->assertOk();

        $this->post(route('payment-schemes.store'), [
            'name' => 'Forbidden Scheme',
            'project_id' => $project->id,
            'milestones' => [['name' => 'Full', 'percentage' => '100']],
        ])->assertForbidden();

        $manager = $this->userWithPermissions(['payment-schemes.view', 'payment-schemes.manage']);
        $this->actingAs($manager)->get(route('payment-schemes.index'));
        $this->patch(route('payment-schemes.default', $first))->assertRedirect();
        $this->patch(route('payment-schemes.default', $second))->assertRedirect();

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame($second->id, $project->fresh()->default_payment_scheme_id);

        $this->patch(route('payment-schemes.status', $second), ['is_active' => '0'])->assertRedirect();
        $this->assertFalse($second->fresh()->is_active);
        $this->assertFalse($second->fresh()->is_default);
        $this->assertNull($project->fresh()->default_payment_scheme_id);
    }

    public function test_booking_unit_api_returns_only_compatible_current_schemes_and_the_project_default(): void
    {
        $user = $this->userWithPermissions(['inventory.view']);
        $project = $this->createProject('Booking Scheme Project', 'PS-BOOKING');
        $otherProject = $this->createProject('Other Scheme Project', 'PS-OTHER');
        $tower = Tower::query()->create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'name' => 'Tower A',
            'code' => 'A',
        ]);
        $unit = Unit::query()->create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'status' => 'available',
        ]);
        $global = $this->createScheme(null, 'Global Scheme', [['name' => 'Full', 'percentage' => '100']]);
        $projectScheme = $this->createScheme($project, 'Project Scheme', [['name' => 'Full', 'percentage' => '100']]);
        $this->createScheme($otherProject, 'Other Project Scheme', [['name' => 'Full', 'percentage' => '100']]);
        $project->update(['default_payment_scheme_id' => $projectScheme->id]);

        $response = $this->actingAs($user)->getJson('/api/units/'.$unit->id);

        $response->assertOk()
            ->assertJsonPath('default_payment_scheme_id', $projectScheme->id)
            ->assertJsonCount(2, 'payment_schemes')
            ->assertJsonFragment(['id' => $global->id, 'name' => 'Global Scheme'])
            ->assertJsonFragment(['id' => $projectScheme->id, 'name' => 'Project Scheme']);
    }

    public function test_scheme_list_search_and_pagination_are_scoped_to_the_current_project(): void
    {
        $user = $this->userWithPermissions(['payment-schemes.view', 'payment-schemes.manage']);
        $project = $this->createProject('Paged Scheme Project', 'PS-PAGE');
        for ($index = 1; $index <= 16; $index++) {
            $this->createScheme($project, "Scheme {$index}", [['name' => 'Full', 'percentage' => '100']]);
        }
        $otherProject = $this->createProject('Other Scheme Scope', 'PS-OTHER-SCOPE');
        $this->createScheme($otherProject, 'Other Project Scheme', [['name' => 'Full', 'percentage' => '100']]);
        $this->actingAs($user)->from(route('payment-schemes.index'))->post(route('projects.switch'), [
            'project_id' => $project->id,
        ])->assertRedirect(route('payment-schemes.index'));

        $response = $this->get(route('payment-schemes.index', [
            'sort' => 'name', 'direction' => 'asc', 'page' => 2,
        ]));
        $response->assertOk()->assertSee('Scheme 9')->assertDontSee('Other Project Scheme');
        $this->assertSame(16, $response->viewData('schemes')->total());
    }

    private function createProject(string $name, string $code): Project
    {
        return Project::query()->create([
            'organization_id' => DB::table('organizations')->value('id'),
            'name' => $name,
            'code' => $code,
            'status' => 'active',
        ]);
    }

    private function createScheme(?Project $project, string $name, array $milestones): PaymentScheme
    {
        $scheme = PaymentScheme::query()->create([
            'organization_id' => DB::table('organizations')->value('id'),
            'project_id' => $project?->id,
            'name' => $name,
            'scheme_type' => 'percentage',
            'is_active' => true,
            'is_current' => true,
            'version' => 1,
        ]);

        foreach ($milestones as $index => $milestone) {
            PaymentSchemeMilestone::query()->create([
                'organization_id' => $scheme->organization_id,
                'payment_scheme_id' => $scheme->id,
                'name' => $milestone['name'],
                'sequence_number' => $index + 1,
                'calculation_type' => 'percentage',
                'percentage' => $milestone['percentage'],
                'tax_rate' => 0,
            ]);
        }

        return $scheme;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Scheme test role',
            'slug' => 'scheme-test-'.bin2hex(random_bytes(5)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permissions as $permission) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => DB::table('permissions')->where('slug', $permission)->value('id'),
            ]);
        }

        return User::factory()->create(['status' => 'active', 'role_id' => $roleId]);
    }
}
