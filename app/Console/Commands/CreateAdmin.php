<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {password} {--name=Admin}';

    protected $description = 'Create (or reset) the admin account that manages all clinics';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $user  = User::firstOrNew(['email' => $email]);
        $user->name     = $user->exists ? $user->name : $this->option('name');
        $user->password = $this->argument('password');
        $user->forceFill(['role' => User::ADMIN, 'clinic_id' => null, 'email_canonical' => User::canonicalEmail($email)])->save();

        $this->info('Admin ready: ' . $user->email);

        return self::SUCCESS;
    }
}
