<?php

namespace App\Integrations\Ai;

use App\Integrations\IntegrationUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Any provider exposing an OpenAI-compatible /chat/completions endpoint.
 * Base URL, key and model come from the environment.
 */
class OpenAiCompatibleProvider implements AiProvider
{
    public function key(): string
    {
        return 'openai_compatible';
    }

    public function complete(array $messages): string
    {
        $base = config('services.ai.base_url');
        $key = config('services.ai.api_key');
        $model = config('services.ai.model');
        if (blank($base) || blank($key) || blank($model)) {
            throw new IntegrationUnavailable('ai');
        }

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout((int) config('services.ai.timeout', 20))
                ->connectTimeout(5)
                ->retry(2, 750, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && in_array($e->response->status(), [429, 500, 502, 503], true)))
                ->post(rtrim($base, '/').'/chat/completions', [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.1,
                    'max_tokens' => (int) config('services.ai.max_output_tokens', 600),
                ])
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::warning('ai.request_failed', ['error' => class_basename($e)]);
            throw new IntegrationUnavailable('ai', 'The assistant is temporarily unavailable.');
        }

        $text = $response['choices'][0]['message']['content'] ?? null;
        if (! is_string($text) || trim($text) === '') {
            throw new IntegrationUnavailable('ai', 'The assistant returned an empty answer.');
        }

        return $text;
    }
}
