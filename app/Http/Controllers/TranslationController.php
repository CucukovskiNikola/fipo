<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class TranslationController extends Controller
{
    /**
     * Translate text from German to English using external APIs
     */
    public function translate(Request $request): JsonResponse
    {
        $request->validate([
            'text' => 'required|string|max:5000',
            'from' => 'string|max:5',
            'to' => 'string|max:5'
        ]);

        $text = $request->input('text');
        $from = $request->input('from', 'de');
        $to = $request->input('to', 'en');

        // Return original text if empty
        if (empty(trim($text))) {
            return response()->json(['translatedText' => $text]);
        }

        // Create cache key
        $cacheKey = "translation:{$from}:{$to}:" . md5($text);

        // Check cache first (cache for 24 hours)
        $cachedTranslation = Cache::get($cacheKey);
        if ($cachedTranslation) {
            return response()->json([
                'translatedText' => $cachedTranslation,
                'service' => 'cache',
                'cached' => true
            ]);
        }

        try {
            $services = [
                'DeepL' => fn () => $this->translateWithDeepL($text, $from, $to),
                'LibreTranslate' => fn () => $this->translateWithLibreTranslate($text, $from, $to),
                'MyMemory' => fn () => $this->translateWithMyMemory($text, $from, $to),
            ];

            foreach ($services as $service => $translate) {
                $translatedText = $translate();

                if ($translatedText && $translatedText !== $text) {
                    // Descriptions rarely change: keep translations for 30 days
                    Cache::put($cacheKey, $translatedText, now()->addDays(30));

                    return response()->json([
                        'translatedText' => $translatedText,
                        'service' => $service,
                    ]);
                }
            }

            // If all services fail, return original text (not cached, so it is retried later)
            return response()->json([
                'translatedText' => $text,
                'service' => 'fallback'
            ]);

        } catch (\Exception $e) {
            Log::error('Translation failed', [
                'text' => $text,
                'from' => $from,
                'to' => $to,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'translatedText' => $text,
                'service' => 'error'
            ]);
        }
    }

    /**
     * Translate using Libre Translate API
     */
    private function translateWithLibreTranslate(string $text, string $from, string $to): ?string
    {
        $libreTranslateUrl = Config::get('services.libretranslate.url');
        $apiKey = Config::get('services.libretranslate.api_key');
        
        // The public libretranslate.com instance requires a key; skip instead of failing every time
        if (!$libreTranslateUrl || !$apiKey) {
            return null;
        }

        try {
            $payload = [
                'q' => $text,
                'source' => $from,
                'target' => $to,
                'format' => 'text'
            ];

            // Add API key if available
            if ($apiKey) {
                $payload['api_key'] = $apiKey;
            }

            $response = Http::timeout(15)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'Partner Management App'
                ])
                ->post($libreTranslateUrl . '/translate', $payload);

            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['translatedText'])) {
                    $translatedText = $data['translatedText'];
                    
                    // Basic quality check
                    if (!empty($translatedText) && $translatedText !== $text) {
                        Log::info('Libre Translate successful', [
                            'text' => $text,
                            'translated' => $translatedText,
                            'from' => $from,
                            'to' => $to
                        ]);
                        return $translatedText;
                    }
                }
            }

            Log::warning('Libre Translate failed', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);

        } catch (\Exception $e) {
            Log::warning('Libre Translate error', [
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Translate using DeepL (only when DEEPL_API_KEY is set)
     */
    private function translateWithDeepL(string $text, string $from, string $to): ?string
    {
        $apiKey = Config::get('services.deepl.api_key');
        if (!$apiKey) {
            return null;
        }

        $host = str_ends_with($apiKey, ':fx') ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
        $target = strtolower($to) === 'en' ? 'EN-GB' : strtoupper($to);

        try {
            $response = Http::timeout(15)
                ->withHeaders(['Authorization' => 'DeepL-Auth-Key ' . $apiKey])
                ->post($host . '/v2/translate', [
                    'text' => [$text],
                    'source_lang' => strtoupper($from),
                    'target_lang' => $target,
                ]);

            $translated = $response->json('translations.0.text');
            if ($response->successful() && is_string($translated) && trim($translated) !== '') {
                return $translated;
            }

            Log::warning('DeepL translation failed', ['status' => $response->status()]);
        } catch (\Exception $e) {
            Log::warning('DeepL translation error', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Translate using the free MyMemory API.
     * MyMemory accepts at most 500 characters per request and reports errors
     * (quota, length) inside a 200 response, so check responseStatus and
     * translate long text sentence by sentence.
     */
    private function translateWithMyMemory(string $text, string $from, string $to): ?string
    {
        $parts = [];

        foreach ($this->chunkText($text, 450) as $chunk) {
            if (trim($chunk) === '') {
                $parts[] = $chunk;
                continue;
            }

            $translated = $this->translateChunkWithMyMemory($chunk, $from, $to);
            if ($translated === null) {
                return null; // never return a half-translated text
            }
            $parts[] = $translated;
        }

        return implode('', $parts);
    }

    private function translateChunkWithMyMemory(string $chunk, string $from, string $to): ?string
    {
        try {
            $params = ['q' => trim($chunk), 'langpair' => "{$from}|{$to}"];
            if ($email = Config::get('services.mymemory.email')) {
                $params['de'] = $email;
            }

            $response = Http::timeout(10)->get('https://api.mymemory.translated.net/get', $params);
            $data = $response->json();
            $translated = $data['responseData']['translatedText'] ?? null;
            $status = (int) ($data['responseStatus'] ?? 0);

            if (!$response->successful() || $status !== 200 || !is_string($translated) || trim($translated) === '') {
                Log::warning('MyMemory translation failed', [
                    'status' => $status,
                    'details' => mb_substr((string) ($data['responseDetails'] ?? $translated ?? ''), 0, 200),
                ]);
                return null;
            }

            // Quota warnings can arrive with status 200
            if (str_contains($translated, 'MYMEMORY WARNING') || str_contains($translated, 'QUERY LENGTH LIMIT')) {
                Log::warning('MyMemory limit reached', ['details' => mb_substr($translated, 0, 200)]);
                return null;
            }

            // Keep the chunk's surrounding whitespace (paragraph breaks)
            preg_match('/^\s*/u', $chunk, $lead);
            preg_match('/\s*$/u', $chunk, $trail);

            return ($lead[0] ?? '') . html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8') . ($trail[0] ?? '');
        } catch (\Exception $e) {
            Log::warning('MyMemory translation error', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Split text into chunks of at most $max characters, preferring
     * paragraph and sentence boundaries. Joining the chunks gives back the text.
     */
    private function chunkText(string $text, int $max): array
    {
        if (mb_strlen($text) <= $max) {
            return [$text];
        }

        // Sentences (keeping trailing whitespace/newlines with each piece)
        $pieces = preg_split('/(?<=[.!?…])(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $units = [];
        for ($i = 0; $i < count($pieces); $i++) {
            $unit = $pieces[$i];
            if (isset($pieces[$i + 1]) && trim($pieces[$i + 1]) === '') {
                $unit .= $pieces[++$i];
            }
            // A single very long sentence: hard-split on spaces
            while (mb_strlen($unit) > $max) {
                $cut = mb_strrpos(mb_substr($unit, 0, $max), ' ') ?: $max;
                $units[] = mb_substr($unit, 0, $cut + 1);
                $unit = mb_substr($unit, $cut + 1);
            }
            $units[] = $unit;
        }

        $chunks = [];
        $current = '';
        foreach ($units as $unit) {
            if ($current !== '' && mb_strlen($current . $unit) > $max) {
                $chunks[] = $current;
                $current = '';
            }
            $current .= $unit;
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * Get translation statistics
     */
    public function stats(): JsonResponse
    {
        $cachePrefix = 'translation:';
        $cacheKeys = Cache::get('translation_keys', []);
        
        $stats = [
            'total_cached' => count($cacheKeys),
            'cache_size_mb' => 0,
            'languages' => [],
            'services' => []
        ];

        // Calculate cache size and language distribution
        foreach ($cacheKeys as $key) {
            $translation = Cache::get($key);
            if ($translation) {
                $stats['cache_size_mb'] += strlen($translation);
                
                // Parse language info from key
                if (preg_match('/translation:([a-z]{2}):([a-z]{2}):/', $key, $matches)) {
                    $from = $matches[1];
                    $to = $matches[2];
                    $langPair = "{$from}-{$to}";
                    
                    if (!isset($stats['languages'][$langPair])) {
                        $stats['languages'][$langPair] = 0;
                    }
                    $stats['languages'][$langPair]++;
                }
            }
        }

        $stats['cache_size_mb'] = round($stats['cache_size_mb'] / 1024 / 1024, 2);

        return response()->json($stats);
    }

    /**
     * Clear translation cache
     */
    public function clearCache(): JsonResponse
    {
        $cacheKeys = Cache::get('translation_keys', []);
        
        foreach ($cacheKeys as $key) {
            Cache::forget($key);
        }
        
        Cache::forget('translation_keys');
        
        Log::info('Translation cache cleared');
        
        return response()->json(['message' => 'Translation cache cleared successfully']);
    }

    /**
     * Check if text appears to be German
     */
    public function isGerman(Request $request): JsonResponse
    {
        $request->validate([
            'text' => 'required|string|max:1000'
        ]);

        $text = $request->input('text');
        $isGerman = $this->detectGerman($text);

        return response()->json(['isGerman' => $isGerman]);
    }

    /**
     * Detect if text is likely German
     */
    private function detectGerman(string $text): bool
    {
        $germanWords = ['der', 'die', 'das', 'und', 'ist', 'mit', 'für', 'auf', 'zu', 'von', 'bei', 'auch', 'eine', 'einen', 'einer'];
        $words = preg_split('/\s+/', strtolower($text));
        $germanWordCount = count(array_intersect($words, $germanWords));
        
        return $germanWordCount > 0 || preg_match('/[äöüß]/', $text);
    }
}
