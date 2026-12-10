<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Config::set('services.deepl.api_key', null);
        Config::set('services.libretranslate.api_key', null);
    }

    private function myMemoryOk(string $text): array
    {
        return ['responseStatus' => 200, 'responseData' => ['translatedText' => $text]];
    }

    public function test_libretranslate_is_skipped_without_api_key(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => Http::response($this->myMemoryOk('Hello world.')),
            '*' => Http::response('should not be called', 500),
        ]);

        $this->postJson('/api/translate', ['text' => 'Hallo Welt.', 'from' => 'de', 'to' => 'en'])
            ->assertOk()
            ->assertJson(['translatedText' => 'Hello world.', 'service' => 'MyMemory']);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'libretranslate'));
    }

    public function test_long_text_is_translated_in_chunks_under_500_chars(): void
    {
        $sentence = 'Pizza ist eines der beliebtesten Gerichte der Welt und kommt aus Italien. ';
        $text = trim(str_repeat($sentence, 12)); // ~880 chars

        Http::fake(function ($request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
            if (mb_strlen($query['q']) > 500) {
                return Http::response(['responseStatus' => 403, 'responseData' => ['translatedText' => 'QUERY LENGTH LIMIT EXCEEDED']]);
            }

            return Http::response($this->myMemoryOk(str_replace('Pizza ist', 'Pizza is', $query['q'])));
        });

        $response = $this->postJson('/api/translate', ['text' => $text, 'from' => 'de', 'to' => 'en'])->assertOk();

        $translated = $response->json('translatedText');
        $this->assertSame('MyMemory', $response->json('service'));
        $this->assertStringNotContainsString('LIMIT', $translated);
        $this->assertSame(12, substr_count($translated, 'Pizza is'));
        Http::assertSentCount(2);
    }

    public function test_quota_warning_is_not_shown_or_cached(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'MYMEMORY WARNING: YOU USED ALL AVAILABLE FREE TRANSLATIONS FOR TODAY.'],
            ]),
        ]);

        $this->postJson('/api/translate', ['text' => 'Hallo Welt.', 'from' => 'de', 'to' => 'en'])
            ->assertOk()
            ->assertJson(['translatedText' => 'Hallo Welt.', 'service' => 'fallback']);

        $this->assertNull(Cache::get('translation:de:en:' . md5('Hallo Welt.')));
    }

    public function test_deepl_is_used_first_when_configured(): void
    {
        Config::set('services.deepl.api_key', 'test-key:fx');
        Http::fake([
            'api-free.deepl.com/*' => Http::response(['translations' => [['text' => 'Hello world.']]]),
            '*' => Http::response('should not be called', 500),
        ]);

        $this->postJson('/api/translate', ['text' => 'Hallo Welt.', 'from' => 'de', 'to' => 'en'])
            ->assertOk()
            ->assertJson(['translatedText' => 'Hello world.', 'service' => 'DeepL']);

        Http::assertSentCount(1);
    }
}
