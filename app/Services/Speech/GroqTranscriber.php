<?php

namespace App\Services\Speech;

use App\Models\User;
use App\Services\Ai\AiUsageRecorder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Speech to text through Groq's Whisper endpoint (SRS F-18).
 *
 * The audio is sent straight from the upload's temp file and never stored.
 */
class GroqTranscriber
{
    private const ENDPOINT = 'https://api.groq.com/openai/v1/audio/transcriptions';

    /** Users speak Indonesian; English coding terms still come out as spoken. */
    private const LANGUAGE = 'id';

    /**
     * Not an instruction: Whisper treats this as earlier speech and copies its
     * spelling and style (Indonesian sentences with English coding terms).
     */
    private const VOCABULARY_HINT = 'Buat soal tentang array, string, rekursi, linked list, stack, queue, '
        .'binary search, dynamic programming, graph, BFS, DFS, sorting, hash map. '
        .'Bahasa Python, C++, Java, JavaScript, C, Go.';

    /** Groq picks the decoder from the file name, so the extension must be one it knows. */
    private const EXTENSIONS = [
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'audio/mp4' => 'm4a',
        'video/mp4' => 'mp4',
        'audio/x-m4a' => 'm4a',
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
    ];

    public function __construct(private readonly AiUsageRecorder $usage) {}

    public static function isConfigured(): bool
    {
        return filled(config('ai.roles.transcribe.key'));
    }

    /**
     * @throws TranscriptionFailed
     */
    public function transcribe(UploadedFile $audio, ?User $user = null): string
    {
        if (! self::isConfigured()) {
            throw new TranscriptionFailed('Groq API key is not set.');
        }

        $extension = self::EXTENSIONS[$audio->getMimeType()] ?? 'webm';

        try {
            $response = Http::withToken(config('ai.roles.transcribe.key'))
                ->timeout(30)
                ->attach('file', fopen($audio->getRealPath(), 'r'), "recording.{$extension}")
                ->post(self::ENDPOINT, [
                    'model' => config('ai.roles.transcribe.model'),
                    'language' => self::LANGUAGE,
                    'prompt' => self::VOCABULARY_HINT,
                    // verbose_json adds the audio duration, which Groq bills by.
                    'response_format' => 'verbose_json',
                    'temperature' => 0,
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new TranscriptionFailed('Groq transcription request failed.', previous: $e);
        }

        $this->usage->transcription((string) config('ai.roles.transcribe.model'), (float) $response->json('duration', 0), $user);

        return trim((string) $response->json('text'));
    }
}
