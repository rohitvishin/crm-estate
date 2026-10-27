<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tower;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_authorized_user_can_create_and_edit_a_project(): void
    {
        Storage::fake('local');
        $organizationId = (int) DB::table('organizations')->value('id');
        $schemeId = DB::table('payment_schemes')->insertGetId([
            'organization_id' => $organizationId,
            'name' => 'Standard project scheme',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = $this->userWithPermissions([
            'projects.view', 'projects.create', 'projects.edit',
        ]);
        $this->actingAs($user)->get(route('projects.create'))->assertOk();
        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Harbour Heights',
            'code' => 'HH-01',
            'project_type' => 'residential',
            'status' => 'planning',
            'city' => 'Mumbai',
            'address_line_1' => '10 Marine Drive',
            'address_line_2' => 'Nariman Point',
            'state' => 'Maharashtra',
            'pincode' => '400021',
            'country' => 'India',
            'latitude' => '18.9250',
            'longitude' => '72.8230',
            'rera_number' => 'P51900001234',
            'rera_registration_date' => '2025-01-10',
            'rera_valid_until' => '2030-01-10',
            'launch_date' => '2025-02-01',
            'construction_start_date' => '2025-03-01',
            'expected_completion_date' => '2030-10-01',
            'possession_start_date' => '2031-01-01',
            'contact_name' => 'Mira Shah',
            'contact_email' => 'mira@example.test',
            'contact_phone' => '+91 9876543210',
            'default_payment_scheme_id' => $schemeId,
            'notes' => 'Phase one development.',
            'cover_image' => UploadedFile::fake()->image('cover.png'),
        ]);
        $response->assertRedirect();
        $project = Project::query()->where('code', 'HH-01')->firstOrFail();
        $this->assertSame('10 Marine Drive, Nariman Point', $project->address);
        $this->assertSame('2030-10-01', $project->completion_date->format('Y-m-d'));
        $this->assertSame($schemeId, $project->default_payment_scheme_id);
        $this->assertSame('mira@example.test', $project->contact_email);
        Storage::disk('local')->assertExists($project->cover_image_path);
        $this->actingAs($user)->get(route('projects.edit', $project))->assertOk();

        $this->actingAs($user)->put(route('projects.update', $project), [
            'name' => 'Harbour Heights Phase 1',
            'code' => 'HH-01',
            'project_type' => 'residential',
            'status' => 'active',
            'city' => 'Mumbai',
            'address_line_1' => '12 Marine Drive',
            'address_line_2' => '',
            'state' => 'Maharashtra',
            'pincode' => '400021',
            'country' => 'India',
            'latitude' => '18.9251',
            'longitude' => '72.8231',
            'rera_number' => 'P51900005678',
            'rera_registration_date' => '2025-01-10',
            'rera_valid_until' => '2031-01-10',
            'launch_date' => '2025-02-01',
            'construction_start_date' => '2025-03-01',
            'expected_completion_date' => '2031-02-01',
            'actual_completion_date' => '',
            'possession_start_date' => '2031-03-01',
            'contact_name' => 'Mira Shah',
            'contact_email' => 'mira.updated@example.test',
            'contact_phone' => '+91 9876543211',
            'default_payment_scheme_id' => $schemeId,
            'notes' => 'Updated phase one notes.',
            'cover_image' => UploadedFile::fake()->image('replacement.webp'),
        ])->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Harbour Heights Phase 1',
            'address' => '12 Marine Drive',
            'status' => 'active',
            'rera_number' => 'P51900005678',
            'contact_email' => 'mira.updated@example.test',
            'notes' => 'Updated phase one notes.',
        ]);
        Storage::disk('local')->assertExists($project->fresh()->cover_image_path);
        $this->assertNotSame($project->cover_image_path, $project->fresh()->cover_image_path);
        Storage::disk('local')->assertMissing($project->cover_image_path);
    }

    public function test_project_validation_enforces_required_fields_unique_codes_and_dates(): void
    {
        $user = $this->userWithPermissions(['projects.create']);
        $project = $this->createProject('Existing', 'EXISTING');

        $this->actingAs($user)->from(route('projects.create'))->post(route('projects.store'), [
            'name' => '',
            'code' => $project->code,
            'status' => 'planning',
            'launch_date' => '2030-01-01',
            'construction_start_date' => '2029-01-01',
        ])->assertSessionHasErrors(['name', 'code', 'construction_start_date']);
    }

    public function test_project_search_filters_sorting_and_pagination_use_project_records(): void
    {
        $user = $this->userWithPermissions(['projects.view']);
        $this->createProject('Harbour Heights', 'HH-01', 'Mumbai');
        $this->createProject('Garden Homes', 'GH-02', 'Pune');

        $searchResponse = $this->actingAs($user)->get(route('projects.index', ['search' => 'Harbour']));
        $searchResponse->assertOk()->assertSee('Harbour Heights');
        $this->assertSame(['Harbour Heights'], $searchResponse->viewData('projects')->getCollection()->pluck('name')->all());

        $cityResponse = $this->actingAs($user)->get(route('projects.index', ['city' => 'Mumbai']));
        $cityResponse->assertOk()->assertSee('Harbour Heights');
        $this->assertSame(['Harbour Heights'], $cityResponse->viewData('projects')->getCollection()->pluck('name')->all());

        for ($index = 1; $index <= 16; $index++) {
            $this->createProject("Paged Project {$index}", sprintf('PAGE-%02d', $index));
        }

        $response = $this->actingAs($user)->get(route('projects.index', [
            'sort' => 'name', 'direction' => 'asc', 'status' => 'active', 'page' => 2,
        ]));
        $response->assertOk()->assertSee('Paged Project');
        $this->assertSame(18, $response->viewData('projects')->total());
        $this->assertSame(2, $response->viewData('projects')->currentPage());
    }

    public function test_tower_floor_and_configuration_management_validates_scoped_uniqueness_and_relationships(): void
    {
        $user = $this->userWithPermissions(['projects.view', 'projects.towers.manage', 'projects.unit-types.manage']);
        $project = $this->createProject('Tower Project', 'TOWER');
        $otherProject = $this->createProject('Other Project', 'OTHER');

        $this->actingAs($user)->post(route('projects.towers.store', $project), [
            'name' => 'Tower A', 'code' => 'A', 'total_floors' => 10, 'status' => 'active',
        ])->assertRedirect();
        $tower = $project->towers()->firstOrFail();
        $this->actingAs($user)->post(route('projects.towers.store', $project), [
            'name' => 'Duplicate Tower', 'code' => 'A', 'total_floors' => 2, 'status' => 'active',
        ])->assertSessionHasErrors('code');

        $this->actingAs($user)->post(route('projects.floors.store', [$project, $tower]), [
            'floor_number' => 0, 'name' => 'Ground', 'status' => 'active',
        ])->assertRedirect();
        $floor = $tower->floors()->firstOrFail();
        $this->actingAs($user)->post(route('projects.floors.store', [$project, $tower]), [
            'floor_number' => 0, 'name' => 'Duplicate Ground', 'status' => 'active',
        ])->assertSessionHasErrors('floor_number');

        $otherTower = $otherProject->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Other Tower', 'code' => 'OT', 'total_floors' => 1,
        ]);
        $this->actingAs($user)->post(route('projects.floors.store', [$project, $otherTower]), [
            'floor_number' => 1, 'name' => 'Wrong project', 'status' => 'active',
        ])->assertSessionHasErrors('tower');
        $otherFloor = $otherTower->floors()->create([
            'organization_id' => $project->organization_id, 'floor_number' => 0, 'name' => 'Other ground',
        ]);
        $this->actingAs($user)->put(route('projects.floors.update', [$project, $tower, $otherFloor]), [
            'floor_number' => 1, 'name' => 'Wrong floor', 'status' => 'active',
        ])->assertSessionHasErrors('floor');

        $this->actingAs($user)->post(route('projects.unit-types.store', $project), [
            'name' => 'Two bedroom', 'code' => '2BHK', 'configuration' => '2 BHK',
            'property_type' => 'residential', 'bedrooms' => 2, 'bathrooms' => 2,
            'default_carpet_area' => '900', 'default_base_price' => '8500000', 'status' => 'active',
        ])->assertRedirect();
        $this->assertDatabaseHas('unit_types', [
            'project_id' => $project->id, 'code' => '2BHK', 'default_carpet_area' => '900.00',
            'default_base_price' => '8500000.00',
        ]);
        $this->actingAs($user)->post(route('projects.unit-types.store', $project), [
            'name' => 'Duplicate configuration', 'code' => '2BHK',
            'property_type' => 'residential', 'default_base_price' => '8500000', 'status' => 'active',
        ])->assertSessionHasErrors('code');

        $this->assertSame(0, $floor->units()->count());
    }

    public function test_project_inventory_counts_are_derived_from_units_and_active_holds(): void
    {
        $user = $this->userWithPermissions(['projects.view']);
        $project = $this->createProject('Inventory Project', 'INV');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 3,
        ]);
        $floor = $tower->floors()->create([
            'organization_id' => $project->organization_id, 'floor_number' => 0, 'name' => 'Ground',
        ]);
        $unitIds = [];
        foreach (['available', 'available', 'reserved', 'on_hold', 'released'] as $index => $status) {
            $unitIds[] = DB::table('units')->insertGetId([
                'organization_id' => $project->organization_id, 'project_id' => $project->id, 'tower_id' => $tower->id,
                'floor_id' => $floor->id, 'unit_number' => 'A-'.($index + 1), 'base_price' => 100,
                'status' => $status, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('unit_holds')->insert([
            'organization_id' => $project->organization_id, 'unit_id' => $unitIds[1], 'status' => 'active',
            'held_at' => now(), 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('projects.show', $project));
        $response->assertOk()->assertSee('Total units')->assertSee('Available')->assertSee('Reserved / booked');
        $this->assertSame(1, $response->viewData('project')->available_units_count);
        $this->assertSame(1, $response->viewData('project')->booked_units_count);
        $this->assertSame(2, $response->viewData('project')->on_hold_units_count);
        $this->assertSame(1, $response->viewData('project')->released_units_count);
    }

    public function test_project_documents_are_private_and_sensitive_files_require_separate_permission(): void
    {
        Storage::fake('local');
        $project = $this->createProject('Documents Project', 'DOCS');
        $manager = $this->userWithPermissions([
            'projects.view', 'projects.documents.view', 'projects.documents.manage',
        ]);
        $response = $this->actingAs($manager)->post(route('projects.documents.store', $project), [
            'document_type' => 'approved_layout',
            'document_name' => 'Restricted layout',
            'is_sensitive' => '1',
            'file' => UploadedFile::fake()->image('layout.png'),
        ]);
        $response->assertRedirect();
        $document = $project->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->actingAs($manager)->get(route('projects.documents.download', [$project, $document]))->assertForbidden();
        $this->actingAs($manager)->patch(route('projects.documents.archive', [$project, $document]))->assertForbidden();
        $this->actingAs($manager)->get(route('projects.show', $project))->assertDontSee('Restricted layout');

        $administrator = $this->userWithPermissions([
            'projects.view', 'projects.documents.view', 'projects.documents.view-sensitive', 'projects.documents.manage',
        ]);
        $this->actingAs($administrator)->get(route('projects.documents.download', [$project, $document]))->assertOk();
        $this->actingAs($administrator)->patch(route('projects.documents.archive', [$project, $document]))
            ->assertRedirect();
        $this->assertNotNull($document->fresh()->archived_at);
        Storage::disk('local')->assertExists($document->file_path);

        $inactiveAdministrator = $this->userWithPermissions([
            'projects.documents.view', 'projects.documents.view-sensitive',
        ]);
        $inactiveAdministrator->update(['status' => 'inactive']);
        $this->actingAs($inactiveAdministrator)
            ->get(route('projects.documents.download', [$project, $document]))->assertForbidden();
    }

    public function test_project_document_upload_rejects_unsupported_file_types(): void
    {
        Storage::fake('local');
        $project = $this->createProject('Invalid Document Project', 'BAD-DOC');
        $manager = $this->userWithPermissions(['projects.documents.manage']);

        $this->actingAs($manager)->post(route('projects.documents.store', $project), [
            'document_type' => 'other',
            'document_name' => 'Executable',
            'file' => UploadedFile::fake()->create('payload.txt', 2, 'text/plain'),
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, $project->documents()->count());
    }

    public function test_project_permissions_are_enforced_on_management_routes(): void
    {
        $sales = $this->userWithPermissions(['projects.view']);
        $project = $this->createProject('Permission Project', 'PERM');

        $this->actingAs($sales)->get(route('projects.index'))->assertOk();
        $this->actingAs($sales)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($sales)->get(route('projects.create'))->assertForbidden();
        $this->actingAs($sales)->put(route('projects.update', $project), [
            'name' => 'Should not update', 'code' => $project->code, 'status' => 'active',
        ])->assertForbidden();
    }

    public function test_project_crud_permissions_are_available_to_administrators_and_view_only_for_sales(): void
    {
        $administratorId = DB::table('roles')->where('slug', 'administrator')->value('id');
        $salesId = DB::table('roles')->where('slug', 'sales')->value('id');
        $permissions = DB::table('permissions')->whereIn('slug', [
            'projects.view', 'projects.create', 'projects.edit',
        ])->pluck('id', 'slug');

        $this->assertCount(3, $permissions);
        foreach ($permissions as $permissionId) {
            $this->assertDatabaseHas('role_permissions', [
                'role_id' => $administratorId,
                'permission_id' => $permissionId,
            ]);
        }
        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $salesId,
            'permission_id' => $permissions['projects.view'],
        ]);
        $this->assertDatabaseMissing('role_permissions', [
            'role_id' => $salesId,
            'permission_id' => $permissions['projects.create'],
        ]);
    }

    public function test_project_can_be_deactivated_without_deleting_its_inventory(): void
    {
        $user = $this->userWithPermissions(['projects.view', 'projects.deactivate']);
        $project = $this->createProject('Retained Project', 'RETAIN');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 1,
        ]);
        DB::table('units')->insert([
            'organization_id' => $project->organization_id, 'project_id' => $project->id, 'tower_id' => $tower->id,
            'unit_number' => 'A-101', 'base_price' => 100, 'status' => 'available',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)->patch(route('projects.status', $project), ['status' => 'inactive'])->assertRedirect();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('units', ['project_id' => $project->id, 'unit_number' => 'A-101']);

        $this->actingAs($user)->patch(route('projects.status', $project), ['status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'status' => 'active']);
    }

    public function test_under_construction_projects_remain_available_to_existing_booking_flows(): void
    {
        $sales = $this->userWithPermissions(['projects.view', 'inventory.view', 'bookings.create']);
        $project = $this->createProject('Construction Sales Project', 'BUILD');
        $project->update(['status' => 'under_construction']);
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 1,
        ]);
        DB::table('units')->insert([
            'organization_id' => $project->organization_id, 'project_id' => $project->id, 'tower_id' => $tower->id,
            'unit_number' => 'A-101', 'base_price' => 100, 'status' => 'available',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($sales)->get(route('bookings.create'))->assertOk()->assertSee('Construction Sales Project');
        $this->actingAs($sales)->get('/api/projects')->assertOk()->assertJsonFragment([
            'id' => $project->id,
            'name' => 'Construction Sales Project',
            'code' => 'BUILD',
        ]);
        $this->actingAs($sales)->get("/api/projects/{$project->id}/available-units")->assertOk()
            ->assertJsonFragment(['unit_number' => 'A-101']);
    }

    public function test_inventory_units_can_be_added_and_edited_with_status_and_price_history(): void
    {
        $user = $this->userWithPermissions(['projects.view', 'inventory.manage', 'projects.unit-types.manage']);
        $project = $this->createProject('Inventory CRUD Project', 'INV-CRUD');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 3,
        ]);
        $floor = $tower->floors()->create([
            'organization_id' => $project->organization_id, 'floor_number' => 0, 'name' => 'Ground',
        ]);
        $unitType = $project->unitTypes()->create([
            'organization_id' => $project->organization_id, 'name' => 'Two bedroom', 'code' => '2BHK',
            'property_type' => 'residential', 'configuration' => '2 BHK', 'status' => 'active',
            'default_carpet_area' => '950.50',
            'default_built_up_area' => '1100.00',
            'default_saleable_area' => '1250.00',
            'default_base_price' => '8500000.00',
        ]);
        $updatedUnitType = $project->unitTypes()->create([
            'organization_id' => $project->organization_id, 'name' => 'Three bedroom', 'code' => '3BHK',
            'property_type' => 'residential', 'configuration' => '3 BHK', 'status' => 'active',
            'default_base_price' => '8750000.00',
        ]);

        $this->actingAs($user)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Add inventory unit')
            ->assertSee('Unit number')
            ->assertSee('data-carpet-area="950.50"', false)
            ->assertSee('data-built-up-area="1100.00"', false)
            ->assertSee('data-saleable-area="1250.00"', false)
            ->assertSee('name="default_base_price"', false)
            ->assertDontSee('name="base_price"', false);
        $this->actingAs($user)->post(route('projects.inventory.store', $project), [
            'tower_id' => $tower->id,
            'floor_id' => $floor->id,
            'unit_type_id' => $unitType->id,
            'unit_number' => 'A-101',
            'carpet_area' => '950.50',
            'built_up_area' => '1100.00',
            'saleable_area' => '1250.00',
            'status' => 'available',
            'description' => 'Corner unit with balcony.',
        ])->assertRedirect(route('projects.show', $project).'#inventory');

        $unit = $project->units()->where('unit_number', 'A-101')->firstOrFail();
        $this->assertSame($tower->id, $unit->tower_id);
        $this->assertSame($floor->id, $unit->floor_id);
        $this->assertSame($unitType->id, $unit->unit_type_id);
        $this->assertDatabaseHas('unit_status_history', [
            'unit_id' => $unit->id, 'old_status' => null, 'new_status' => 'available',
        ]);
        $this->assertDatabaseHas('unit_pricing', [
            'unit_id' => $unit->id, 'base_price' => '8500000.00',
        ]);

        $this->actingAs($user)->put(route('projects.inventory.update', [$project, $unit]), [
            'tower_id' => $tower->id,
            'floor_id' => $floor->id,
            'unit_type_id' => $updatedUnitType->id,
            'unit_number' => 'A-101-PH1',
            'carpet_area' => '975.00',
            'built_up_area' => '1120.00',
            'saleable_area' => '1275.00',
            'status' => 'on_hold',
            'description' => 'Updated corner unit details.',
        ])->assertRedirect(route('projects.show', $project).'#inventory');

        $this->assertDatabaseHas('units', [
            'id' => $unit->id,
            'unit_number' => 'A-101-PH1',
            'carpet_area' => '975.00',
            'base_price' => '8750000.00',
            'status' => 'on_hold',
        ]);
        $this->assertDatabaseHas('unit_status_history', [
            'unit_id' => $unit->id, 'old_status' => 'available', 'new_status' => 'on_hold',
        ]);
        $this->assertDatabaseHas('unit_pricing', [
            'unit_id' => $unit->id, 'base_price' => '8750000.00',
        ]);
    }

    public function test_inventory_rejects_duplicate_unit_numbers_and_cross_project_relationships(): void
    {
        $user = $this->userWithPermissions(['inventory.manage']);
        $project = $this->createProject('Scoped Inventory Project', 'SCOPED');
        $otherProject = $this->createProject('Other Inventory Project', 'OTHER-INV');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 2,
        ]);
        $otherTower = $otherProject->towers()->create([
            'organization_id' => $otherProject->organization_id, 'name' => 'Tower X', 'code' => 'X', 'total_floors' => 2,
        ]);
        $floor = $otherTower->floors()->create([
            'organization_id' => $project->organization_id, 'floor_number' => 0, 'name' => 'Wrong ground',
        ]);
        $this->createUnit($project, $tower, 'A-101');

        $this->actingAs($user)->from(route('projects.show', $project))->post(route('projects.inventory.store', $project), [
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'base_price' => '500000.00',
            'status' => 'available',
        ])->assertSessionHasErrors('unit_number');

        $this->actingAs($user)->from(route('projects.show', $project))->post(route('projects.inventory.store', $project), [
            'tower_id' => $tower->id,
            'floor_id' => $floor->id,
            'unit_number' => 'A-102',
            'base_price' => '500000.00',
            'status' => 'available',
        ])->assertSessionHasErrors('floor_id');

        $this->actingAs($user)->from(route('projects.show', $project))->post(route('projects.inventory.store', $project), [
            'tower_id' => $otherTower->id,
            'unit_number' => 'A-103',
            'base_price' => '500000.00',
            'status' => 'available',
        ])->assertSessionHasErrors('tower_id');
    }

    public function test_inventory_status_cannot_be_changed_while_a_unit_has_an_active_booking_or_hold(): void
    {
        $user = $this->userWithPermissions(['inventory.manage']);
        $project = $this->createProject('Protected Inventory Project', 'PROTECTED');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 1,
        ]);
        $unit = $this->createUnit($project, $tower, 'A-101');
        $customerId = DB::table('customers')->insertGetId([
            'organization_id' => $project->organization_id,
            'first_name' => 'Test',
            'phone' => '9000000001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('bookings')->insert([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'unit_id' => $unit->id,
            'customer_id' => $customerId,
            'booking_number' => 'BK-TEST-1',
            'booking_date' => now()->toDateString(),
            'booking_status' => 'pending',
            'active_unit_id' => $unit->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->from(route('projects.show', $project))->put(route('projects.inventory.update', [$project, $unit]), [
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'base_price' => '500000.00',
            'status' => 'on_hold',
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('units', ['id' => $unit->id, 'status' => 'available']);

        DB::table('bookings')->where('active_unit_id', $unit->id)->update(['active_unit_id' => null]);
        DB::table('unit_holds')->insert([
            'organization_id' => $project->organization_id,
            'unit_id' => $unit->id,
            'status' => 'active',
            'held_at' => now(),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($user)->from(route('projects.show', $project))->put(route('projects.inventory.update', [$project, $unit]), [
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'base_price' => '500000.00',
            'status' => 'on_hold',
        ])->assertRedirect();
        $this->actingAs($user)->from(route('projects.show', $project))->put(route('projects.inventory.update', [$project, $unit]), [
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'base_price' => '500000.00',
            'status' => 'available',
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('units', ['id' => $unit->id, 'status' => 'on_hold']);
    }

    public function test_only_users_with_inventory_manage_permission_can_change_inventory(): void
    {
        $viewer = $this->userWithPermissions(['projects.view', 'inventory.view']);
        $project = $this->createProject('Inventory Permissions Project', 'INV-PERM');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 1,
        ]);
        $unit = $this->createUnit($project, $tower, 'A-101');

        $this->actingAs($viewer)->get(route('projects.show', $project))
            ->assertOk()->assertDontSee('Add inventory unit')->assertDontSee('>Edit</summary>', false);
        $this->actingAs($viewer)->post(route('projects.inventory.store', $project), [
            'tower_id' => $tower->id, 'unit_number' => 'A-102', 'base_price' => '100', 'status' => 'available',
        ])->assertForbidden();
        $this->actingAs($viewer)->put(route('projects.inventory.update', [$project, $unit]), [
            'tower_id' => $tower->id, 'unit_number' => 'A-101', 'base_price' => '100', 'status' => 'available',
        ])->assertForbidden();
    }

    public function test_inventory_board_groups_units_and_supports_project_tower_status_filters_and_export(): void
    {
        $user = $this->userWithPermissions(['inventory.view', 'bookings.create']);
        $project = $this->createProject('Inventory Board Project', 'INV-BOARD');
        $otherProject = $this->createProject('Other Board Project', 'OTHER-BOARD');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 2,
        ]);
        $otherTower = $otherProject->towers()->create([
            'organization_id' => $otherProject->organization_id, 'name' => 'Tower B', 'code' => 'B', 'total_floors' => 2,
        ]);
        $floor = $tower->floors()->create([
            'organization_id' => $project->organization_id, 'floor_number' => 1, 'name' => 'First floor',
        ]);
        $availableUnit = $this->createUnit($project, $tower, 'A-101');
        $bookedUnit = $this->createUnit($project, $tower, 'A-102');
        $bookedUnit->update(['status' => 'booked', 'floor_id' => $floor->id]);
        $otherUnit = $this->createUnit($otherProject, $otherTower, 'B-101');

        $this->actingAs($user)->from(route('inventory.index'))->post(route('projects.switch'), [
            'project_id' => $project->id,
        ])->assertRedirect(route('inventory.index'));

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('class="nav-link active" href="'.route('inventory.index').'"', false)
            ->assertSee('Inventory')
            ->assertSee('Available')
            ->assertSee('On hold')
            ->assertSee('A-101')
            ->assertSee('A-102')
            ->assertDontSee('B-101')
            ->assertSee('First floor');

        $this->actingAs($user)->get(route('inventory.index', [
            'tower_id' => $tower->id, 'status' => 'booked',
        ]))->assertOk()->assertSee('A-102')->assertDontSee('A-101')->assertDontSee('B-101');

        $this->actingAs($user)->get(route('inventory.export', [
            'tower_id' => $tower->id, 'status' => 'booked',
        ]))->assertDownload('inventory.csv');

        $this->actingAs($user)->from(route('inventory.index'))->post(route('projects.switch'), [
            'project_id' => $otherProject->id,
        ])->assertRedirect(route('inventory.index'));
        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()->assertSee('B-101')->assertDontSee('A-101')->assertDontSee('A-102');

        $this->actingAs($user)->get(route('bookings.create'))
            ->assertOk()->assertSee(route('inventory.index'))
            ->assertSee('option value="'.$otherProject->id.'" selected', false);
        $this->assertDatabaseHas('units', ['id' => $availableUnit->id]);
        $this->assertDatabaseHas('units', ['id' => $otherUnit->id]);
    }

    public function test_inventory_page_can_add_units_with_configuration_defaults(): void
    {
        $user = $this->userWithPermissions(['inventory.view', 'inventory.manage']);
        $project = $this->createProject('Global Inventory Create Project', 'INV-GLOBAL');
        $tower = $project->towers()->create([
            'organization_id' => $project->organization_id, 'name' => 'Tower A', 'code' => 'A', 'total_floors' => 1,
        ]);
        $floor = $tower->floors()->create([
            'organization_id' => $project->organization_id, 'floor_number' => 1, 'name' => 'First floor',
        ]);
        $unitType = $project->unitTypes()->create([
            'organization_id' => $project->organization_id, 'name' => 'Two bedroom', 'code' => '2BHK',
            'property_type' => 'residential', 'configuration' => '2 BHK', 'status' => 'active',
            'default_carpet_area' => '950.50',
            'default_built_up_area' => '1100.00',
            'default_saleable_area' => '1250.00',
            'default_base_price' => '8500000.00',
        ]);

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Add inventory')
            ->assertSee('<dialog class="inventory-add-modal"', false)
            ->assertSee('class="inventory-add-fields"', false)
            ->assertSee('Global Inventory Create Project')
            ->assertSee('name="project_id"', false);

        $this->actingAs($user)->post(route('inventory.store'), [
            'project_id' => $project->id,
            'tower_id' => $tower->id,
            'floor_id' => $floor->id,
            'unit_type_id' => $unitType->id,
            'unit_number' => 'A-101',
            'carpet_area' => '950.50',
            'built_up_area' => '1100.00',
            'saleable_area' => '1250.00',
            'status' => 'available',
            'description' => 'Added from the inventory board.',
            '_inventory_form' => 'create',
        ])->assertRedirect(route('inventory.index'));

        $unit = $project->units()->where('unit_number', 'A-101')->firstOrFail();
        $this->assertSame($tower->id, $unit->tower_id);
        $this->assertSame($floor->id, $unit->floor_id);
        $this->assertSame($unitType->id, $unit->unit_type_id);
        $this->assertSame('8500000.00', $unit->base_price);
        $this->assertDatabaseHas('unit_pricing', [
            'unit_id' => $unit->id,
            'base_price' => '8500000.00',
        ]);

        $this->actingAs($user)->from(route('inventory.index'))->post(route('inventory.store'), [
            'project_id' => $project->id,
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'status' => 'available',
            '_inventory_form' => 'create',
        ])->assertSessionHasErrors('unit_number');

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()->assertSee('data-open-on-load', false);
    }

    public function test_users_without_inventory_management_permission_cannot_add_from_inventory_page(): void
    {
        $viewer = $this->userWithPermissions(['inventory.view']);

        $this->actingAs($viewer)->get(route('inventory.index'))
            ->assertOk()->assertDontSee('Add inventory');
        $this->actingAs($viewer)->post(route('inventory.store'), [])
            ->assertForbidden();
    }

    private function createUnit(Project $project, Tower $tower, string $unitNumber): Unit
    {
        return $project->units()->create([
            'organization_id' => $project->organization_id,
            'tower_id' => $tower->id,
            'unit_number' => $unitNumber,
            'base_price' => '500000.00',
            'status' => 'available',
        ]);
    }

    private function createProject(string $name, string $code, ?string $city = null): Project
    {
        return Project::query()->create([
            'organization_id' => DB::table('organizations')->value('id'),
            'name' => $name,
            'code' => $code,
            'city' => $city,
            'status' => 'active',
        ]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Test role', 'slug' => 'test-'.bin2hex(random_bytes(5)),
            'created_at' => now(), 'updated_at' => now(),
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
