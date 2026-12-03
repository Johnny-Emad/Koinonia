<?php

namespace Tests\Feature\Authorization;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_authorization/admin', static fn (): string => 'Admin content')
            ->middleware(['auth', 'role:Admin']);

        Route::get('/_authorization/servant', static fn (): string => 'Servant content')
            ->middleware(['auth', 'role:Servant']);
    }

    public function test_admin_can_access_admin_protected_route(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get('/_authorization/admin')
            ->assertOk()
            ->assertSeeText('Admin content');
    }

    public function test_servant_receives_forbidden_response_from_admin_route(): void
    {
        $servantRole = Role::create(['name' => 'Servant', 'guard_name' => 'web']);
        $servant = User::factory()->create();
        $servant->assignRole($servantRole);

        $this->actingAs($servant)
            ->get('/_authorization/admin')
            ->assertForbidden()
            ->assertSeeText('مش مسموح لك بفتح الصفحة دي');
    }

    public function test_servant_can_access_servant_protected_route(): void
    {
        $servantRole = Role::create(['name' => 'Servant', 'guard_name' => 'web']);
        $servant = User::factory()->create();
        $servant->assignRole($servantRole);

        $this->actingAs($servant)
            ->get('/_authorization/servant')
            ->assertOk()
            ->assertSeeText('Servant content');
    }

    public function test_servant_can_access_dashboard_without_admin_management_links(): void
    {
        $service = Service::create([
            'name' => 'Preparatory',
            'slug' => 'preparatory',
        ]);
        $servant = User::factory()->create([
            'is_active' => true,
            'account_status' => 'active',
        ]);
        $servant->assignRole(Role::firstOrCreate([
            'name' => 'Servant',
            'guard_name' => 'web',
        ]));
        $servant->services()->attach($service);

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSeeText([
                'إدارة الخدمات',
                'إدارة الصفوف',
                'إدارة الخدام',
            ])
            ->assertSee('href="'.route('admin.students.index').'"', false)
            ->assertSee('href="'.route('admin.attendance.index').'"', false);
    }

    public function test_admin_receives_forbidden_response_from_servant_route(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get('/_authorization/servant')
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_both_role_protected_routes(): void
    {
        $this->get('/_authorization/admin')
            ->assertRedirect(route('login'));

        $this->get('/_authorization/servant')
            ->assertRedirect(route('login'));
    }
}
