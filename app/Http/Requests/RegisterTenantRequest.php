<?php

namespace App\Http\Requests;

use App\Data\NewTenant;
use App\Models\Plan;
use App\Models\Tenant;
use App\Rules\EgyptianPhone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * A teacher or center signing themselves up. The chosen subdomain becomes both the platform's
 * address and its identifier, so it is checked against both.
 */
class RegisterTenantRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'subdomain' => Str::lower(trim((string) $this->input('subdomain'))),
            'owner_phone' => EgyptianPhone::normalize($this->input('owner_phone')),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = NewTenant::rules();

        return [
            'name' => $rules['name'],
            'type' => $rules['type'],
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::notIn(config('signup.reserved_subdomains')),
                function (string $attribute, string $value, Closure $fail): void {
                    if (Domain::query()->where('domain', $this->domain())->exists() || Tenant::query()->whereKey($this->tenantId())->exists()) {
                        $fail(__('This address is already taken.'));
                    }
                },
            ],
            'plan_id' => ['nullable', Rule::exists(Plan::class, 'id')->where('is_active', true)],
            'owner_name' => $rules['owner_name'],
            'owner_phone' => $rules['owner_phone'],
            'owner_email' => $rules['owner_email'],
            'owner_password' => [...$rules['owner_password'], 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('Platform name'),
            'type' => __('Type'),
            'subdomain' => __('Address'),
            'owner_name' => __('Your name'),
            'owner_phone' => __('Mobile number'),
            'owner_email' => __('Email'),
            'owner_password' => __('Password'),
            'terms' => __('Terms of service'),
        ];
    }

    public function domain(): string
    {
        return $this->input('subdomain').'.'.config('signup.base_domain');
    }

    public function tenantId(): string
    {
        return str_replace('-', '_', (string) $this->input('subdomain'));
    }

    public function toNewTenant(): NewTenant
    {
        $validated = $this->validated();

        return NewTenant::fromValidated([
            ...$validated,
            'id' => $this->tenantId(),
            'domains' => [$this->domain()],
            'starts_with_trial' => true,
        ]);
    }
}
