<?php

namespace App\Ai\Tools;

use App\Enums\Difficulty;
use App\Enums\GenerationStep;
use App\Enums\ProgrammingLanguage;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\Generation\DraftValidator;
use App\Services\Generation\GenerationRun;
use App\Services\Generation\ProblemDraft;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Sends the draft through validation (SRS 6.4). A pass ends the run; a
 * failure returns the details for a fix, up to the submission limit.
 */
class SubmitProblem implements Tool
{
    public function __construct(
        private readonly GenerationRun $run,
        private readonly DraftValidator $validator,
    ) {}

    public function name(): string
    {
        return 'submit_problem';
    }

    public function description(): Stringable|string
    {
        return sprintf(
            'Submit the finished problem for validation. The reference runs on every test (twice), the brute force on the small tests and then on the large ones under the time limit (it must pass them on easy, time out on at least one on medium or hard), '
            .'and the hints and similarity to the user\'s earlier problems are checked. You get either a pass (done) or every failure to fix. '
            .'You have %d submission(s) left; test with run_python first.',
            $this->run->submissionsLeft(),
        );
    }

    public function handle(Request $request): Stringable|string
    {
        if ($this->run->submissionsLeft() === 0) {
            return 'No submissions left.';
        }

        $this->run->progress(GenerationStep::Validating);
        $attempt = $this->run->job->submissions + 1;
        $line = $this->run->note('validate', "Validasi percobaan {$attempt} di sandbox");

        $draft = ProblemDraft::fromArray($request->all());

        try {
            $validation = $this->validator->validate($draft, $this->run->job->user);
        } catch (RunnerUnavailable) {
            $this->run->runnerUnavailable = true;
            $this->run->finish($line, 'validate', 'Sandbox tidak bisa dihubungi', 'fail');

            return 'The sandbox is unavailable; the generation stops here.';
        }

        $this->run->job->update([
            'submissions' => $this->run->job->submissions + 1,
            'last_draft' => $draft->toArray(),
            'validation_log' => [...($this->run->job->validation_log ?? []), $validation->toLog()],
        ]);

        if ($validation->passed()) {
            $this->run->finish($line, 'validate', "Percobaan {$attempt} lolos validasi", 'ok');

            if ($draft->editorLanguage !== null) {
                $this->run->note('language', 'Editor diatur ke '.$draft->editorLanguage->label()
                    .($draft->editorLanguageReason !== '' ? ": {$draft->editorLanguageReason}" : ''));
            }

            $this->run->passedDraft = $draft;
            $this->run->passedValidation = $validation;

            return $validation->feedback().' The problem will be published. Stop here.';
        }

        $count = count($validation->failures);
        $this->run->finish($line, 'validate', "Percobaan {$attempt} belum lolos: {$count} hal perlu diperbaiki", 'fail');
        $left = $this->run->submissionsLeft();

        return $validation->feedback()."\n".($left > 0
            ? "{$left} submission(s) left."
            : 'No submissions left; the generation has failed.');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Short Indonesian title.')->required(),
            'difficulty' => $schema->string()->enum(Difficulty::values())->required(),
            'topics' => $schema->array()->min(1)->max(4)->items($schema->string())->description('E.g. Array, Hashing, Two Pointers.')->required(),
            'idea_summary' => $schema->string()->description('One Indonesian sentence: the core task, for the duplicate list.')->required(),
            'statement_md' => $schema->string()->description('Indonesian markdown: story/task, then "## Format Input", "## Format Output", "## Batasan". No sample input/output; the first two tests are shown as examples.')->required(),
            'hints' => $schema->array()->min(3)->max(3)->items($schema->string())->description('Three progressive Indonesian hints, no code.')->required(),
            'editorial_md' => $schema->string()->description('Indonesian markdown editorial: idea, why it works, complexity.')->required(),
            'reference_solution' => $schema->string()->description('Optimal Python 3 solution reading stdin, printing stdout.')->required(),
            'brute_force_solution' => $schema->string()->description('Separate, obviously correct slow Python 3 solution.')->required(),
            'tests' => $schema->array()->min(8)->max(15)->items($schema->object([
                'input' => $schema->string()->description('Literal stdin. Use this or generator.'),
                'generator' => $schema->string()->description('Python 3 script that prints the stdin, for large cases. Seed any randomness.'),
                'small' => $schema->boolean()->description('Small enough for the brute force.')->required(),
            ]))->description('8–15 tests; at least 5 small; the first two are small examples; include minimum and maximum cases.')->required(),
            'editor_language' => $schema->string()->enum(ProgrammingLanguage::values())
                ->description('Only when the request or material clearly uses exactly one of these languages: the editor opens in it. Omit otherwise.'),
            'editor_language_reason' => $schema->string()->description('With editor_language: a short Indonesian reason shown to the user, e.g. "materimu memakai C++".'),
        ];
    }
}
