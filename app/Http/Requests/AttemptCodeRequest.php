<?php

namespace App\Http\Requests;

use App\Enums\ProgrammingLanguage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Language + code sent by the problem page (autosave, Jalankan, Submit). */
class AttemptCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Through the gate so another user's attempt is a 404, not a 403.
        Gate::authorize('update', $this->route('attempt'));

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'language' => ['required', Rule::enum(ProgrammingLanguage::class)],
            'code' => [$this->routeIs('app.attempts.draft') ? 'present' : 'required', 'nullable', 'string', 'max:65536'],
        ];
    }

    public function language(): ProgrammingLanguage
    {
        return ProgrammingLanguage::from($this->validated('language'));
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kodenya masih kosong.',
            'code.max' => 'Kodenya terlalu panjang (maksimal 64 KB).',
        ];
    }
}
