<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FinraGmailSyncService
{
    public function __construct(
        protected FinraEmailTransactionParserService $parserService
    ) {}

    /**
     * Synchronize and extract transactions from the user's Gmail inbox.
     *
     * @return array<string, mixed>
     */
    public function syncUserGmail(User $user, int $maxEmails = 15): array
    {
        if (empty($user->google_access_token)) {
            return [
                'success' => false,
                'message' => 'Akun Google Anda belum memberikan izin akses Gmail. Silakan hubungkan Gmail terlebih dahulu.',
                'synced_count' => 0,
                'transactions' => [],
            ];
        }

        // 1. Refresh token if expired
        $token = $this->ensureValidToken($user);
        if (! $token) {
            return [
                'success' => false,
                'message' => 'Sesi otorisasi Google telah kedaluwarsa. Silakan hubungkan ulang akun Google Anda.',
                'synced_count' => 0,
                'transactions' => [],
            ];
        }

        try {
            // 2. Query Gmail messages matching banking, mutasi, and e-wallet keywords
            $query = 'subject:(notifikasi OR transfer OR "bukti transaksi" OR mutasi OR debit OR kredit OR receipt OR invoice OR GoPay OR OVO OR QRIS OR ShopeePay OR Dana OR BCA OR Mandiri OR BRI OR BNI)';

            $listResponse = Http::withToken($token)
                ->timeout(10)
                ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', [
                    'q' => $query,
                    'maxResults' => $maxEmails,
                ]);

            if ($listResponse->failed()) {
                Log::error('Gmail API List Error: '.$listResponse->body());

                return [
                    'success' => false,
                    'message' => 'Gagal membaca pesan Gmail: '.$listResponse->json('error.message', 'Akses ditolak.'),
                    'synced_count' => 0,
                    'transactions' => [],
                ];
            }

            $messages = $listResponse->json('messages', []);
            $imported = [];
            $skipped = 0;

            foreach ($messages as $msg) {
                $msgId = $msg['id'];

                // Prevent duplicate imports
                if (Transaction::where('email_reference_id', $msgId)->exists()) {
                    $skipped++;

                    continue;
                }

                // Fetch message detail
                $detailResponse = Http::withToken($token)
                    ->timeout(8)
                    ->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$msgId}?format=full");

                if ($detailResponse->failed()) {
                    continue;
                }

                $msgData = $detailResponse->json();
                $headers = collect($msgData['payload']['headers'] ?? []);
                $subject = $headers->firstWhere('name', 'Subject')['value'] ?? '';
                $from = $headers->firstWhere('name', 'From')['value'] ?? '';
                $snippet = $msgData['snippet'] ?? '';

                // Extract body text
                $bodyText = $this->extractBodyText($msgData['payload'] ?? []);
                $combinedText = $bodyText ?: $snippet;

                // Parse with FINRA AI Parser
                $parsed = $this->parserService->parse($combinedText, $subject, $from);

                if (($parsed['success'] ?? false) && ($parsed['amount'] ?? 0) > 0) {
                    $transaction = Transaction::create([
                        'user_id' => $user->id,
                        'category_id' => $parsed['category_id'],
                        'type' => $parsed['type'],
                        'amount' => $parsed['amount'],
                        'date' => $parsed['date'],
                        'description' => $parsed['description'],
                        'payment_method' => $parsed['payment_method'] ?? 'bank_transfer',
                        'source' => 'gmail_sync',
                        'email_reference_id' => $msgId,
                        'notes' => 'Otomatis diimpor dari Gmail ('.$from.')',
                    ]);

                    $imported[] = [
                        'id' => $transaction->id,
                        'subject' => $subject,
                        'from' => $from,
                        'amount' => $parsed['amount'],
                        'amount_formatted' => $parsed['amount_formatted'],
                        'description' => $parsed['description'],
                        'type' => $parsed['type'],
                        'date' => $parsed['date'],
                    ];
                } else {
                    $skipped++;
                }
            }

            // Update user sync status
            $user->update([
                'gmail_sync_enabled' => true,
                'gmail_last_synced_at' => now(),
            ]);

            return [
                'success' => true,
                'message' => count($imported) > 0
                    ? 'Berhasil mengimpor '.count($imported).' transaksi baru dari Gmail Anda!'
                    : 'Tidak ada email transaksi baru yang perlu diimpor ('.$skipped.' telah sinkron).',
                'synced_count' => count($imported),
                'skipped_count' => $skipped,
                'transactions' => $imported,
            ];
        } catch (\Throwable $e) {
            Log::error('Gmail Sync Exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat sinkronisasi Gmail: '.$e->getMessage(),
                'synced_count' => 0,
                'transactions' => [],
            ];
        }
    }

    /**
     * Ensure access token is valid, refreshing it if needed.
     */
    protected function ensureValidToken(User $user): ?string
    {
        $accessToken = $user->google_access_token;
        $expiresAt = $user->google_token_expires_at;

        // If token has not expired, return it
        if ($accessToken && $expiresAt && Carbon::parse($expiresAt)->isFuture()) {
            return $accessToken;
        }

        // Attempt refresh if refresh_token is present
        if ($user->google_refresh_token) {
            try {
                $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'refresh_token' => $user->google_refresh_token,
                    'grant_type' => 'refresh_token',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $newAccess = $data['access_token'];
                    $expiresIn = (int) ($data['expires_in'] ?? 3600);

                    $user->update([
                        'google_access_token' => $newAccess,
                        'google_token_expires_at' => Carbon::now()->addSeconds($expiresIn - 60),
                    ]);

                    return $newAccess;
                }
            } catch (\Throwable $e) {
                Log::warning('Google Token Refresh Failed: '.$e->getMessage());
            }
        }

        return $accessToken;
    }

    /**
     * Recursively extract plain text body from Gmail message payload parts.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function extractBodyText(array $payload): string
    {
        $body = '';

        if (! empty($payload['body']['data'])) {
            $decoded = base64_decode(strtr($payload['body']['data'], '-_', '+/'));
            if ($decoded) {
                return strip_tags($decoded);
            }
        }

        if (! empty($payload['parts'])) {
            foreach ($payload['parts'] as $part) {
                if (($part['mimeType'] ?? '') === 'text/plain' && ! empty($part['body']['data'])) {
                    $decoded = base64_decode(strtr($part['body']['data'], '-_', '+/'));
                    if ($decoded) {
                        return strip_tags($decoded);
                    }
                } elseif (($part['mimeType'] ?? '') === 'text/html' && ! empty($part['body']['data'])) {
                    $decoded = base64_decode(strtr($part['body']['data'], '-_', '+/'));
                    if ($decoded) {
                        $body .= ' '.strip_tags($decoded);
                    }
                }

                if (! empty($part['parts'])) {
                    $body .= ' '.$this->extractBodyText($part);
                }
            }
        }

        return trim($body);
    }
}
