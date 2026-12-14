<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApiAuthController extends Controller
{
    /**
     * Register a new user via REST API.
     */
    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower(trim($request->string('email')->toString())),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('finra_api_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /**
     * Login via REST API using email & password.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
            ]);
        }

        $token = $user->createToken('finra_api_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Social / Google Login via REST API.
     * Verifies a Google id_token or access_token before issuing a Sanctum token.
     */
    public function googleLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required_without:access_token', 'nullable', 'string'],
            'access_token' => ['required_without:id_token', 'nullable', 'string'],
        ]);

        $googleClientId = config('services.google.client_id');

        if (empty($googleClientId)) {
            return response()->json([
                'success' => false,
                'message' => 'Google OAuth belum dikonfigurasi pada server.',
            ], 503);
        }

        $googleProfile = ! empty($validated['id_token'])
            ? $this->verifyGoogleIdToken($validated['id_token'], $googleClientId)
            : $this->verifyGoogleAccessToken($validated['access_token'], $googleClientId);

        if (! $googleProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Token Google tidak valid, kedaluwarsa, atau email belum terverifikasi.',
            ], 401);
        }

        $user = User::where('google_id', $googleProfile['google_id'])
            ->orWhereRaw('LOWER(email) = ?', [$googleProfile['email']])
            ->first();

        $attributes = [
            'google_id' => $googleProfile['google_id'],
        ];

        if (! empty($googleProfile['avatar'])) {
            $attributes['avatar'] = $googleProfile['avatar'];
        }

        if ($user) {
            $user->update($attributes);
        } else {
            $user = User::create([
                'name' => $googleProfile['name'],
                'email' => $googleProfile['email'],
                'google_id' => $googleProfile['google_id'],
                'avatar' => $googleProfile['avatar'],
                'password' => null,
            ]);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $token = $user->createToken('finra_google_api_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google via REST API berhasil.',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Get the authenticated user via REST API.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'user' => $request->user(),
            ],
        ]);
    }

    /**
     * Logout and revoke Sanctum access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Token berhasil dicabut dan logout sukses.',
        ]);
    }

    /**
     * Verify a Google ID token via Google's tokeninfo endpoint.
     *
     * @return array{google_id: string, email: string, name: string, avatar: ?string}|null
     */
    protected function verifyGoogleIdToken(string $idToken, string $expectedClientId): ?array
    {
        $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $idToken,
        ]);

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (
            ! is_array($payload)
            || ($payload['aud'] ?? null) !== $expectedClientId
            || ! $emailVerified
            || empty($payload['sub'])
            || empty($payload['email'])
        ) {
            return null;
        }

        $email = Str::lower(trim((string) $payload['email']));

        return [
            'google_id' => (string) $payload['sub'],
            'email' => $email,
            'name' => ! empty($payload['name']) ? (string) $payload['name'] : Str::before($email, '@'),
            'avatar' => ! empty($payload['picture']) ? (string) $payload['picture'] : null,
        ];
    }

    /**
     * Verify a Google OAuth access token via tokeninfo and userinfo endpoints.
     *
     * @return array{google_id: string, email: string, name: string, avatar: ?string}|null
     */
    protected function verifyGoogleAccessToken(string $accessToken, string $expectedClientId): ?array
    {
        $tokenInfoResponse = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
            'access_token' => $accessToken,
        ]);

        if (! $tokenInfoResponse->successful()) {
            return null;
        }

        $tokenInfo = $tokenInfoResponse->json();
        $audience = $tokenInfo['aud'] ?? $tokenInfo['azp'] ?? null;

        if (! is_array($tokenInfo) || $audience !== $expectedClientId) {
            return null;
        }

        $userInfoResponse = Http::timeout(10)
            ->withToken($accessToken)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (! $userInfoResponse->successful()) {
            return null;
        }

        $profile = $userInfoResponse->json();
        $emailVerified = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! is_array($profile) || ! $emailVerified || empty($profile['sub']) || empty($profile['email'])) {
            return null;
        }

        $email = Str::lower(trim((string) $profile['email']));

        return [
            'google_id' => (string) $profile['sub'],
            'email' => $email,
            'name' => ! empty($profile['name']) ? (string) $profile['name'] : Str::before($email, '@'),
            'avatar' => ! empty($profile['picture']) ? (string) $profile['picture'] : null,
        ];
    }
}
