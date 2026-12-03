<?php

namespace Tests\Feature\Database\Seeders;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_existing_roles_without_inventing_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseCount('roles', 2);
        $this->assertDatabaseHas('roles', ['name' => 'Admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('roles', ['name' => 'Servant', 'guard_name' => 'web']);
        $this->assertDatabaseCount('permissions', 0);

        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseCount('roles', 2);
        $this->assertDatabaseCount('permissions', 0);
    }
}
