<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialFreedomAndInvestmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_financial_freedom_page(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('financial-freedom.index'));

        $response->assertStatus(200);
        $response->assertSee('Financial Freedom (FIRE)');
        $response->assertSee('Target FIRE Number');
    }

    public function test_user_can_calculate_fire_via_ajax(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('financial-freedom.calculate'), [
            'monthly_expense' => 6000000,
            'monthly_investment' => 2000000,
            'current_net_worth' => 50000000,
            'expected_return' => 10,
            'swr_rate' => 4,
            'current_age' => 25,
            'retirement_age' => 40,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $response->assertJsonPath('data.standard_fire_number', 1800000000);
    }

    public function test_user_can_view_investments_page(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('investments.index'));

        $response->assertStatus(200);
        $response->assertSee('Rekomendasi Investasi');
        $response->assertSee('Distribusi Alokasi Aset Ideal');
    }

    public function test_user_can_simulate_compound_interest_via_ajax(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('investments.simulate'), [
            'initial_amount' => 10000000,
            'monthly_contribution' => 1000000,
            'annual_rate' => 10,
            'years' => 5,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $this->assertGreaterThan(10000000, $response->json('data.final_balance'));
    }
}
