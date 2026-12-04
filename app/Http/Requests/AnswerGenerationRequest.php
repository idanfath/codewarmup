<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnswerGenerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is checked in the controller, which answers a 404 for others.
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $count = count($this->route('generation')->questions ?? []);

        return [
            'answers' => ['required', 'array', "size:{$count}"],
            'answers.*' => ['required', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answers.*.required' => 'Jawab semua pertanyaannya dulu.',
            'answers.*.max' => 'Jawabannya maksimal 300 karakter.',
        ];
    }
}
