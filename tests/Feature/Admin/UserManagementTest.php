<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_user_list_without_security_fields(): void
    {
        $admin = $this->createAdmin();
        $servantRole = $this->createRole('Servant');
        $servant = User::factory()->create([
            'name' => 'Sam Servant',
            'email' => 'sam@example.test',
            'phone' => '555-0101',
        ]);
        $servant->assignRole($servantRole);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertViewHas('users')
            ->assertSeeText('Sam Servant')
            ->assertSeeText('sam@example.test')
            ->assertSeeText('555-0101')
            ->assertSeeText('Servant')
            ->assertSeeText('Active')
            ->assertDontSee($servant->getRawOriginal('password'))
            ->assertDontSee($servant->remember_token)
            ->assertDontSee('email_verified_at')
            ->assertDontSee('remember_token');
    }

    public function test_admin_can_create_a_servant_with_a_hashed_password_and_one_role(): void
    {
        $admin = $this->createAdmin();
        $this->createRole('Servant');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('name="role"', false)
            ->assertSee('name="password"', false);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Servant',
            'email' => 'new-servant@example.test',
            'phone' => '',
            'password' => 'new-secret-password',
            'role' => 'Servant',
            'roles' => ['Admin'],
            'is_active' => false,
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $user = User::query()->where('email', 'new-servant@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('new-secret-password', $user->password));
        $this->assertTrue($user->is_active);
        $this->assertNull($user->phone);
        $this->assertSame(['Servant'], $user->getRoleNames()->all());
    }

    public function test_admin_can_edit_user_details_and_role_without_changing_password(): void
    {
        $admin = $this->createAdmin();
        $servantRole = $this->createRole('Servant');
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old-name@example.test',
            'phone' => '555-0100',
        ]);
        $user->assignRole($servantRole);
        $originalPassword = $user->getRawOriginal('password');

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('name="role"', false)
            ->assertSee('name="password"', false);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Updated Name',
            'email' => 'updated-name@example.test',
            'phone' => '555-0102',
            'role' => 'Admin',
        ]);

        $response->assertRedirect(route('admin.users.edit', $user))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated-name@example.test', $user->email);
        $this->assertSame('555-0102', $user->phone);
        $this->assertSame($originalPassword, $user->getRawOriginal('password'));
        $this->assertSame(['Admin'], $user->getRoleNames()->all());
    }

    public function test_user_management_does_not_expose_a_user_deletion_route(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->delete('/admin/users/'.$user->getKey())
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('users', ['id' => $user->getKey()]);
    }

    public function test_admin_can_keep_a_users_existing_email_when_editing(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'same-email@example.test',
        ]);
        $user->assignRole($this->createRole('Servant'));

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Updated Name',
                'email' => 'same-email@example.test',
                'phone' => '',
                'role' => 'Servant',
            ])
            ->assertRedirect(route('admin.users.edit', $user));

        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertSame('same-email@example.test', $user->fresh()->email);
    }

    public function test_admin_can_activate_and_deactivate_another_user(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['is_active' => true]);
        $originalEmail = $user->email;

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user), ['is_active' => '0'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertFalse($user->is_active);
        $this->assertSame($originalEmail, $user->email);

        $this->patch(route('admin.users.status', $user), ['is_active' => '1'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.test',
            'is_active' => false,
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_servants_cannot_access_user_management(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));

        $this->actingAs($servant)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_from_user_management(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), ['is_active' => '0'])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => 'Servant',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(['Admin'], $admin->fresh()->getRoleNames()->all());
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole($this->createRole('Admin'));

        return $admin;
    }

    private function createRole(string $name): Role
    {
        return Role::create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }
}
