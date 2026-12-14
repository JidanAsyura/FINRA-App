<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FinraGeminiService
{
    /**
     * Resolve the configured Gemini API key.
     */
    public function apiKey(): ?string
    {
        $key = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');

        if (! is_string($key)) {
            return null;
        }

        $trimmed = trim($key);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Build the ordered list of Gemini models to try, prioritizing the configured model.
     *
     * @return array<int, string>
     */
    public function candidateModels(): array
    {
        $configuredModel = config('services.gemini.model');
        $fallbackModels = config('services.gemini.fallback_models', [
            'gemini-flash-lite-latest',
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-flash-latest',
            'gemini-3.5-flash',
        ]);

        return array_values(array_unique(array_filter(
            array_merge(
                [is_string($configuredModel) ? trim($configuredModel) : null],
                is_array($fallbackModels) ? $fallbackModels : []
            ),
            static fn (?string $model): bool => is_string($model) && trim($model) !== ''
        )));
    }

    /**
     * Call Gemini generateContent across configured candidate models until one succeeds.
     *
     * @param  array<string, mixed>  $payload
     * @return array{text: string, model: string}|null
     */
    public function generateContent(
        array $payload,
        int $timeout = 30,
        string $contextLabel = 'Gemini API',
        ?string $apiKey = null
    ): ?array {
        $resolvedKey = $apiKey !== null && trim($apiKey) !== '' ? trim($apiKey) : $this->apiKey();

        if ($resolvedKey === null) {
            return null;
        }

        foreach ($this->candidateModels() as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$resolvedKey}";

                $response = Http::withOptions([
                    'force_ip_resolve' => 'v4',
                    'connect_timeout' => 12,
                ])->timeout($timeout)->post($url, $payload);

                if (! $response->successful()) {
                    Log::warning("{$contextLabel} ({$model}) returned non-200: {$response->status()} - {$response->body()}");

                    continue;
                }

                $text = $this->extractText($response->json('candidates.0.content.parts'));

                if ($text !== null) {
                    return [
                        'text' => $text,
                        'model' => $model,
                    ];
                }
            } catch (Throwable $e) {
                Log::warning("{$contextLabel} ({$model}) exception: {$e->getMessage()}");
            }
        }

        return null;
    }

    /**
     * Extract text from Gemini response parts, skipping thought-only parts.
     */
    protected function extractText(mixed $parts): ?string
    {
        if (! is_array($parts)) {
            return null;
        }

        foreach ($parts as $part) {
            if (! is_array($part) || ($part['thought'] ?? false) === true) {
                continue;
            }

            $text = $part['text'] ?? null;

            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return null;
    }
}
