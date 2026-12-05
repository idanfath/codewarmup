<?php

namespace App\Http\Requests;

use App\Enums\ProgrammingLanguage;
use App\Models\GenerationJob;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * "Buat ulang" on an ended generation: a new job with the same materials,
 * and the description, language and web search choice as edited on the page. Without
 * fields it repeats the old request as it was.
 */
class RetryGenerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->generation());

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'description' => ['sometimes', 'nullable', 'string', 'max:'.StoreGenerationRequest::MAX_DESCRIPTION],
            'web_search' => ['sometimes', 'boolean'],
            'language' => ['sometimes', Rule::enum(ProgrammingLanguage::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.max' => 'Deskripsinya maksimal '.StoreGenerationRequest::MAX_DESCRIPTION.' karakter.',
        ];
    }

    /**
     * A description is needed unless the old generation has materials.
     */
    public function after(): array
    {
        return [function ($validator): void {
            if (trim($this->description()) === '' && $this->generation()->materials()->doesntExist()) {
                $validator->errors()->add('description', 'Tulis dulu soal seperti apa yang kamu mau.');
            }
        }];
    }

    public function description(): string
    {
        return trim((string) ($this->has('description') ? $this->input('description') : $this->generation()->description));
    }

    public function webSearch(): bool
    {
        return $this->has('web_search') ? $this->boolean('web_search') : $this->generation()->web_search;
    }

    public function language(): ProgrammingLanguage
    {
        return $this->enum('language', ProgrammingLanguage::class) ?? $this->generation()->language;
    }

    public function generation(): GenerationJob
    {
        return $this->route('generation');
    }
}
