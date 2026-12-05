<?php

namespace App\Ai\Tools;

use App\Enums\GenerationStep;
use App\Enums\ProgrammingLanguage;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;
use App\Services\Generation\GenerationRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Runs code in the same sandbox the judge uses, so the agent can try its
 * solutions (in the problem's language) and generators (Python) before
 * submitting.
 */
class RunCode implements Tool
{
    private const STDOUT_CLIP = 4000;

    private const STDERR_CLIP = 2000;

    public function __construct(
        private readonly GenerationRun $run,
        private readonly CodeRunner $runner,
    ) {}

    public function name(): string
    {
        return 'run_code';
    }

    public function description(): Stringable|string
    {
        return 'Run a single-file program in the judge sandbox (no network, 3 s) and get its status, time, stdout and stderr. '
            .'Use it to check solutions, generators and edge cases before submitting.';
    }

    public function handle(Request $request): Stringable|string
    {
        $this->run->progress(GenerationStep::TestingCode);
        $language = ProgrammingLanguage::tryFrom((string) $request->string('language')) ?? ProgrammingLanguage::Python;
        $line = $this->run->note('run', "Menjalankan kode {$language->label()}");

        try {
            $result = $this->runner->run($language, (string) $request->string('code'), (string) $request->string('stdin'));
        } catch (RunnerUnavailable) {
            $this->run->runnerUnavailable = true;
            $this->run->finish($line, 'run', 'Sandbox tidak bisa dihubungi', 'fail');

            return 'The sandbox is unavailable; the generation stops here.';
        }

        $this->run->finish($line, 'run', ...$this->outcome($language, $result));

        return implode("\n", array_filter([
            "status: {$result->status->value}",
            $result->timeMs !== null ? "time_ms: {$result->timeMs}" : null,
            'stdout:'.PHP_EOL.$this->clip($result->stdout, self::STDOUT_CLIP),
            $result->stderr !== '' ? 'stderr:'.PHP_EOL.$this->clip($result->stderr, self::STDERR_CLIP) : null,
        ]));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->enum(ProgrammingLanguage::values())->description('Defaults to python (generators are always Python).'),
            'code' => $schema->string()->description('The full source file.')->required(),
            'stdin' => $schema->string()->description('Standard input for the program.'),
        ];
    }

    private function clip(string $text, int $length): string
    {
        return strlen($text) > $length
            ? substr($text, 0, $length)."\n… (".(strlen($text) - $length).' more bytes)'
            : $text;
    }

    /**
     * The activity line for a run: how it ended, in Indonesian.
     *
     * @return array{0: string, 1: string}
     */
    private function outcome(ProgrammingLanguage $language, RunResult $result): array
    {
        $name = "Kode {$language->label()}";

        return match ($result->status) {
            RunStatus::Ok => ["{$name} selesai".($result->timeMs !== null ? ' ('.$result->timeMs.' ms)' : ''), 'ok'],
            RunStatus::Timeout => ["{$name} melewati batas waktu", 'fail'],
            RunStatus::CompileError => ["{$name} gagal dikompilasi", 'fail'],
            RunStatus::RuntimeError => ["{$name} error", 'fail'],
            RunStatus::MemoryLimit => ["{$name} kehabisan memori", 'fail'],
            RunStatus::OutputLimit => ["Output {$name} terlalu besar", 'fail'],
        };
    }
}
