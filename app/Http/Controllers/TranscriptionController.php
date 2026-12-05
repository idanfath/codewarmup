<?php

namespace App\Http\Controllers;

use App\Http\Requests\TranscribeAudioRequest;
use App\Services\Speech\GroqTranscriber;
use App\Services\Speech\TranscriptionFailed;
use Illuminate\Http\JsonResponse;

class TranscriptionController extends Controller
{
    public function store(TranscribeAudioRequest $request, GroqTranscriber $transcriber): JsonResponse
    {
        if (! GroqTranscriber::isConfigured()) {
            return response()->json(['message' => 'Input suara belum tersedia.'], 503);
        }

        try {
            $text = $transcriber->transcribe($request->file('audio'), $request->user());
        } catch (TranscriptionFailed $e) {
            report($e);

            return response()->json(['message' => 'Input suara sedang bermasalah. Coba lagi, atau ketik saja.'], 503);
        }

        return response()->json(['text' => $text]);
    }
}
