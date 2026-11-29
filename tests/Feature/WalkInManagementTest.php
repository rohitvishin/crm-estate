<?php

namespace Tests\Feature;

use App\Models\ChannelPartner;
use App\Models\Customer;
use App\Models\LeadSource;
use App\Models\Project;
use App\Models\User;
use App\Models\WalkIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WalkInManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_salesperson_can_create_view_edit_and_soft_delete_a_walk_in(): void
    {
        $user = $this->userWithPermissions([
            'walk-ins.view', 'walk-ins.create', 'walk-ins.edit', 'walk-ins.delete',
        ]);
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $payload = $this->validPayload($user, $project, $source);

        $this->actingAs($user)->get(route('walk-ins.create'))->assertOk();
        $response = $this->post(route('walk-ins.store'), $payload);
        $walkIn = WalkIn::query()->firstOrFail();

        $response->assertRedirect(route('walk-ins.show', $walkIn));
        $this->assertSame('WI-'.str_pad((string) $walkIn->id, 6, '0', STR_PAD_LEFT), $walkIn->serial_number);
        $this->assertDatabaseHas('leads', [
            'id' => $walkIn->id,
            'organization_id' => $this->organizationId(),
            'is_walk_in' => true,
            'name' => 'Aarav Mehta',
            'normalized_phone' => '919876543210',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'walk_in',
            'entity_id' => $walkIn->id,
            'action' => 'walk_in.created',
        ]);

        $this->get(route('walk-ins.show', $walkIn))
            ->assertOk()
            ->assertSee($walkIn->serial_number)
            ->assertSee('Aarav Mehta')
            ->assertSee('Visit Details')
            ->assertSee('Channel Partner Details');
        $this->get(route('walk-ins.edit', $walkIn))->assertOk()->assertSee('Save Changes');

        $createdAt = $walkIn->created_at;
        $updatedPayload = $this->validPayload($user, $project, $source, [
            'name' => 'Aarav Mehta Updated',
            'email' => 'aarav.updated@example.test',
            'phone' => '+91 9876543211',
        ]);
        unset($updatedPayload['submission_token']);

        $this->put(route('walk-ins.update', $walkIn), $updatedPayload)
            ->assertRedirect(route('walk-ins.show', $walkIn));
        $walkIn->refresh();
        $this->assertSame($createdAt->toDateTimeString(), $walkIn->created_at->toDateTimeString());
        $this->assertSame($user->id, $walkIn->updated_by);
        $this->assertSame('Aarav Mehta Updated', $walkIn->name);

        $this->delete(route('walk-ins.destroy', $walkIn))->assertRedirect(route('walk-ins.index'));
        $this->assertSoftDeleted($walkIn);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'walk_in',
            'entity_id' => $walkIn->id,
            'action' => 'walk_in.deleted',
        ]);
    }

    public function test_walk_in_api_supports_crud_and_filtered_pagination(): void
    {
        $user = $this->userWithPermissions([
            'walk-ins.view', 'walk-ins.create', 'walk-ins.edit', 'walk-ins.delete',
        ]);
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $payload = $this->validPayload($user, $project, $source);

        $created = $this->actingAs($user)->postJson(route('api.walk-ins.store'), $payload);
        $created->assertCreated()->assertJsonPath('data.name', 'Aarav Mehta');
        $walkInId = $created->json('data.id');

        $this->postJson(route('api.walk-ins.store'), $this->validPayload($user, $project, $source, [
            'name' => 'Kabir Shah',
            'email' => 'kabir@example.test',
            'phone' => '9876543212',
        ]))->assertCreated();

        $this->getJson(route('api.walk-ins.index', ['search' => 'Harbour', 'per_page' => 10]))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.project.name', 'Harbour Heights');

        $updatedPayload = $this->validPayload($user, $project, $source, ['name' => 'Aarav Updated']);
        unset($updatedPayload['submission_token']);
        $this->putJson(route('api.walk-ins.update', $walkInId), $updatedPayload)
            ->assertOk()
            ->assertJsonPath('data.name', 'Aarav Updated');
        $this->getJson(route('api.walk-ins.show', $walkInId))
            ->assertOk()
            ->assertJsonPath('data.serial_number', 'WI-'.str_pad((string) $walkInId, 6, '0', STR_PAD_LEFT));

        $this->deleteJson(route('api.walk-ins.destroy', $walkInId))->assertNoContent();
        $this->assertSoftDeleted(WalkIn::withTrashed()->findOrFail($walkInId));
    }

    public function test_required_fields_and_contact_formats_are_validated(): void
    {
        $user = $this->userWithPermissions(['walk-ins.view', 'walk-ins.create']);

        $this->actingAs($user)->from(route('walk-ins.create'))->post(route('walk-ins.store'), [
            'submission_token' => (string) Str::uuid(),
            'email' => 'not-an-email',
            'phone' => 'not-a-phone',
        ])->assertSessionHasErrors([
            'name', 'visit_date', 'enquired_at', 'email', 'phone', 'residential_address',
            'location_preferred', 'interested_in', 'budget', 'lead_source_id', 'project_id',
            'reason_for_purchase', 'assigned_to',
        ]);

        $this->post('/api/walk-ins', [
            'submission_token' => (string) Str::uuid(),
            'email' => 'not-an-email',
            'phone' => 'not-a-phone',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_duplicate_prospects_require_authorized_confirmation(): void
    {
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $creator = $this->userWithPermissions(['walk-ins.view', 'walk-ins.create']);
        $this->actingAs($creator)->post(route('walk-ins.store'), $this->validPayload($creator, $project, $source))
            ->assertRedirect();

        $unauthorized = $this->userWithPermissions(['walk-ins.view', 'walk-ins.create']);
        $duplicatePayload = $this->validPayload($unauthorized, $project, $source, [
            'email' => 'different@example.test',
            'submission_token' => (string) Str::uuid(),
            'allow_duplicate' => '1',
        ]);
        $this->actingAs($unauthorized)->from(route('walk-ins.create'))
            ->post(route('walk-ins.store'), $duplicatePayload)
            ->assertSessionHasErrors(['allow_duplicate']);
        $this->assertDatabaseCount('leads', 1);

        $authorized = $this->userWithPermissions([
            'walk-ins.view', 'walk-ins.create', 'walk-ins.duplicates.override',
        ]);
        $duplicatePayload['submission_token'] = (string) Str::uuid();
        $duplicatePayload['allow_duplicate'] = '1';
        $duplicatePayload['phone'] = '919876543210';
        $this->actingAs($authorized)->post(route('walk-ins.store'), $duplicatePayload)->assertRedirect();
        $this->assertDatabaseCount('leads', 2);
    }

    public function test_listing_filters_by_project_assignee_source_visit_date_and_budget(): void
    {
        $firstAssignee = $this->userWithPermissions([]);
        $secondAssignee = $this->userWithPermissions([]);
        $firstAssignee->update(['name' => 'Zoe Sales']);
        $secondAssignee->update(['name' => 'Aarav Sales']);
        $viewer = $this->userWithPermissions(['walk-ins.view', 'walk-ins.create']);
        $firstProject = $this->createProject('Harbour Heights', 'HARBOUR');
        $secondProject = $this->createProject('Garden Homes', 'GARDEN');
        $firstSource = LeadSource::query()->firstOrFail();
        $secondSource = LeadSource::query()->create([
            'organization_id' => $this->organizationId(),
            'name' => 'Partner Referral',
            'status' => 'active',
        ]);
        $this->actingAs($viewer)->post(route('walk-ins.store'), $this->validPayload($firstAssignee, $firstProject, $firstSource, [
            'name' => 'Zoe First',
            'email' => 'zoe@example.test',
            'phone' => '9876543213',
            'visit_date' => '2026-11-01',
            'budget' => '1_to_2_crore',
        ]))->assertRedirect();
        $this->post(route('walk-ins.store'), $this->validPayload($secondAssignee, $secondProject, $secondSource, [
            'name' => 'Aarav Second',
            'email' => 'aarav.second@example.test',
            'phone' => '9876543214',
            'visit_date' => '2026-11-05',
            'budget' => 'over_5_crore',
        ]))->assertRedirect();

        $this->getJson(route('api.walk-ins.index', [
            'project_id' => $firstProject->id,
            'assigned_to' => $firstAssignee->id,
            'lead_source_id' => $firstSource->id,
            'visit_from' => '2026-11-01',
            'visit_to' => '2026-11-03',
            'budget' => '1_to_2_crore',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Zoe First');

        $this->getJson(route('api.walk-ins.index', ['search' => 'aarav.second@example.test']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->getJson(route('api.walk-ins.index', ['search' => '9876543214']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->getJson(route('api.walk-ins.index', ['sort' => 'name', 'direction' => 'asc']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Aarav Second')
            ->assertJsonPath('data.1.name', 'Zoe First');
        $this->getJson(route('api.walk-ins.index', ['sort' => 'project', 'direction' => 'asc']))
            ->assertOk()
            ->assertJsonPath('data.0.project.name', 'Garden Homes');
        $this->getJson(route('api.walk-ins.index', ['sort' => 'assigned', 'direction' => 'asc']))
            ->assertOk()
            ->assertJsonPath('data.0.assigned_salesperson.name', 'Aarav Sales');
    }

    public function test_replayed_create_submission_returns_the_original_walk_in(): void
    {
        $user = $this->userWithPermissions(['walk-ins.create', 'walk-ins.view']);
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $payload = $this->validPayload($user, $project, $source);

        $firstResponse = $this->actingAs($user)->post(route('walk-ins.store'), $payload);
        $walkIn = WalkIn::query()->firstOrFail();
        $firstResponse->assertRedirect(route('walk-ins.show', $walkIn));

        $this->post(route('walk-ins.store'), $payload)
            ->assertRedirect(route('walk-ins.show', $walkIn))
            ->assertSessionHas('success', 'This Walk-In prospect was already saved.');
        $this->assertDatabaseCount('leads', 1);
    }

    public function test_channel_partner_master_details_are_reused_and_new_partners_can_be_saved(): void
    {
        $user = $this->userWithPermissions(['walk-ins.create', 'walk-ins.view']);
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $organizationId = $this->organizationId();
        $partner = ChannelPartner::query()->create([
            'organization_id' => $organizationId,
            'agent_name' => 'Nisha Broker',
            'firm_name' => 'Nisha Realty',
            'contact_number' => '9876500000',
            'email' => 'nisha@example.test',
            'address' => '12 Market Road',
            'broker_rera_number' => 'RERA-123',
        ]);

        $this->actingAs($user)->post(route('walk-ins.store'), $this->validPayload($user, $project, $source, [
            'channel_partner_id' => $partner->id,
            'channel_partner_agent_name' => 'Untrusted Name',
        ]))->assertRedirect();
        $walkIn = WalkIn::query()->firstOrFail();
        $this->assertSame($partner->id, $walkIn->channel_partner_id);
        $this->assertSame('Nisha Broker', $walkIn->channel_partner_agent_name);
        $this->assertSame('RERA-123', $walkIn->channel_partner_rera_number);

        $this->post(route('walk-ins.store'), $this->validPayload($user, $project, $source, [
            'name' => 'Kavya Rao',
            'email' => 'kavya@example.test',
            'phone' => '9876543212',
            'submission_token' => (string) Str::uuid(),
            'channel_partner_agent_name' => 'Kavya Agent',
            'channel_partner_firm_name' => 'Kavya Realty',
            'channel_partner_contact_number' => '9876500001',
            'channel_partner_email' => 'agent@example.test',
            'channel_partner_address' => '4 Lake Road',
            'channel_partner_rera_number' => 'RERA-456',
            'save_channel_partner' => '1',
        ]))->assertRedirect();
        $savedWalkIn = WalkIn::query()->where('name', 'Kavya Rao')->firstOrFail();
        $this->assertDatabaseHas('channel_partners', [
            'id' => $savedWalkIn->channel_partner_id,
            'agent_name' => 'Kavya Agent',
            'broker_rera_number' => 'RERA-456',
        ]);
    }

    public function test_conversion_reuses_a_matching_customer_and_preserves_walk_in_history(): void
    {
        $user = $this->userWithPermissions(['walk-ins.view', 'walk-ins.create', 'walk-ins.convert']);
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $payload = $this->validPayload($user, $project, $source);
        $customer = Customer::query()->create([
            'organization_id' => $this->organizationId(),
            'first_name' => 'Existing',
            'last_name' => 'Customer',
            'email' => 'aarav@example.test',
            'phone' => '9876501234',
        ]);
        $this->actingAs($user)->post(route('walk-ins.store'), $payload)->assertRedirect();
        $walkIn = WalkIn::query()->firstOrFail();

        $this->post(route('walk-ins.convert', $walkIn))->assertRedirect(route('walk-ins.show', $walkIn));
        $walkIn->refresh();
        $this->assertSame($customer->id, $walkIn->customer_id);
        $this->assertSame('converted', $walkIn->status);
        $this->assertSame($user->id, $walkIn->converted_by);
        $this->assertNotNull($walkIn->converted_at);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'walk_in',
            'entity_id' => $walkIn->id,
            'action' => 'walk_in.converted',
        ]);

        $this->post(route('walk-ins.convert', $walkIn))->assertRedirect(route('walk-ins.show', $walkIn));
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('leads', 1);
    }

    public function test_walk_in_export_downloads_filtered_records_for_the_selected_date_range(): void
    {
        $user = $this->userWithPermissions(['walk-ins.view', 'walk-ins.create']);
        $project = $this->createProject('Harbour Heights', 'HARBOUR');
        $source = LeadSource::query()->firstOrFail();
        $otherOrganizationId = DB::table('organizations')->insertGetId([
            'name' => 'Other Organization',
            'slug' => 'other-organization',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($user);

        foreach ([
            ['Before Range', '2026-10-31'],
            ['Range Start', '2026-11-01'],
            ['=HYPERLINK("https://example.test","Click")', '2026-11-02'],
            ['Range End', '2026-11-03'],
            ['After Range', '2026-11-04'],
            ['Other Organization', '2026-11-02'],
        ] as $index => [$name, $visitDate]) {
            $this->post(route('walk-ins.store'), $this->validPayload($user, $project, $source, [
                'name' => $name,
                'email' => "walk-in-{$index}@example.test",
                'phone' => '9876543'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'visit_date' => $visitDate,
                'submission_token' => (string) Str::uuid(),
            ]))->assertRedirect();
        }

        WalkIn::query()->where('name', 'Other Organization')->firstOrFail()
            ->forceFill(['organization_id' => $otherOrganizationId])
            ->save();

        $this->get(route('walk-ins.index', [
            'visit_from' => '2026-11-01',
            'visit_to' => '2026-11-03',
        ]))->assertOk()
            ->assertSee('formaction="'.route('walk-ins.export').'"', false)
            ->assertDontSee('Rows per page')
            ->assertDontSee('Discovery source');

        $response = $this->get(route('walk-ins.export', [
            'visit_from' => '2026-11-01',
            'visit_to' => '2026-11-03',
        ]));
        $response->assertDownload('walk-ins.csv')->assertStreamed();

        $rows = array_map('str_getcsv', explode("\n", trim($response->streamedContent())));
        $this->assertSame('Prospect Name', $rows[0][1]);
        $this->assertSame([
            'Range End',
            "'=HYPERLINK(\"https://example.test\",\"Click\")",
            'Range Start',
        ], array_column(array_slice($rows, 1), 1));
    }

    public function test_walk_in_export_rejects_a_date_range_with_end_before_start(): void
    {
        $user = $this->userWithPermissions(['walk-ins.view']);

        $this->actingAs($user)->from(route('walk-ins.index'))->get(route('walk-ins.export', [
            'visit_from' => '2026-11-03',
            'visit_to' => '2026-11-01',
        ]))->assertRedirect(route('walk-ins.index'))
            ->assertSessionHasErrors(['visit_to']);
    }

    public function test_walk_in_listing_requires_view_permission(): void
    {
        $this->actingAs(User::factory()->create())->get(route('walk-ins.index'))->assertForbidden();
        $this->get(route('walk-ins.export'))->assertForbidden();
    }

    private function organizationId(): int
    {
        return (int) DB::table('organizations')->value('id');
    }

    private function createProject(string $name, string $code): Project
    {
        return Project::query()->create([
            'organization_id' => $this->organizationId(),
            'name' => $name,
            'code' => $code,
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(User $assignedTo, Project $project, LeadSource $source, array $overrides = []): array
    {
        return array_replace([
            'submission_token' => (string) Str::uuid(),
            'name' => 'Aarav Mehta',
            'visit_date' => today()->toDateString(),
            'enquired_at' => 'Project Site',
            'email' => 'aarav@example.test',
            'phone' => '+91 9876543210',
            'residential_contact' => '',
            'office_contact' => '',
            'residential_address' => '12 Lake Road',
            'office_address' => '',
            'location_preferred' => 'South Mumbai',
            'interested_in' => 'Apartment',
            'budget' => '1_to_2_crore',
            'lead_source_id' => $source->id,
            'project_id' => $project->id,
            'reason_for_purchase' => 'Self-use',
            'assigned_to' => $assignedTo->id,
        ], $overrides);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Walk-In Test Role',
            'slug' => 'walk-in-test-'.bin2hex(random_bytes(5)),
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
