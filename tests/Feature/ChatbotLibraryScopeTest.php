<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotLibraryScopeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_blocked_from_chatbot_endpoints(): void
    {
        $msgResponse = $this->postJson(route('chatbot.message'), [
            'message' => 'Xin chào',
        ]);
        $msgResponse->assertUnauthorized()
            ->assertJson([
                'message' => 'Bạn chỉ có thể sài khi đăng nhập',
            ]);

        $sendResponse = $this->postJson(route('chatbot.send'), [
            'message' => 'Xin chào',
        ]);
        $sendResponse->assertUnauthorized()
            ->assertJson([
                'reply' => 'Bạn chỉ có thể sài khi đăng nhập',
            ]);
    }

    public function test_authenticated_user_sends_strict_library_system_prompt_to_gemini(): void
    {
        config()->set('services.gemini.key', 'test-gemini-key');
        config()->set('services.gemini.api_key', 'test-gemini-key');
        config()->set('services.gemini.model', 'gemini-flash-lite-latest');

        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'Bạn có thể mượn sách tối đa 14 ngày tại mục Tra cứu sách (/books).',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $user = User::factory()->create(['role' => 'reader']);

        $response = $this->actingAs($user)->postJson(route('chatbot.message'), [
            'message' => 'Quy định mượn sách thế nào?',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'source' => 'gemini',
            ]);

        Http::assertSent(function (HttpRequest $request) {
            $systemInstruction = $request->data()['system_instruction']['parts'][0]['text'] ?? '';

            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && str_contains($systemInstruction, 'CHỈ ĐƯỢC PHÉP')
                && str_contains($systemInstruction, GeminiService::OUT_OF_SCOPE_REFUSAL);
        });
    }

    public function test_out_of_scope_questions_return_exact_refusal_template_in_fallback_and_service(): void
    {
        config()->set('services.gemini.key', null);
        config()->set('services.gemini.api_key', null);

        Http::preventStrayRequests();

        $user = User::factory()->create(['role' => 'reader']);
        $offTopicPrompts = [
            'Hôm nay thời tiết Hà Nội thế nào?',
            'Viết code Python tính giai thừa giúp tôi',
            'Giải phương trình x^2 - 5x + 6 = 0',
            'Đội tuyển Việt Nam đá bóng hôm qua tỉ số bao nhiêu?',
            'Xin chào, hôm nay thời tiết nắng hay mưa?',
        ];

        foreach ($offTopicPrompts as $prompt) {
            $response = $this->actingAs($user)->postJson(route('chatbot.message'), [
                'message' => $prompt,
            ]);

            $response->assertOk()
                ->assertJson([
                    'success' => true,
                    'reply' => GeminiService::OUT_OF_SCOPE_REFUSAL,
                ]);
        }

        // Chào hỏi thông thường được trả lời thân thiện và định hướng về sách/thư viện
        $greetingResponse = $this->actingAs($user)->postJson(route('chatbot.message'), [
            'message' => 'Xin chào',
        ]);
        $greetingResponse->assertOk();
        $this->assertStringContainsString('sách', mb_strtolower($greetingResponse->json('reply')));
    }
}
