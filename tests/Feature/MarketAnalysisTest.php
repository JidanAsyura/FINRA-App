<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_market_analysis_on_investments_page(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('investments.index'));

        $response->assertStatus(200);
        $response->assertSee('Live Market Feeds');
        $response->assertSee('Indeks Sentimen Pasar');
        $response->assertSee('Kemana Sebaiknya Berinvestasi Saat Ini?');
    }

    public function test_user_can_refresh_market_data(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('investments.refresh-market'));

        $response->assertRedirect(route('investments.index'));
        $response->assertSessionHas('success');
    }

    public function test_api_can_fetch_market_analysis(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/market/analysis');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertArrayHasKey('sentiment', $response->json('data'));
        $this->assertArrayHasKey('recommendations', $response->json('data'));
    }
}
