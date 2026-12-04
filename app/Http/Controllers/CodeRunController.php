<?php

namespace App\Http\Controllers;

use App\Enums\ProgrammingLanguage;
use App\Http\Requests\RunCodeRequest;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use Illuminate\Http\JsonResponse;
use Inertia\Response;

/**
 * "Jalankan" with your own input (SRS F-25): raw stdout, stderr and time,
 * no verdict, no snapshot, no effect on any score.
 */
class CodeRunController extends Controller
{
    public function editor(): Response
    {
        return inertia('app/editor');
    }

    public function store(RunCodeRequest $request, CodeRunner $runner): JsonResponse
    {
        try {
            $result = $runner->run(
                ProgrammingLanguage::from($request->validated('language')),
                $request->validated('code'),
                (string) $request->validated('stdin', ''),
            );
        } catch (RunnerUnavailable $e) {
            report($e);

            return response()->json(['message' => 'Runner sedang tidak bisa dihubungi. Coba lagi sebentar lagi.'], 503);
        }

        return response()->json($result->toArray());
    }
}
