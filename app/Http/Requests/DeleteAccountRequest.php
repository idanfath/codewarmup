<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteAccountRequest extends FormRequest
{
    public const CONFIRMATION_WORD = 'HAPUS';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (filled($this->user()?->password)) {
            return [
                'password' => ['required', 'string', 'current_password'],
            ];
        }

        return [
            'confirmation' => ['required', 'string', Rule::in([self::CONFIRMATION_WORD])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.current_password' => 'Password salah.',
            'confirmation.in' => 'Ketik HAPUS untuk mengonfirmasi.',
        ];
    }
}
