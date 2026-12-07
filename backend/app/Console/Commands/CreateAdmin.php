<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates an admin from the server console. The password is read without echo
 * (or from STDIN with --password-stdin for automation) and never logged.
 */
class CreateAdmin extends Command
{
    protected $signature = 'trivcash:create-admin {email} {--name=} {--role=super_admin} {--password-stdin : Read the password from standard input}';

    protected $description = 'Create a TrivCash admin account (MFA enrolment is forced at first sign-in)';

    public function handle(): int
    {
        $this->callSilently('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);

        $email = mb_strtolower((string) $this->argument('email'));
        $name = $this->option('name') ?: $this->ask('Name');
        $password = $this->option('password-stdin') ? rtrim((string) stream_get_contents(STDIN), "\r\n") : $this->secret('Password (min 14 chars, mixed case, number, symbol)');

        $v = Validator::make(['email' => $email, 'name' => $name, 'password' => $password], [
            'email' => ['required', 'email', 'unique:admins,email'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', Password::min(14)->letters()->mixedCase()->numbers()->symbols()],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }
        $role = Role::where('key', $this->option('role'))->first();
        if (! $role) {
            $this->error('Unknown role. Available: '.Role::pluck('key')->implode(', '));

            return self::FAILURE;
        }

        $admin = Admin::create(['email' => $email, 'name' => $name, 'password' => $password, 'status' => 'active']);
        $admin->roles()->sync([$role->id]);
        app(AuditLogger::class)->log('admin.created_from_cli', $admin, ['role' => $role->key]);

        $this->info("Admin {$email} created with role {$role->key}. Sign in at /".config('trivcash.admin.path').'/login and enrol an authenticator app.');

        return self::SUCCESS;
    }
}
