<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskReviewRequest;
use App\Models\Attempt;
use App\Models\Material;
use App\Services\Review\ReviewBusy;
use App\Services\Review\ReviewChatService;
use App\Services\Review\ReviewContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The AI review chat on the review page of a finished attempt (F-13, F-14, F-19). */
class ReviewChatController extends Controller
{
    public function __construct(private readonly ReviewChatService $chat) {}

    public function store(AskReviewRequest $request, Attempt $attempt): RedirectResponse
    {
        abort_unless($attempt->status->isFinished(), 404);

        try {
            $this->chat->ask($attempt, $request->question(), $request->boolean('web_search', true));
        } catch (ReviewBusy $exception) {
            throw ValidationException::withMessages(['question' => $exception->getMessage()]);
        }

        return back();
    }

    public function retry(Attempt $attempt): RedirectResponse
    {
        Gate::authorize('update', $attempt);
        abort_unless($attempt->status->isFinished(), 404);

        try {
            $this->chat->retry($attempt);
        } catch (ReviewBusy $exception) {
            throw ValidationException::withMessages(['question' => $exception->getMessage()]);
        }

        return back();
    }

    /**
     * The original file of a material the problem was made from, opened from
     * a material card in the chat. Only for the attempt's owner.
     */
    public function material(Attempt $attempt, int $file): StreamedResponse
    {
        Gate::authorize('view', $attempt);

        /** @var Material|null $material */
        $material = ReviewContext::materials($attempt)->get($file);
        abort_if($material === null, 404);

        return Storage::disk(Material::DISK)->response(
            $material->storage_path,
            $material->pivot->file_name,
            ['Content-Type' => $material->mime_type, 'Cache-Control' => 'private, max-age=3600'],
            'inline',
        );
    }
}
