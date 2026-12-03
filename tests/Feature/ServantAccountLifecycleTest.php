<?php

namespace Tests\Feature;

use App\Models\ServantApplication;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServantAccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_can_submit_a_pending_servant_application(): void
    {
        $this->post(route('register'), [
            'name' => 'مينا',
            'email' => 'pending@example.test',
            'phone' => '555-0100',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'pending@example.test')->firstOrFail();
        $application = $user->servantApplications()->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertSame('pending', $user->account_status);
        $this->assertSame('pending', $application->status);
        $this->assertSame($application->id, $user->pending_application_id);
    }

    public function test_guest_can_register_with_a_multi_part_arabic_name(): void
    {
        $name = 'مُحَمَّد علي';

        $this->post(route('register'), [
            'name' => $name,
            'email' => 'multi-part@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'multi-part@example.test')->firstOrFail();
        $application = $user->servantApplications()->firstOrFail();

        $this->assertSame($name, $user->name);
        $this->assertFalse($user->is_active);
        $this->assertSame('pending', $user->account_status);
        $this->assertSame('pending', $application->status);
    }

    #[DataProvider('invalidRegistrationNames')]
    public function test_invalid_registration_names_do_not_create_accounts_or_applications(
        string $name,
        string $expectedMessage,
    ): void {
        $this->post(route('register'), [
            'name' => $name,
            'email' => 'invalid-name@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['name' => $expectedMessage]);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-name@example.test']);
        $this->assertDatabaseCount('servant_applications', 0);
    }

    public static function invalidRegistrationNames(): array
    {
        return [
            'empty' => ['', 'من فضلك أدخل الاسم.'],
            'whitespace only' => ['   ', 'من فضلك أدخل الاسم.'],
            'English only' => ['Mary Jane', 'يجب كتابة الاسم باللغة العربية.'],
            'mixed Arabic and English' => ['مينا Mina', 'يجب كتابة الاسم باللغة العربية.'],
            'numbers only' => ['12345', 'يجب كتابة الاسم باللغة العربية.'],
            'symbols only' => ['!!!', 'يجب كتابة الاسم باللغة العربية.'],
        ];
    }

    public function test_pending_rejected_and_deactivated_servants_cannot_log_in(): void
    {
        foreach (['pending', 'rejected', 'deactivated'] as $status) {
            $user = User::factory()->create([
                'email' => $status.'@example.test',
                'is_active' => false,
                'account_status' => $status,
            ]);

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_admin_can_approve_application_with_services(): void
    {
        $admin = $this->createAdmin();
        $this->createRole('Servant');
        $preparatory = Service::create(['name' => 'Preparatory', 'slug' => 'preparatory']);
        $secondary = Service::create(['name' => 'Secondary', 'slug' => 'secondary']);
        $user = $this->createPendingUser();
        $application = $user->pendingApplication;

        $this->actingAs($admin)
            ->patch(route('admin.applications.approve', $application), [
                'service_ids' => [$preparatory->id, $secondary->id],
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertSame('active', $user->account_status);
        $this->assertSame(['Servant'], $user->getRoleNames()->all());
        $this->assertEqualsCanonicalizing(
            [$preparatory->id, $secondary->id],
            $user->services()->pluck('services.id')->all(),
        );
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertNull($user->pending_application_id);
    }

    public function test_approval_requires_at_least_one_service(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createPendingUser();
        $application = $user->pendingApplication;

        $this->actingAs($admin)
            ->patch(route('admin.applications.approve', $application), ['service_ids' => []])
            ->assertSessionHasErrors('service_ids');

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_admin_can_reject_application_and_history_is_preserved(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createPendingUser();
        $application = $user->pendingApplication;

        $this->actingAs($admin)
            ->patch(route('admin.applications.reject', $application), [
                'rejection_reason' => 'Incomplete registration',
            ])
            ->assertRedirect();

        $application = $application->fresh();
        $this->assertSame('rejected', $application->status);
        $this->assertSame('Incomplete registration', $application->rejection_reason);
        $this->assertSame('rejected', $user->fresh()->account_status);
        $this->assertDatabaseCount('servant_applications', 1);
    }

    public function test_rejected_servant_can_reapply_without_overwriting_previous_decision(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createPendingUser();
        $previousApplication = $user->pendingApplication;

        $this->actingAs($admin)
            ->patch(route('admin.applications.reject', $previousApplication))
            ->assertRedirect();

        $this->post(route('logout'));

        $this->post(route('register'), [
            'name' => 'الخادم العائد',
            'email' => $user->email,
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertSame('pending', $user->account_status);
        $this->assertFalse($user->is_active);
        $this->assertSame('rejected', $previousApplication->fresh()->status);
        $this->assertSame('pending', $user->pendingApplication->status);
        $this->assertDatabaseCount('servant_applications', 2);
    }

    public function test_deactivated_servant_can_reapply_without_auto_reactivation(): void
    {
        $deactivated = User::factory()->create([
            'email' => 'reactivate@example.test',
            'is_active' => false,
            'account_status' => 'deactivated',
        ]);
        $deactivated->assignRole($this->createRole('Servant'));

        $this->post(route('register'), [
            'name' => 'طلب إعادة التفعيل',
            'email' => $deactivated->email,
            'current_password' => 'password',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $deactivated->refresh();
        $this->assertSame('pending', $deactivated->account_status);
        $this->assertFalse($deactivated->is_active);
        $this->assertCount(1, $deactivated->servantApplications);
        $this->assertSame([], $deactivated->getRoleNames()->all());
    }

    public function test_reapplication_rejects_an_incorrect_existing_account_password(): void
    {
        $deactivated = User::factory()->create([
            'email' => 'incorrect-password@example.test',
            'is_active' => false,
            'account_status' => 'deactivated',
        ]);

        $this->post(route('register'), [
            'name' => 'متقدم غير مصرح',
            'email' => $deactivated->email,
            'current_password' => 'incorrect-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame('deactivated', $deactivated->fresh()->account_status);
        $this->assertFalse($deactivated->fresh()->is_active);
        $this->assertDatabaseCount('servant_applications', 0);
    }

    public function test_duplicate_pending_application_is_rejected(): void
    {
        $user = $this->createPendingUser();

        $this->post(route('register'), [
            'name' => 'طلب مكرر',
            'email' => $user->email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('servant_applications', 1);
    }

    public function test_deactivation_blocks_already_authenticated_session(): void
    {
        $admin = $this->createAdmin();
        $this->createRole('Servant');
        $service = Service::create(['name' => 'Preparatory', 'slug' => 'preparatory']);
        $servant = $this->createPendingUser();

        $this->actingAs($admin)
            ->patch(route('admin.applications.approve', $servant->pendingApplication), [
                'service_ids' => [$service->id],
            ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $servant), ['is_active' => '0'])
            ->assertRedirect();

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_active_servant_without_a_service_assignment_cannot_access_dashboard(): void
    {
        $servant = User::factory()->create([
            'is_active' => true,
            'account_status' => 'active',
        ]);
        $servant->assignRole($this->createRole('Servant'));

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admins_cannot_be_modified_or_deactivated_and_registration_cannot_choose_privileges(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $otherAdmin), [
                'name' => 'Changed',
                'email' => $otherAdmin->email,
                'role' => 'Servant',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $otherAdmin), ['is_active' => '0'])
            ->assertForbidden();

        $this->post(route('logout'));

        $this->post(route('register'), [
            'name' => 'مستخدم ضار',
            'email' => 'malicious@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'Admin',
            'account_status' => 'active',
            'service_ids' => ['1'],
        ]);

        $user = User::where('email', 'malicious@example.test')->firstOrFail();
        $this->assertSame('pending', $user->account_status);
        $this->assertSame([], $user->getRoleNames()->all());
        $this->assertCount(0, $user->services);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole($this->createRole('Admin'));

        return $admin;
    }

    private function createRole(string $name): Role
    {
        return Role::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createPendingUser(): User
    {
        $user = User::factory()->create([
            'email' => fake()->unique()->safeEmail(),
            'is_active' => false,
            'account_status' => 'pending',
        ]);
        $application = ServantApplication::create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
        $user->update(['pending_application_id' => $application->id]);

        return $user->fresh();
    }
}
