<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Service;
use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_requires_admin_environment_configuration_before_creating_an_account(): void
    {
        Config::set('seeding.admin', []);
        $caughtException = null;

        try {
            $this->seed(AdminAccountSeeder::class);
        } catch (RuntimeException $exception) {
            $caughtException = $exception;
        }

        $this->assertStringContainsString(
            'ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD',
            $caughtException?->getMessage() ?? '',
        );
        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_creates_an_active_admin_with_both_service_accesses(): void
    {
        $this->seed(CoreDataSeeder::class);
        $this->configureAdmin('سامح شوقي', 'Sameh@magrabi.com', 'Test@123456', '01006695980');

        $this->seed(AdminAccountSeeder::class);

        $admin = User::query()->where('email', 'Sameh@magrabi.com')->firstOrFail();
        $this->assertSame('سامح شوقي', $admin->name);
        $this->assertSame('01006695980', $admin->phone);
        $this->assertTrue($admin->is_active);
        $this->assertSame('active', $admin->account_status);
        $this->assertTrue($admin->isActiveAccount());
        $this->assertSame(['Admin'], $admin->getRoleNames()->all());
        $this->assertTrue($admin->hasServiceAccess((int) Service::query()->where('slug', 'preparatory')->value('id')));
        $this->assertTrue($admin->hasServiceAccess((int) Service::query()->where('slug', 'secondary')->value('id')));
        $this->assertDatabaseCount('service_user', 0);
        $this->assertTrue(Hash::check('Test@123456', $admin->password));

        $this->post(route('login'), [
            'email' => 'Sameh@magrabi.com',
            'password' => 'Test@123456',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->seed(AdminAccountSeeder::class);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_reseeding_does_not_replace_existing_admin_credentials(): void
    {
        $this->configureAdmin('Initial Admin', 'admin@example.test', 'StrongAdminPassword-2026!');
        $this->seed(AdminAccountSeeder::class);
        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $admin->forceFill([
            'name' => 'Existing Admin Name',
            'password' => Hash::make('ExistingStoredPassword-2026!'),
            'is_active' => false,
            'account_status' => 'deactivated',
        ])->save();
        $this->configureAdmin('Changed Config Name', 'admin@example.test', 'DifferentAdminPassword-2026!');

        $this->seed(AdminAccountSeeder::class);

        $admin->refresh();
        $this->assertSame('Existing Admin Name', $admin->name);
        $this->assertTrue(Hash::check('ExistingStoredPassword-2026!', $admin->password));
        $this->assertFalse(Hash::check('DifferentAdminPassword-2026!', $admin->password));
        $this->assertTrue($admin->is_active);
        $this->assertSame('active', $admin->account_status);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_refuses_to_promote_an_existing_non_admin_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $servant = User::factory()->create(['email' => 'existing@example.test']);
        $servant->assignRole(Role::query()->where('name', 'Servant')->firstOrFail());
        $this->configureAdmin('Existing Account', 'existing@example.test', 'StrongAdminPassword-2026!');
        $caughtException = null;

        try {
            $this->seed(AdminAccountSeeder::class);
        } catch (RuntimeException $exception) {
            $caughtException = $exception;
        }

        $this->assertStringContainsString(
            'refusing to grant Admin access',
            $caughtException?->getMessage() ?? '',
        );
        $this->assertSame(['Servant'], $servant->fresh()->getRoleNames()->all());
        $this->assertDatabaseCount('users', 1);
    }

    private function configureAdmin(string $name, string $email, string $password, ?string $phone = null): void
    {
        Config::set('seeding.admin', [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone' => $phone,
        ]);
    }
}
