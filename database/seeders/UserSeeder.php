<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $credentials = config('crm.seed_user', []);
        $email = trim((string) ($credentials['email'] ?? ''));

        if ($email === '') {
            $this->command?->warn('CRM user seeding skipped. Set CRM_SEED_USER_NAME, CRM_SEED_USER_EMAIL, and CRM_SEED_USER_PASSWORD to create an internal user.');
            return;
        }

        $data = [
            'name' => trim((string) ($credentials['name'] ?? '')),
            'email' => $email,
            'password' => (string) ($credentials['password'] ?? ''),
            'role' => (string) ($credentials['role'] ?? 'administrator'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12'],
            'role' => ['required', 'in:administrator,sales,accounts'],
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $role = Role::query()->where('slug', $data['role'])->first();
        if (! $role) {
            throw new \RuntimeException('CRM roles were not seeded. Run the DatabaseSeeder before UserSeeder.');
        }

        $user = User::query()->firstOrNew(['email' => $data['email']]);
        $isNewUser = ! $user->exists;
        $user->name = $data['name'];
        $user->role()->associate($role);
        $user->status = 'active';

        // Never reset an existing user's password by rerunning a seeder.
        if ($isNewUser) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        $this->command?->info("CRM user {$data['email']} is ready with the {$data['role']} role.");
    }
}