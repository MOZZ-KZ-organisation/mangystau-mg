<?php

namespace Tests\Feature;

use App\Support\Integrations\Push;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $value): void
    {
        DB::table('push_tokens')->insert([
            'user_id' => 1, 'token' => $value, 'token_hash' => hash('sha256', $value), 'platform' => 'android',
        ]);
    }

    public function test_without_a_key_nothing_leaves_the_server(): void
    {
        Http::fake();
        $this->token('a');

        $this->assertSame(1, app(Push::class)->send(1, 't', 'b'));
        Http::assertNothingSent();
    }

    public function test_sends_through_firebase_and_drops_dead_tokens(): void
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $private);
        $path = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($path, json_encode(['project_id' => 'p', 'client_email' => 'x@p', 'private_key' => $private]));
        config(['services.firebase.credentials' => $path]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc']),
            'fcm.googleapis.com/*' => Http::sequence()->push([])->push([], 404),
        ]);
        $this->token('live');
        $this->token('dead');

        $this->assertSame(1, app(Push::class)->send(1, 't', 'b'));
        $this->assertDatabaseMissing('push_tokens', ['token' => 'dead']);
        unlink($path);
    }

    public function test_each_phone_gets_its_language_and_the_page_to_open(): void
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $private);
        $path = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($path, json_encode(['project_id' => 'p', 'client_email' => 'x@p', 'private_key' => $private]));
        config(['services.firebase.credentials' => $path]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc']),
            'fcm.googleapis.com/*' => fn ($request) => $request['message']['fid'] === 'broken'
                ? Http::response(['error' => ['message' => 'x']], 500) : Http::response([]),
        ]);
        foreach (['russian', 'kazakh', 'broken'] as $token) {
            $this->token($token);
        }
        DB::table('push_tokens')->where('token', 'kazakh')->update(['locale' => 'kz']);

        $all = DB::table('push_tokens')->get();
        $this->assertSame(2, app(Push::class)->sendTo($all, ['ru' => 'Курс', 'kz' => 'Оқу'], ['ru' => 'т', 'kz' => ''], 'courses'));
        $message = fn (string $token) => Http::recorded(fn ($r) => ($r->data()['message']['fid'] ?? null) === $token)->first()[0]['message'];
        $this->assertSame(['title' => 'Курс', 'body' => 'т'], $message('russian')['notification']);
        $this->assertSame(['title' => 'Оқу', 'body' => 'т'], $message('kazakh')['notification']);
        $this->assertSame(['route' => 'courses'], $message('russian')['data']);
        // Временный сбой не удаляет телефон
        $this->assertDatabaseCount('push_tokens', 3);
        unlink($path);
    }
}
