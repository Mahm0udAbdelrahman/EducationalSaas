<?php

namespace App\Http\Requests;

use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;

class RequestLoginCodeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => EgyptianPhone::normalize($this->input('phone'))]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new EgyptianPhone],
        ];
    }

    public function attributes(): array
    {
        return ['phone' => __('Mobile number')];
    }
}
