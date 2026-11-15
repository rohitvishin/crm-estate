<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_can_create_a_user_with_selected_module_access(): void
    {
        $admin = $this->userWithRole('administrator');

        $this->actingAs($admin)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Module access')
            ->assertSee('Use at least 12 characters.');

        $user = $this->createManagedUser($admin, 'payments@example.test', ['payments']);

        $this->assertSame('Custom user access', $user->role->name);
        $this->assertTrue(Hash::check('Strong-password-2026', $user->password));
        $this->assertTrue($user->hasPermission('payments.view'));
        $this->assertTrue($user->hasPermission('payments.manage'));
        $this->assertFalse($user->hasPermission('users.manage'));

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Edit')
            ->assertSee('Deactivate');

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Strong-password-2026',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertRedirect(route('payments.index'));
        $this->get(route('payments.index'))->assertOk();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_user_management_requires_the_users_manage_permission(): void
    {
        $salesUser = $this->userWithRole('sales');

        $this->actingAs($salesUser)->get(route('users.index'))->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
    }

    public function test_admin_can_update_user_details_access_and_keep_an_existing_password(): void
    {
        $admin = $this->userWithRole('administrator');
        $user = $this->createManagedUser($admin, 'old@example.test', ['payments']);
        $originalPassword = $user->password;

        $this->actingAs($admin)->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('Leave blank to keep the current password.');

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Updated User',
            'email' => 'updated@example.test',
            'password' => '',
            'password_confirmation' => '',
            'modules' => ['users'],
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Updated User', $user->name);
        $this->assertSame('updated@example.test', $user->email);
        $this->assertSame($originalPassword, $user->password);
        $this->assertTrue($user->hasPermission('users.manage'));
        $this->assertFalse($user->hasPermission('payments.view'));
    }

    public function test_user_creation_rejects_invalid_access_and_short_passwords(): void
    {
        $admin = $this->userWithRole('administrator');

        $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Invalid User',
                'email' => 'invalid@example.test',
                'password' => 'short',
                'password_confirmation' => 'short',
                'modules' => ['unknown'],
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['password', 'modules.0']);

        $this->assertDatabaseMissing('users', ['email' => 'invalid@example.test']);

        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Document-only User',
                'email' => 'documents@example.test',
                'password' => 'Strong-password-2026',
                'password_confirmation' => 'Strong-password-2026',
                'modules' => ['project-documents'],
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors('modules');

        $this->assertDatabaseMissing('users', ['email' => 'documents@example.test']);
    }

    public function test_admin_can_toggle_account_status_but_cannot_deactivate_themselves(): void
    {
        $admin = $this->userWithRole('administrator');
        $user = $this->userWithRole('sales', [
            'email' => 'sales@example.test',
            'password' => Hash::make('Strong-password-2026'),
        ]);

        $this->actingAs($admin)->patch(route('users.status', $user), ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'inactive']);

        $this->patch(route('users.status', $user), ['status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'active']);

        $this->from(route('users.index'))
            ->patch(route('users.status', $admin), ['status' => 'inactive'])
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'active']);

        $this->patch(route('users.status', $user), ['status' => 'inactive'])->assertRedirect();
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Strong-password-2026',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_remove_their_own_user_management_access(): void
    {
        $admin = $this->userWithRole('administrator');

        $this->actingAs($admin)
            ->from(route('users.edit', $admin))
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'password' => '',
                'password_confirmation' => '',
                'modules' => ['inventory'],
            ])
            ->assertRedirect(route('users.edit', $admin))
            ->assertSessionHasErrors('modules');

        $this->assertSame('administrator', $admin->fresh()->role->slug);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $roleId = DB::table('roles')->where('slug', $role)->value('id');

        return User::factory()->create($attributes + [
            'status' => 'active',
            'role_id' => $roleId,
        ]);
    }

    /**
     * @param  list<string>  $modules
     */
    private function createManagedUser(User $admin, string $email, array $modules): User
    {
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New User',
            'email' => $email,
            'password' => 'Strong-password-2026',
            'password_confirmation' => 'Strong-password-2026',
            'modules' => $modules,
        ])->assertRedirect(route('users.index'));

        return User::query()->where('email', $email)->firstOrFail();
    }
}
