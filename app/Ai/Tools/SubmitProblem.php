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
            .'You have %d submission(s) left; test with run_code first.',
            $this->run->submissionsLeft(),
        );
    }

    public function handle(Request $request): Stringable|string
    {
        if ($this->run->submissionsLeft() === 0) {
            return 'No submissions left.';
        }

        $job = $this->run->job;
        $draft = ProblemDraft::fromArray($request->all(), $job->language);

        // The user picked the language; only their answer to a question may change it.
        if ($draft->language !== $job->language && $job->question_rounds === null) {
            return "Not submitted: the user chose {$job->language->label()}. Write both solutions and the starter in {$job->language->label()}, "
                .'or, if the request clearly needs another language, ask the user first with ask_user.';
        }

        $this->run->progress(GenerationStep::Validating);
        $attempt = $job->submissions + 1;
        $line = $this->run->note('validate', "Validasi percobaan {$attempt} di sandbox");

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

            if ($draft->language !== $job->language) {
                $this->run->note('language', "Bahasa soal diganti ke {$draft->language->label()} sesuai jawabanmu");
            }

            if (trim($draft->starterCode) !== '' && $validation->starterCode === null) {
                $this->run->note('write', 'Starter code dari AI tidak lolos cek, editor memakai template bawaan');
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
            'language' => $schema->string()->enum(ProgrammingLanguage::values())
                ->description('The problem\'s language: the one the user chose, unless they agreed to another in ask_user.')->required(),
            'reference_solution' => $schema->string()->description('Efficient solution in the problem\'s language, reading stdin, printing stdout.')->required(),
            'brute_force_solution' => $schema->string()->description('Separate, obviously correct naive solution in the problem\'s language.')->required(),
            'starter_code' => $schema->string()->description('Starter for the student in the problem\'s language: reads the input into plain variables as the format describes, then leaves a comment where the solution goes. No solution logic and no telling data structure choices.'),
            'tests' => $schema->array()->min(8)->max(15)->items($schema->object([
                'input' => $schema->string()->description('Literal stdin. Use this or generator.'),
                'generator' => $schema->string()->description('Python 3 script that prints the stdin, for large cases. Seed any randomness.'),
                'small' => $schema->boolean()->description('Small enough for the brute force.')->required(),
            ]))->description('8–15 tests; at least 5 small; the first two are small examples; include minimum and maximum cases.')->required(),
        ];
    }
}
