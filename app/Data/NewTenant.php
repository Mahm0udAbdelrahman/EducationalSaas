<?php

namespace App\Data;

use App\Enums\TenantType;
use App\Models\Plan;
use App\Models\Tenant;
use App\Rules\EgyptianPhone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use SensitiveParameter;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Validated input for provisioning a tenant together with its owner account.
 */
final readonly class NewTenant
{
    /**
     * @param  list<string>  $domains
     */
    public function __construct(
        public string $id,
        public string $name,
        public TenantType $type,
        public array $domains,
        public string $ownerName,
        public string $ownerPhone,
        public ?string $ownerEmail,
        #[SensitiveParameter] public string $ownerPassword,
        public ?int $planId = null,
        public bool $startsWithTrial = true,
    ) {}

    /**
     * Validation rules shared by every entry point that creates tenants.
     *
     * The owner lives in a database that does not exist yet, so there is nothing to check uniqueness against.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/', Rule::unique(Tenant::class, 'id')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(TenantType::class)],
            'domains' => ['required', 'array', 'min:1'],
            'domains.*' => [
                'required',
                'string',
                'max:255',
                'distinct',
                Rule::unique(Domain::class, 'domain'),
                Rule::notIn(config('tenancy.central_domains')),
            ],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_phone' => ['required', 'string', new EgyptianPhone],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'owner_password' => ['required', 'string', Password::defaults()],
            'plan_id' => ['nullable', Rule::exists(Plan::class, 'id')],
            'starts_with_trial' => ['boolean'],
        ];
    }

    /**
     * @param  array{id: string, name: string, type: TenantType|string, domains: list<string>, owner_name: string, owner_phone: string, owner_email?: ?string, owner_password: string, plan_id?: int|string|null, starts_with_trial?: bool}  $validated
     */
    public static function fromValidated(#[SensitiveParameter] array $validated): self
    {
        return new self(
            id: $validated['id'],
            name: $validated['name'],
            type: $validated['type'] instanceof TenantType ? $validated['type'] : TenantType::from($validated['type']),
            domains: array_values($validated['domains']),
            ownerName: $validated['owner_name'],
            ownerPhone: $validated['owner_phone'],
            ownerEmail: $validated['owner_email'] ?? null,
            ownerPassword: $validated['owner_password'],
            planId: filled($validated['plan_id'] ?? null) ? (int) $validated['plan_id'] : null,
            startsWithTrial: (bool) ($validated['starts_with_trial'] ?? true),
        );
    }
}
