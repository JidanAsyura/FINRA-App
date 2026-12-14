<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_displays_unconfigured_google_hint_when_credentials_missing(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Lanjutkan dengan Google');
        $response->assertSee('GOOGLE_CLIENT_ID');
    }

    public function test_user_can_login_with_valid_email_and_password(): void
    {
        $user = User::factory()->create([
            'email' => 'alex@finra.test',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'ALEX@FINRA.TEST',
            'password' => 'secret123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_only_user_with_null_password_cannot_login_with_password(): void
    {
        User::factory()->create([
            'email' => 'googleuser@finra.test',
            'google_id' => 'google-123',
            'password' => null,
        ]);

        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => 'googleuser@finra.test',
            'password' => 'any-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'ratelimit@finra.test',
            'password' => Hash::make('correct-password'),
        ]);

        $throttleKey = 'ratelimit@finra.test|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.post'), [
                'email' => 'ratelimit@finra.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => 'ratelimit@finra.test',
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        RateLimiter::clear($throttleKey);
    }

    public function test_user_can_register_and_email_is_normalized(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Budi Santoso',
            'email' => 'Budi.Santoso@Example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'budi.santoso@example.com',
            'name' => 'Budi Santoso',
        ]);
    }

    public function test_google_redirect_fails_gracefully_when_credentials_are_missing(): void
    {
        config([
            'services.google.client_id' => '',
            'services.google.client_secret' => '',
        ]);

        $response = $this->get(route('auth.google'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
    }

    public function test_google_redirect_aligns_local_host_with_callback_origin(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        $response = $this->get('http://127.0.0.1:8000/auth/google');

        $response->assertRedirect('http://localhost:8000/auth/google');
    }

    public function test_google_redirect_prompts_account_selection_when_configured(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('with')
            ->once()
            ->with(['prompt' => 'select_account'])
            ->andReturnSelf();
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->get('http://localhost:8000/auth/google');

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_google_callback_creates_and_logs_in_new_user(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        $socialiteUser = new SocialiteUser;
        $socialiteUser->map([
            'id' => 'google-uid-999',
            'name' => 'Siti Rahma',
            'email' => 'Siti.Rahma@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/avatar.jpg',
        ]);
        $socialiteUser->setToken('access-token-123')
            ->setRefreshToken('refresh-token-456')
            ->setExpiresIn(3600);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti.rahma@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('google-uid-999', $user->google_id);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_google_callback_handles_invalid_state_gracefully(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_connecting_gmail_updates_authenticated_user_without_switching_accounts(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);

        $loggedInUser = User::factory()->create([
            'email' => 'primary@finra.test',
        ]);

        $otherUser = User::factory()->create([
            'email' => 'secondary@gmail.com',
            'google_id' => 'google-other-111',
        ]);

        $socialiteUser = new SocialiteUser;
        $socialiteUser->map([
            'id' => 'google-other-111',
            'name' => 'Secondary Account',
            'email' => 'secondary@gmail.com',
        ]);
        $socialiteUser->setToken('gmail-access-token')
            ->setRefreshToken('gmail-refresh-token')
            ->setExpiresIn(3600);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->actingAs($loggedInUser)
            ->withSession(['connecting_gmail' => true])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(route('transactions.email-import'));
        $this->assertAuthenticatedAs($loggedInUser);

        $loggedInUser->refresh();
        $otherUser->refresh();
        $this->assertTrue($loggedInUser->gmail_sync_enabled);
        $this->assertSame('gmail-access-token', $loggedInUser->google_access_token);
        $this->assertNull($loggedInUser->google_id);
        $this->assertSame('google-other-111', $otherUser->google_id);
    }

    public function test_api_login_rejects_google_only_user_without_password(): void
    {
        User::factory()->create([
            'email' => 'apigoogle@finra.test',
            'google_id' => 'google-api-1',
            'password' => null,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'apigoogle@finra.test',
            'password' => 'secret123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_api_google_login_requires_token_and_verifies_id_token(): void
    {
        config(['services.google.client_id' => 'api-client-id']);
        Http::preventStrayRequests();

        $missingTokenResponse = $this->postJson('/api/v1/auth/google', [
            'email' => 'spoof@example.com',
            'google_id' => 'spoof-id',
        ]);
        $missingTokenResponse->assertStatus(422);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::sequence()
                ->push(['aud' => 'wrong-client-id', 'email_verified' => 'true', 'sub' => '1', 'email' => 'a@gmail.com'], 200)
                ->push([
                    'aud' => 'api-client-id',
                    'email_verified' => 'true',
                    'sub' => 'google-sub-777',
                    'email' => 'Verified.User@gmail.com',
                    'name' => 'Verified User',
                    'picture' => 'https://example.com/avatar.png',
                ], 200),
        ]);

        $invalidAudResponse = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'forged-token',
        ]);
        $invalidAudResponse->assertStatus(401);

        $validResponse = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-google-id-token',
        ]);

        $validResponse->assertStatus(200);
        $validResponse->assertJsonPath('success', true);
        $validResponse->assertJsonPath('data.user.email', 'verified.user@gmail.com');
        $validResponse->assertJsonStructure([
            'data' => ['user', 'token', 'token_type'],
        ]);
    }

    public function test_api_google_login_verifies_access_token(): void
    {
        config(['services.google.client_id' => 'api-client-id']);
        Http::preventStrayRequests();

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'api-client-id',
                'sub' => 'google-sub-888',
            ], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-sub-888',
                'email' => 'accessuser@gmail.com',
                'email_verified' => true,
                'name' => 'Access User',
                'picture' => 'https://example.com/p.png',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/auth/google', [
            'access_token' => 'valid-access-token',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user.email', 'accessuser@gmail.com');
        $this->assertDatabaseHas('users', [
            'email' => 'accessuser@gmail.com',
            'google_id' => 'google-sub-888',
        ]);
    }
}
