<?php

namespace App\Console\Commands;

use App\Actions\Tenants\CreateTenant as CreateTenantAction;
use App\Data\NewTenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;

#[Signature('tenants:create
    {id : Unique slug, e.g. mostkbal (database becomes tenant_mostkbal)}
    {name : Display name of the center or teacher}
    {domains* : One or more domains, e.g. mostkbal.com mostkbal.localhost}
    {--type=center : center or teacher}
    {--owner-name= : Owner full name}
    {--owner-phone= : Owner Egyptian mobile number, used to sign in}
    {--owner-email= : Owner email (optional)}
    {--owner-password= : Owner password (prompted securely when omitted)}')]
#[Description('Create a new center or teacher with its own database, domains and owner account')]
class CreateTenant extends Command
{
    public function handle(CreateTenantAction $createTenant): int
    {
        $validator = Validator::make($this->payload(), NewTenant::rules(), [
            'id.regex' => 'The id may only contain lowercase letters, numbers and underscores.',
        ]);

        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn (string $error) => $this->components->error($error));

            return self::FAILURE;
        }

        $tenant = $createTenant->handle(NewTenant::fromValidated($validator->validated()));

        $this->components->info("Tenant [{$tenant->id}] is ready on: ".implode(', ', $this->argument('domains')));

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'id' => $this->argument('id'),
            'name' => $this->argument('name'),
            'type' => $this->option('type'),
            'domains' => $this->argument('domains'),
            'owner_name' => $this->option('owner-name'),
            'owner_phone' => $this->option('owner-phone'),
            'owner_email' => $this->option('owner-email'),
            'owner_password' => $this->option('owner-password') ?? password(label: 'Owner password', required: true),
        ];
    }
}
