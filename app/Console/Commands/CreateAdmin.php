<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

#[Signature('admins:create
    {name : Full name of the platform admin}
    {email : Login email}
    {--password= : Password (prompted securely when omitted)}')]
#[Description('Create a platform admin for the central admin panel')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $validator = Validator::make([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $this->option('password') ?? password(label: 'Password', required: true),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(Admin::class)],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn (string $error) => $this->components->error($error));

            return self::FAILURE;
        }

        $admin = Admin::create($validator->validated());

        $this->components->info("Admin [{$admin->email}] created. Sign in at ".url('/admin'));

        return self::SUCCESS;
    }
}
