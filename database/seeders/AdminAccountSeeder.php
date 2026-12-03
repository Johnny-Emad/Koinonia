<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class AdminAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminConfiguration = config('seeding.admin', []);
        $requiredKeys = ['name', 'email', 'password'];
        $missingKeys = array_filter(
            $requiredKeys,
            static fn (string $key): bool => ! is_string($adminConfiguration[$key] ?? null)
                || trim($adminConfiguration[$key]) === '',
        );

        if ($missingKeys !== []) {
            throw new RuntimeException(
                'Admin seeding requires ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD to be set in the environment.'
            );
        }

        $name = trim($adminConfiguration['name']);
        $email = trim($adminConfiguration['email']);
        $password = $adminConfiguration['password'];
        $phone = trim((string) ($adminConfiguration['phone'] ?? ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('ADMIN_EMAIL must contain a valid email address.');
        }

        if (strlen($password) < 11) {
            throw new RuntimeException('ADMIN_PASSWORD must be at least 11 characters long.');
        }

        $this->call(RolePermissionSeeder::class);

        DB::transaction(function () use ($name, $email, $password, $phone): void {
            $adminRole = Role::query()->where('name', 'Admin')->where('guard_name', 'web')->firstOrFail();
            $admin = User::query()->firstOrNew(['email' => $email]);

            if ($admin->exists && ! $admin->hasRole($adminRole)) {
                throw new RuntimeException(
                    'The configured ADMIN_EMAIL already belongs to a non-Admin account; refusing to grant Admin access.'
                );
            }

            if (! $admin->exists) {
                $attributes = [
                    'name' => $name,
                    'password' => Hash::make($password),
                    'is_active' => true,
                    'account_status' => 'active',
                ];

                if ($phone !== '') {
                    $attributes['phone'] = $phone;
                }

                $admin->forceFill($attributes)->save();
            }

            $admin->forceFill([
                'is_active' => true,
                'account_status' => 'active',
            ])->save();

            $admin->assignRole($adminRole);
        });
    }
}
