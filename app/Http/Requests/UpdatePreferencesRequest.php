<?php

namespace App\Http\Requests;

use App\Enums\ProgrammingLanguage;
use App\Enums\Theme;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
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
            'theme' => ['required_without:default_language', Rule::enum(Theme::class)],
            'default_language' => ['required_without:theme', Rule::enum(ProgrammingLanguage::class)],
        ];
    }
}
