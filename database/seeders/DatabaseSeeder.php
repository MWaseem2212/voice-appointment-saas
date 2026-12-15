<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first admin account (email and password come from config/saas.php, i.e. .env).
     * Change the password after the first login.
     */
    public function run(): void
    {
        $email = mb_strtolower(trim(config('saas.admin_email')));
        $admin = User::firstOrNew(['email' => $email]);
        $admin->name     = $admin->exists ? $admin->name : 'Admin';
        $admin->password = config('saas.admin_password');
        $admin->forceFill(['role' => User::ADMIN, 'clinic_id' => null, 'email_canonical' => User::canonicalEmail($email)])->save();
    }
}
