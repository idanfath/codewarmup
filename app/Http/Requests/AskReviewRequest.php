<?php

namespace App\Http\Requests;

use App\Services\Review\ReviewChatService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** A question in the AI review chat of a finished attempt. */
class AskReviewRequest extends FormRequest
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
            'question' => ['required', 'string', 'max:'.ReviewChatService::MAX_QUESTION_CHARS],
            'web_search' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'question.required' => 'Tulis pertanyaanmu dulu.',
            'question.max' => 'Pertanyaan terlalu panjang, maksimal :max karakter.',
        ];
    }

    public function question(): string
    {
        return trim((string) $this->validated('question'));
    }
}
