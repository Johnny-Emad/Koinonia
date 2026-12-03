<?php

namespace Tests\Feature\Admin;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_dashboard_does_not_expose_admin_servant_account_creation(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin)->get('/admin/users/create')->assertMethodNotAllowed();
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New User',
            'email' => 'new-user@example.test',
            'password' => 'new-secret-password',
        ])->assertMethodNotAllowed();
    }

    public function test_admin_can_edit_servant_details_without_changing_password_or_role(): void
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
        $this->assertSame(['Servant'], $user->getRoleNames()->all());
    }

    public function test_admin_can_change_a_servants_service_assignments(): void
    {
        $admin = $this->createAdmin();
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $preparatory = Service::create(['name' => 'Preparatory', 'slug' => 'preparatory']);
        $secondary = Service::create(['name' => 'Secondary', 'slug' => 'secondary']);
        $servant->services()->attach($preparatory);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $servant))
            ->assertOk()
            ->assertSee('name="service_ids[]"', false);

        $this->put(route('admin.users.update', $servant), [
            'name' => $servant->name,
            'email' => $servant->email,
            'phone' => $servant->phone,
            'service_ids' => [$secondary->id],
        ])->assertRedirect(route('admin.users.edit', $servant));

        $this->assertSame(
            [$secondary->id],
            $servant->fresh()->services()->pluck('services.id')->all()
        );
        $this->assertSame(['Servant'], $servant->fresh()->getRoleNames()->all());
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

    public function test_admin_can_deactivate_another_servant_but_not_activate_directly(): void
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
            ->assertSessionHasErrors('is_active');

        $this->assertFalse($user->fresh()->is_active);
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
        $service = Service::create(['name' => 'Preparatory', 'slug' => 'preparatory']);
        $servant->services()->attach($service);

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
            ->assertForbidden();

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
            ->assertForbidden();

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
