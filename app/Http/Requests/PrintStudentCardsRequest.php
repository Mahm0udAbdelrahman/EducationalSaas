<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PrintStudentCardsRequest extends FormRequest
{
    /**
     * Cards go to whoever may see the students list.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Student::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
        ];
    }

    /**
     * @return list<int>
     */
    public function studentIds(): array
    {
        return array_map(intval(...), $this->validated('ids'));
    }
}
