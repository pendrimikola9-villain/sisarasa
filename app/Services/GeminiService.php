<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    /**
     * Memanggil Gemini API dengan fallback lokal otomatis.
     *
     * @return array{text: string, source: string, is_ai: bool}
     */
    public function generate(
        string $prompt,
        string $fallbackText,
        string $fallbackLabel = 'Analisis Lokal',
        int $timeout = 10
    ): array {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-2.0-flash');

        // 1. Jika key kosong, langsung pakai fallback lokal (tanpa tunggu API)
        if (empty($apiKey)) {
            return [
                'text' => $fallbackText,
                'source' => $fallbackLabel,
                'is_ai' => false,
            ];
        }

        // 2. Jika key ada, coba kirim prompt ke Gemini API
        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

            $response = Http::timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                $cleaned = is_string($text) ? trim($text) : '';

                if ($cleaned !== '') {
                    return [
                        'text' => $cleaned,
                        'source' => 'Gemini AI',
                        'is_ai' => true,
                    ];
                }
            } else {
                Log::warning('GeminiService non-2xx response', [
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            // Jika internet putus, timeout, atau SSL lokal Laragon bermasalah
            Log::warning('GeminiService fallback triggered: ' . $e->getMessage());
        }

        // 3. Jika panggilan API gagal, aman balik ke fallback lokal
        return [
            'text' => $fallbackText,
            'source' => $fallbackLabel,
            'is_ai' => false,
        ];
    }
}