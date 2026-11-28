<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Display the login page.
     */
    public function showLogin(): View
    {
        return view('auth.login');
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

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali di FINRA!');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
        ])->onlyInput('email');
    }

    /**
     * Display the registration page.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Handle user registration.
     */
    public function register(Request $request): RedirectResponse
    {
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
    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    /**
     * Handle real Google OAuth Callback.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $isConnectingGmail = session('connecting_gmail')
            || $request->get('state') === 'connect_gmail'
            || Auth::check()
            || ($request->has('scope') && str_contains($request->get('scope'), 'gmail'));

        session()->forget('connecting_gmail');

        if ($request->has('error')) {
            $errorDesc = $request->get('error_description') ?: $request->get('error');

            if ($isConnectingGmail || Auth::check()) {
                return redirect()->route('transactions.email-import')
                    ->with('error', 'Otorisasi Gmail dibatalkan atau ditolak: '.$errorDesc);
            }

            return redirect()->route('login')
                ->with('error', 'Login Google dibatalkan atau ditolak: '.$errorDesc);
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            $tokenData = [
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ];

            if ($googleUser->token) {
                $tokenData['google_access_token'] = $googleUser->token;
            }
            if (! empty($googleUser->refreshToken)) {
                $tokenData['google_refresh_token'] = $googleUser->refreshToken;
            }
            if (! empty($googleUser->expiresIn)) {
                $tokenData['google_token_expires_at'] = Carbon::now()->addSeconds((int) $googleUser->expiresIn);
            }
            if ($isConnectingGmail) {
                $tokenData['gmail_sync_enabled'] = true;
            }

            if ($user) {
                $user->update($tokenData);
            } else {
                $tokenData['name'] = $googleUser->getName() ?? 'Pengguna Google';
                $tokenData['email'] = $googleUser->getEmail();
                $tokenData['password'] = Hash::make(Str::random(24));

                $user = User::create($tokenData);
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            if ($isConnectingGmail) {
                return redirect()->route('transactions.email-import')
                    ->with('success', 'Akun Gmail Anda berhasil terhubung dengan izin baca mutasi!');
            }

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Berhasil masuk menggunakan akun Google Anda!');
        } catch (\Throwable $e) {
            Log::error('Google OAuth Error: '.$e->getMessage(), [
                'exception' => $e,
            ]);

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

            if (empty($detail)) {
                $detail = class_basename($e);
            }

            return redirect()->route('login')
                ->with('error', 'Gagal masuk dengan akun Google: '.$detail);
        }
    }

    /**
     * Connect Gmail account with readonly permissions for automated transaction extraction.
     */
    public function connectGmail(): RedirectResponse
    {
        session(['connecting_gmail' => true]);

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
                'state' => 'connect_gmail',
            ])
            ->stateless()
            ->redirect();
    }

    /**
     * Callback for Gmail connection.
     */
    public function handleGmailCallback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('transactions.email-import')
                ->with('error', 'Otorisasi Gmail dibatalkan: '.$request->get('error_description', $request->get('error')));
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            $user = Auth::user();

            if (! $user) {
                $user = User::where('google_id', $googleUser->getId())
                    ->orWhere('email', $googleUser->getEmail())
                    ->first();

                if ($user) {
                    Auth::login($user);
                }
            }

            if ($user) {
                $user->update([
                    'google_access_token' => $googleUser->token,
                    'google_refresh_token' => $googleUser->refreshToken ?: $user->google_refresh_token,
                    'google_token_expires_at' => $googleUser->expiresIn ? Carbon::now()->addSeconds((int) $googleUser->expiresIn) : null,
                    'gmail_sync_enabled' => true,
                ]);
            }

            return redirect()->route('transactions.email-import')
                ->with('success', 'Akun Gmail Anda berhasil terhubung! Anda sekarang dapat menarik email mutasi secara otomatis.');
        } catch (\Throwable $e) {
            Log::error('Gmail Connect Error: '.$e->getMessage());

            return redirect()->route('transactions.email-import')
                ->with('error', 'Gagal menghubungkan Gmail: '.$e->getMessage());
        }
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
}
