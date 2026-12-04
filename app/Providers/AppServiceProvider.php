<?php

namespace App\Providers;

use App\Enums\Theme;
use App\Services\Ai\VertexAccessToken;
use App\Services\Ai\VertexGeminiGateway;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\PistonRunner;
use App\Services\Materials\LlamaParseParser;
use App\Services\Materials\MaterialParser;
use Carbon\CarbonImmutable;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Laravel\Ai\Ai;
use Laravel\Ai\Providers\GeminiProvider;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CodeRunner::class, fn (): CodeRunner => new PistonRunner(
            url: (string) config('services.piston.url'),
            runTimeoutMs: (int) config('services.piston.run_timeout_ms'),
            compileTimeoutMs: (int) config('services.piston.compile_timeout_ms'),
            memoryLimitBytes: (int) config('services.piston.memory_limit_mb') * 1024 * 1024,
            maxRunTimeoutMs: (int) config('services.piston.max_run_timeout_ms', 10000),
            outputLimitBytes: (int) config('services.piston.output_limit_bytes', 65536),
        ));

        $this->app->bind(MaterialParser::class, fn (): MaterialParser => match (config('ai.parser.driver')) {
            'llamaparse' => new LlamaParseParser(
                key: (string) config('ai.parser.llamaparse.key'),
                url: (string) config('ai.parser.llamaparse.url'),
                tier: (string) config('ai.parser.llamaparse.tier'),
                pollSeconds: (int) config('ai.parser.llamaparse.poll_seconds'),
                timeoutSeconds: (int) config('ai.parser.llamaparse.timeout_seconds'),
            ),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureFreshMigrationStorageCleanup();
        $this->configureVertexAuth();

        View::composer('app', function ($view): void {
            $view->with('appearance', auth()->user()?->theme->value ?? Theme::defaultValue());
        });

        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            // useHttp / json clients need laravel's default response
            if ($response->request->expectsJson() || $response->request->wantsJson()) {
                return null;
            }

            // keep laravel debug screen in local development for 500 errors
            if ($response->statusCode() === 500 && app()->hasDebugModeEnabled()) {
                return null;
            }

            if ($response->statusCode() === 429) {
                return back()->with('error', 'Terlalu banyak permintaan. Silakan coba lagi nanti.');
            }

            if (in_array($response->statusCode(), [403, 404, 419, 500, 503])) {
                $page = $response->render('errorPage', [
                    'status' => $response->statusCode(),
                    'message' => $this->publicErrorMessage($response->exception, $response->statusCode()),
                ])->withSharedData()->toResponse($response->request);

                // Error pages carry the signed-in user's shared props on any URL,
                // including made-up ones like /x/style.css (the fallback route),
                // so no cache may store them (web cache deception).
                $page->headers->set('Cache-Control', 'no-store, private');

                return $page;
            }
        });
    }

    /**
     * Only messages written for users reach the error page, e.g.
     * abort(403, 'Akunmu sudah dinonaktifkan.'). Framework defaults
     * ("No query results for model ...", "This action is unauthorized.")
     * and anything from a 500 can leak internals, so they are dropped and
     * the page falls back to its own copy.
     */
    /**
     * Vertex AI takes OAuth tokens, not API keys, so every request to it (the
     * AI SDK's and our own) gets the service account's token here.
     */
    private function configureVertexAuth(): void
    {
        Http::globalRequestMiddleware(function (RequestInterface $request): RequestInterface {
            if (! str_ends_with($request->getUri()->getHost(), 'aiplatform.googleapis.com') || $request->hasHeader('Authorization')) {
                return $request;
            }

            return $request->withHeader('Authorization', 'Bearer '.app(VertexAccessToken::class)->get());
        });

        Ai::extend('gemini', fn (Application $app, array $config): GeminiProvider => new GeminiProvider(
            new VertexGeminiGateway($app['events']),
            $config,
            $app->make(Dispatcher::class),
        ));
    }

    private function publicErrorMessage(Throwable $exception, int $status): ?string
    {
        if (! in_array($status, [403, 503], true) || ! $exception instanceof HttpExceptionInterface) {
            return null;
        }

        $message = trim($exception->getMessage());

        return in_array($message, ['', 'This action is unauthorized.', 'Forbidden', 'Service Unavailable'], true)
            ? null
            : $message;
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }

    protected function configureFreshMigrationStorageCleanup(): void
    {
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if (! $this->app->isLocal() || $event->command !== 'migrate:fresh') {
                return;
            }

            $disk = Storage::disk('s3');
            foreach ($disk->allFiles('avatars') as $file) {
                if (! $disk->delete($file)) {
                    throw new RuntimeException("Failed to delete storage file {$file}.");
                }
            }
        });
    }
}
