<?php

namespace App\Services\Materials;

use App\Enums\MaterialParseStatus;
use App\Models\GenerationJob;
use App\Models\Material;
use App\Services\Ai\AiUsageRecorder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores uploads once per content hash and parses them once (SRS 6.2, NF-07).
 */
class MaterialStore
{
    public function __construct(
        private readonly MaterialParser $parser,
        private readonly AiUsageRecorder $usage,
    ) {}

    /**
     * The material for these bytes: the existing one, or a new pending one.
     */
    public function store(UploadedFile $file): Material
    {
        $hash = hash_file('sha256', $file->getRealPath());

        if ($existing = Material::firstWhere('file_hash', $hash)) {
            return $existing;
        }

        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $path = $file->storeAs('materials', "{$hash}.{$extension}", Material::DISK);

        try {
            return Material::create([
                'file_hash' => $hash,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'storage_path' => $path,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The same file uploaded twice at once; both point at the same path.
            return Material::where('file_hash', $hash)->sole();
        }
    }

    /**
     * Parses the job's materials that have no parse yet. A file that fails
     * becomes a warning; the generation goes on without it (6.2 step 4).
     */
    public function parse(GenerationJob $job): void
    {
        $failed = [];

        foreach ($job->materials as $material) {
            if ($material->parse_status === MaterialParseStatus::Pending) {
                try {
                    $pages = $this->parser->parse(
                        Storage::disk(Material::DISK)->path($material->storage_path),
                        $material->mime_type,
                        $material->pivot->file_name,
                    );
                    $material->update(['parse_status' => MaterialParseStatus::Parsed, 'pages' => $pages, 'parse_error' => null]);

                    if (config('ai.parser.driver') === 'llamaparse') {
                        $this->usage->materialParse((string) config('ai.parser.llamaparse.tier'), count($pages), $job->user, $job);
                    }
                } catch (MaterialParseFailed $e) {
                    report($e);
                    $material->update(['parse_status' => MaterialParseStatus::Failed, 'parse_error' => mb_substr($e->getMessage(), 0, 500)]);
                }
            }

            if ($material->parse_status === MaterialParseStatus::Failed) {
                $failed[] = $material->pivot->file_name;
            }
        }

        if ($failed !== []) {
            $job->update(['warnings' => [...($job->warnings ?? []), ...array_map(fn (string $name): array => ['type' => 'parse_failed', 'file' => $name], $failed)]]);
        }
    }
}
