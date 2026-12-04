<?php

namespace App\Console\Commands;

use App\Enums\ProgrammingLanguage;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunStatus;
use App\Services\Judging\OutputMatcher;
use Database\Seeders\ProblemSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Runs each seed problem's Python reference on every test and its brute force
 * on the small tests through the real runner, the same checks SRS 6.4 asks of
 * generated problems. Needs a reachable Piston.
 */
#[Signature('problems:verify-seeds')]
#[Description('Check the seed problems against their reference and brute-force solutions on the code runner.')]
class VerifySeedProblems extends Command
{
    public function handle(CodeRunner $runner): int
    {
        $failures = 0;

        foreach (ProblemSeeder::problems() as $seed) {
            $attributes = $seed->attributes();
            $slowest = 0;

            foreach ($seed->testCases() as $i => $case) {
                $checks = ['reference' => $attributes['reference_solution']];

                if ($case['is_small'] && $attributes['brute_force_solution']) {
                    $checks['brute force'] = $attributes['brute_force_solution'];
                }

                foreach ($checks as $label => $code) {
                    $result = $runner->run(ProgrammingLanguage::Python, $code, $case['input']);

                    if ($label === 'reference') {
                        $slowest = max($slowest, $result->timeMs ?? 0);
                    }

                    if ($result->status !== RunStatus::Ok || ! OutputMatcher::matches($case['expected_output'], $result->stdout)) {
                        $failures++;
                        $this->error(sprintf(
                            '%s, test %d, %s: %s, expected %s, got %s %s',
                            $attributes['title'], $i + 1, $label, $result->status->value,
                            trim(substr($case['expected_output'], 0, 40)),
                            trim(substr($result->stdout, 0, 40)),
                            trim(substr($result->stderr, 0, 120)),
                        ));
                    }
                }
            }

            $this->line(sprintf(
                '%s: %d tests, slowest reference %d ms (time limit %d ms)',
                $attributes['title'], count($seed->testCases()), $slowest, $attributes['time_limit_ms'],
            ));
        }

        if ($failures > 0) {
            $this->error("{$failures} check(s) failed.");

            return self::FAILURE;
        }

        $this->info('All seed problems verified.');

        return self::SUCCESS;
    }
}
