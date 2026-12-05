<?php

namespace App\Http\Requests;

use App\Enums\ProgrammingLanguage;
use App\Services\Materials\MaterialPages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGenerationRequest extends FormRequest
{
    public const MAX_DESCRIPTION = 500;

    public const MAX_FILES = 5;

    public const MAX_PDF_KB = 10 * 1024;

    public const MAX_PHOTO_KB = 5 * 1024;

    /** Across all PDFs of one generation: LlamaParse bills per page. */
    public const MAX_PDF_PAGES = 80;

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
            'materials.*' => ['file', 'mimetypes:'.implode(',', self::MIME_TYPES), 'max:'.self::MAX_PDF_KB],
            'web_search' => ['sometimes', 'boolean'],
            'language' => ['sometimes', Rule::enum(ProgrammingLanguage::class)],
        ];
    }

    /**
     * Per-type size limits, then the total PDF page count. Runs only when
     * the basic rules passed, so every material is a readable upload here.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $pages = 0;

            /** @var UploadedFile $file */
            foreach ($this->file('materials', []) as $index => $file) {
                if ($file->getMimeType() !== 'application/pdf') {
                    if ($file->getSize() > self::MAX_PHOTO_KB * 1024) {
                        $validator->errors()->add("materials.{$index}", self::sizeMessage());
                    }

                    continue;
                }

                $count = app(MaterialPages::class)->pdfPageCount($file->getRealPath());

                if ($count === null) {
                    $validator->errors()->add("materials.{$index}", "PDF {$file->getClientOriginalName()} tidak bisa dibuka. Coba ekspor ulang file-nya.");

                    continue;
                }

                $pages += $count;
            }

            if ($pages > self::MAX_PDF_PAGES) {
                $validator->errors()->add('materials', 'Total halaman PDF maksimal '.self::MAX_PDF_PAGES." (sekarang {$pages}). Unggah bab yang relevan saja.");
            }
        }];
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
            'materials.*.max' => self::sizeMessage(),
            'materials.*.file' => 'File materi gagal diunggah. Coba lagi.',
        ];
    }

    /** The chosen language, else the user's default from settings. */
    public function language(): ProgrammingLanguage
    {
        return $this->enum('language', ProgrammingLanguage::class)
            ?? $this->user()->default_language
            ?? ProgrammingLanguage::from(ProgrammingLanguage::defaultValue());
    }

    private static function sizeMessage(): string
    {
        return 'File terlalu besar. PDF maksimal '.(self::MAX_PDF_KB / 1024).' MB, foto maksimal '.(self::MAX_PHOTO_KB / 1024).' MB.';
    }
}
