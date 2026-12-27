<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('admin');

        $admin = User::query()->firstOrNew([
            'email' => config('admin.email', 'nuno.batista@nbtech.pt'),
        ]);

        $admin->name = config('admin.name', 'Admin NBTech');

        if (! $admin->exists || config('admin.force_reset_password', false)) {
            $password = config('admin.password');

            if (! is_string($password) || $password === '') {
                throw new RuntimeException('ADMIN_PASSWORD must be set.');
            }

            $admin->password = Hash::make($password);
        }

        $admin->save();

        $admin->syncRoles(['admin']);
    }
}
