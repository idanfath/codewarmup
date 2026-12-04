<?php

namespace App\Services\Ai;

use Google\Auth\ApplicationDefaultCredentials;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\FetchAuthTokenInterface;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * OAuth access token for Vertex AI. Vertex rejects API keys on the endpoints
 * the app uses (Interactions API, embeddings), so every request carries a
 * token from the service account in config('ai.vertex.credentials'), or from
 * gcloud's application default credentials when that file does not exist.
 * Tokens live an hour; a cached one is reused until five minutes before.
 */
class VertexAccessToken
{
    private const SCOPE = 'https://www.googleapis.com/auth/cloud-platform';

    private const CACHE_KEY = 'vertex:access-token';

    public function get(): string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = $this->credentials()->fetchAuthToken();
        $accessToken = $token['access_token'] ?? null;

        if (! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Vertex AI credentials returned no access token.');
        }

        $lifetime = (int) ($token['expires_in'] ?? 3600);
        Cache::put(self::CACHE_KEY, $accessToken, max(60, $lifetime - 300));

        return $accessToken;
    }

    private function credentials(): FetchAuthTokenInterface
    {
        $path = (string) config('ai.vertex.credentials');

        if ($path !== '' && is_file($path)) {
            return new ServiceAccountCredentials(self::SCOPE, $path);
        }

        return ApplicationDefaultCredentials::getCredentials(self::SCOPE);
    }
}
