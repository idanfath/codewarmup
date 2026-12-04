<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGenerationRequest extends FormRequest
{
    public const MAX_DESCRIPTION = 500;

    public const MAX_FILES = 5;

    public const MAX_FILE_KB = 20 * 1024;

    /** PDFs and the photo types the parser and the model both read. */
    public const MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];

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
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION, 'required_without:materials'],
            'materials' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'materials.*' => ['file', 'mimetypes:'.implode(',', self::MIME_TYPES), 'max:'.self::MAX_FILE_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required_without' => 'Tulis dulu soal seperti apa yang kamu mau, atau lampirkan materi.',
            'description.max' => 'Deskripsinya maksimal '.self::MAX_DESCRIPTION.' karakter.',
            'materials.max' => 'Maksimal '.self::MAX_FILES.' file materi.',
            'materials.*.mimetypes' => 'Materi harus PDF atau foto (JPG, PNG, WebP, HEIC).',
            'materials.*.max' => 'Ukuran tiap file maksimal 20 MB.',
            'materials.*.file' => 'File materi gagal diunggah. Coba lagi.',
        ];
    }
}
