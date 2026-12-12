<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * There is no public registration, so this is how the first administrator gets in.
 */
class CreateUser extends Command
{
    protected $signature = 'user:create {name} {email} {--role=admin : The role to assign}';

    protected $description = 'Create a user account with a role';

    public function handle(): int
    {
        $validator = Validator::make([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'role' => $this->option('role'),
            'password' => $this->secret('Password'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'role' => ['required', 'exists:roles,name'],
            'password' => ['required', 'string', Password::defaults()],
        ], [
            'role.exists' => 'That role does not exist. Run "php artisan db:seed --class=RolesAndPermissionsSeeder" first.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $input = $validator->validated();

        User::query()
            ->create(['name' => $input['name'], 'email' => $input['email'], 'password' => Hash::make($input['password'])])
            ->assignRole($input['role']);

        $this->info("{$input['email']} created with the {$input['role']} role.");

        return self::SUCCESS;
    }
}
