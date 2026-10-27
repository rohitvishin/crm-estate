<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateCrmUser extends Command
{
    protected $signature = 'crm:user-create {email} {--role= : administrator, sales, or accounts}';
    protected $description = 'Create or assign an internal CRM user without public registration';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $name = $this->ask('User name');
        $role = strtolower((string) ($this->option('role') ?: $this->choice('Role', ['administrator', 'sales', 'accounts'])));
        if (! in_array($role, ['administrator', 'sales', 'accounts'], true)) {
            $this->error('Role must be administrator, sales, or accounts.');
            return self::FAILURE;
        }
        $password = $this->secret('Password');
        if (! $password || strlen($password) < 12) {
            $this->error('Password must contain at least 12 characters.');
            return self::FAILURE;
        }

        $roleId = DB::table('roles')->where('slug', $role)->value('id');
        if (! $roleId) {
            $this->error('Roles are missing. Run php artisan db:seed first.');
            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = Hash::make($password);
        $user->role_id = $roleId;
        $user->status = 'active';
        $user->save();

        $this->info("Internal user {$email} assigned the {$role} role.");
        return self::SUCCESS;
    }
}