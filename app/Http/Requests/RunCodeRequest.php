<?php

namespace App\Http\Requests;

use App\Enums\ProgrammingLanguage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RunCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'language' => ['required', Rule::enum(ProgrammingLanguage::class)],
            'code' => ['required', 'string', 'max:65536'],
            'stdin' => ['nullable', 'string', 'max:65536'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kodenya masih kosong.',
            'code.max' => 'Kodenya terlalu panjang (maksimal 64 KB).',
            'stdin.max' => 'Input terlalu panjang (maksimal 64 KB).',
        ];
    }
}
