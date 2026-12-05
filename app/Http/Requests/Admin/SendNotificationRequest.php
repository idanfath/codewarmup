<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** A notification from the admin area: to every user, or to some by email. */
class SendNotificationRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'target' => ['required', 'in:everyone,users'],
            'emails' => ['required_if:target,users', 'nullable', 'string', 'max:5000'],
            'action_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/|https:\/\/)/'],
            'action_label' => ['nullable', 'required_with:action_url', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'body.required' => 'Isi pesan wajib diisi.',
            'emails.required_if' => 'Tulis email penerimanya.',
            'action_url.regex' => 'Link harus diawali / (halaman di aplikasi) atau https://.',
            'action_label.required_with' => 'Tulis label tombolnya.',
        ];
    }

    /**
     * @return list<string>
     */
    public function emails(): array
    {
        return collect(preg_split('/[\s,;]+/', mb_strtolower((string) $this->input('emails'))))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('target') === 'users' && count($this->emails()) > 200) {
                    $validator->errors()->add('emails', 'Paling banyak 200 email sekali kirim.');
                }
            },
        ];
    }
}
