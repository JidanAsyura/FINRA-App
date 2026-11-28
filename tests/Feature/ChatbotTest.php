<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_access_chatbot_page(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('chatbot.index'));

        $response->assertStatus(200);
        $response->assertSee('FINRA AI');
    }

    public function test_user_can_send_message_and_get_smart_reply(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('chatbot.send'), [
            'message' => 'menurut kamu kalo saya nabung 2 juta perbulan selama 20 tahun dengan return 8% pertahun kekumpul berapa',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $text = $response->json('reply.text');
        $this->assertNotEmpty($text);
        // Ensure it doesn't just fall back to generic greeting when given a simulation question
        $this->assertTrue(
            str_contains(strtolower($text), 'modal') ||
            str_contains(strtolower($text), 'bunga') ||
            str_contains(strtolower($text), 'rp') ||
            str_contains(strtolower($text), 'tahun')
        );
    }
}
