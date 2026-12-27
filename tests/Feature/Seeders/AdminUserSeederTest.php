<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_seeder_preserves_existing_password_by_default(): void
    {
        Role::findOrCreate('admin');
        config([
            'admin.email' => 'nuno.batista@nbtech.pt',
            'admin.password' => null,
            'admin.force_reset_password' => false,
        ]);

        $user = User::query()->create([
            'name' => 'Admin NBTech',
            'email' => 'nuno.batista@nbtech.pt',
            'password' => Hash::make('old-password'),
        ]);

        $this->seed(AdminUserSeeder::class);

        $user->refresh();

        $this->assertTrue(Hash::check('old-password', $user->password));
        $this->assertTrue($user->hasRole('admin'));
    }

    public function test_admin_user_seeder_creates_admin_with_configured_password(): void
    {
        Role::findOrCreate('admin');
        config([
            'admin.email' => 'nuno.batista@nbtech.pt',
            'admin.name' => 'Admin NBTech',
            'admin.password' => 'UmaPasswordForte!2026',
            'admin.force_reset_password' => false,
        ]);

        app(AdminUserSeeder::class)->run();

        $user = User::query()->where('email', 'nuno.batista@nbtech.pt')->firstOrFail();

        $this->assertTrue(Hash::check('UmaPasswordForte!2026', $user->password));
        $this->assertTrue($user->hasRole('admin'));
    }

    public function test_admin_user_seeder_requires_password_for_new_admin(): void
    {
        Role::findOrCreate('admin');
        config([
            'admin.email' => 'nuno.batista@nbtech.pt',
            'admin.password' => null,
            'admin.force_reset_password' => false,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD must be set.');

        app(AdminUserSeeder::class)->run();
    }

    public function test_admin_user_seeder_requires_password_in_production_for_new_admin(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'admin.email' => 'nuno.batista@nbtech.pt',
            'admin.password' => null,
            'admin.force_reset_password' => false,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD must be set.');

        app(AdminUserSeeder::class)->run();
    }
}
