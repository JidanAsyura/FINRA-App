<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AuthController extends Controller
{
    /**
     * Display the login page.
     */
    public function showLogin(): View
    {
        return view('auth.login', [
            'googleConfigured' => $this->isGoogleOAuthConfigured(),
        ]);
    }

    /**
     * Handle email & password login.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email', 'remember');
        }

        $remember = $request->boolean('remember');
        $attempted = Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $remember)
            || ($email !== $credentials['email'] && Auth::attempt(['email' => $email, 'password' => $credentials['password']], $remember));

        if ($attempted) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali di FINRA!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
        ])->onlyInput('email', 'remember');
    }

    /**
     * Display the registration page.
     */
    public function showRegister(): View
    {
        return view('auth.register', [
            'googleConfigured' => $this->isGoogleOAuthConfigured(),
        ]);
    }

    /**
     * Handle user registration.
     */
    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim($request->string('email')->toString())),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat! Selamat datang di FINRA.');
    }

    /**
     * Redirect to real Google OAuth Provider.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (! $this->isGoogleOAuthConfigured()) {
            return redirect()->route('login')
                ->with('error', 'Login Google belum dikonfigurasi. Lengkapi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env terlebih dahulu.');
        }

        if ($alignedUrl = $this->alignedLocalGoogleStartUrl($request)) {
            return redirect()->away($alignedUrl);
        }

        return Socialite::driver('google')
            ->with([
                'prompt' => 'select_account',
            ])
            ->redirect();
    }

    /**
     * Handle real Google OAuth Callback.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $isConnectingGmail = (bool) $request->session()->pull('connecting_gmail', false);

        if ($request->has('error')) {
            $errorDesc = $request->get('error_description') ?: $request->get('error');

            if ($isConnectingGmail && Auth::check()) {
                return redirect()->route('transactions.email-import')
                    ->with('error', 'Otorisasi Gmail dibatalkan atau ditolak: '.$errorDesc);
            }

            return redirect()->route('login')
                ->with('error', 'Login Google dibatalkan atau ditolak: '.$errorDesc);
        }

        if (! $this->isGoogleOAuthConfigured()) {
            return redirect()->route($isConnectingGmail && Auth::check() ? 'transactions.email-import' : 'login')
                ->with('error', 'Konfigurasi Google OAuth belum lengkap di server (.env).');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
            $email = $googleUser->getEmail();

            if (empty($email)) {
                return redirect()->route($isConnectingGmail && Auth::check() ? 'transactions.email-import' : 'login')
                    ->with('error', 'Akun Google tidak memberikan alamat email yang valid.');
            }

            $normalizedEmail = Str::lower(trim($email));

            $tokenData = [
                'google_id' => $googleUser->getId(),
            ];

            if (! empty($googleUser->getAvatar())) {
                $tokenData['avatar'] = $googleUser->getAvatar();
            }
            if (! empty($googleUser->token)) {
                $tokenData['google_access_token'] = $googleUser->token;
            }
            if (! empty($googleUser->refreshToken)) {
                $tokenData['google_refresh_token'] = $googleUser->refreshToken;
            }
            if (! empty($googleUser->expiresIn)) {
                $tokenData['google_token_expires_at'] = now()->addSeconds((int) $googleUser->expiresIn);
            }

            if ($isConnectingGmail && Auth::check()) {
                $currentUser = Auth::user();
                $gmailData = [
                    'google_access_token' => $tokenData['google_access_token'] ?? $currentUser->google_access_token,
                    'google_refresh_token' => $tokenData['google_refresh_token'] ?? $currentUser->google_refresh_token,
                    'google_token_expires_at' => $tokenData['google_token_expires_at'] ?? $currentUser->google_token_expires_at,
                    'gmail_sync_enabled' => true,
                ];

                $googleIdOwnerExists = User::where('google_id', $googleUser->getId())
                    ->where('id', '!=', $currentUser->id)
                    ->exists();

                if (! $googleIdOwnerExists) {
                    $gmailData['google_id'] = $googleUser->getId();
                }

                $currentUser->update($gmailData);

                return redirect()->route('transactions.email-import')
                    ->with('success', 'Akun Gmail Anda berhasil terhubung dengan izin baca mutasi!');
            }

            if ($isConnectingGmail) {
                $tokenData['gmail_sync_enabled'] = true;
            }

            $user = User::where('google_id', $googleUser->getId())
                ->orWhereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->first();

            if ($user) {
                $user->update($tokenData);
            } else {
                $tokenData['name'] = $googleUser->getName() ?: Str::before($normalizedEmail, '@');
                $tokenData['email'] = $normalizedEmail;
                $tokenData['password'] = null;

                $user = User::create($tokenData);
            }

            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            if ($isConnectingGmail) {
                return redirect()->route('transactions.email-import')
                    ->with('success', 'Akun Gmail Anda berhasil terhubung dengan izin baca mutasi!');
            }

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Berhasil masuk menggunakan akun Google Anda!');
        } catch (InvalidStateException $e) {
            Log::warning('Google OAuth InvalidStateException: '.$e->getMessage());

            return redirect()->route($isConnectingGmail && Auth::check() ? 'transactions.email-import' : 'login')
                ->with('error', 'Sesi login Google kedaluwarsa atau URL akses tidak cocok dengan GOOGLE_REDIRECT_URI ('.config('services.google.redirect').'). Silakan coba masuk lagi.');
        } catch (\Throwable $e) {
            Log::error('Google OAuth Error: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            $detail = $this->extractGoogleErrorDetail($e);

            return redirect()->route($isConnectingGmail && Auth::check() ? 'transactions.email-import' : 'login')
                ->with('error', 'Gagal masuk dengan akun Google: '.$detail);
        }
    }

    /**
     * Connect Gmail account with readonly permissions for automated transaction extraction.
     */
    public function connectGmail(Request $request): RedirectResponse
    {
        if (! $this->isGoogleOAuthConfigured()) {
            return redirect()->route('transactions.email-import')
                ->with('error', 'Integrasi Gmail belum dikonfigurasi. Lengkapi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env terlebih dahulu.');
        }

        $request->session()->put('connecting_gmail', true);

        return Socialite::driver('google')
            ->scopes([
                'openid',
                'profile',
                'email',
                'https://www.googleapis.com/auth/gmail.readonly',
            ])
            ->with([
                'access_type' => 'offline',
                'prompt' => 'consent',
            ])
            ->redirect();
    }

    /**
     * Logout of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar.');
    }

    /**
     * Align local host (127.0.0.1 vs localhost) with the configured Google redirect origin
     * so the OAuth state session cookie matches the callback host.
     */
    protected function alignedLocalGoogleStartUrl(Request $request): ?string
    {
        $redirectUri = (string) config('services.google.redirect');
        $parts = parse_url($redirectUri);

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $callbackHost = strtolower($parts['host']);
        $requestHost = strtolower($request->getHost());
        $localHosts = ['localhost', '127.0.0.1'];

        if (! in_array($callbackHost, $localHosts, true) || ! in_array($requestHost, $localHosts, true)) {
            return null;
        }

        $callbackOrigin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (strtolower($request->getSchemeAndHttpHost()) === strtolower($callbackOrigin)) {
            return null;
        }

        return $callbackOrigin.route('auth.google', [], false);
    }

    /**
     * Determine whether Google OAuth credentials are configured.
     */
    protected function isGoogleOAuthConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    /**
     * Extract a readable error detail from an OAuth exception.
     */
    protected function extractGoogleErrorDetail(\Throwable $e): string
    {
        $detail = $e->getMessage();

        if (method_exists($e, 'getResponse') && $e->getResponse()) {
            try {
                $body = (string) $e->getResponse()->getBody();
                $json = json_decode($body, true);
                if (! empty($json['error_description'])) {
                    $detail = $json['error_description'];
                } elseif (! empty($json['error'])) {
                    $detail = is_string($json['error']) ? $json['error'] : json_encode($json['error']);
                }
            } catch (\Throwable) {
                // Fall back to original detail
            }
        }

        return empty($detail) ? class_basename($e) : $detail;
    }
}
