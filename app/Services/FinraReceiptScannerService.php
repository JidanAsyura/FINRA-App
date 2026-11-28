<?php

namespace App\Services;

use App\Models\TransactionCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FinraReceiptScannerService
{
    /**
     * Scan and parse a receipt image using Gemini Vision API.
     *
     * @param  string  $base64Image  Raw base64 string or data URL
     * @param  string  $mimeType  Image MIME type (e.g. image/jpeg, image/png)
     * @return array<string, mixed>
     */
    public function scan(string $base64Image, string $mimeType = 'image/jpeg'): array
    {
        // Strip data-url prefix if present (data:image/jpeg;base64,...)
        if (str_contains($base64Image, ';base64,')) {
            [$header, $base64Image] = explode(';base64,', $base64Image);
            if (preg_match('/data:(image\/[a-zA-Z0-9\+\-\.]+)/', $header, $matches)) {
                $mimeType = $matches[1];
            }
        }

        $apiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
        if (empty($apiKey)) {
            return [
                'success' => false,
                'message' => 'API Key Gemini belum dikonfigurasi di file .env',
            ];
        }

        $candidateModels = [
            'gemini-3.5-flash',
            'gemini-flash-latest',
            'gemini-pro-latest',
            'gemini-3-flash-preview',
        ];

        $categoriesList = TransactionCategory::pluck('name')->implode(', ');

        $prompt = <<<EOT
Kamu adalah AI Finansial cerdas spesialis OCR Struk Belanja & Nota Pembayaran Indonesia (FINRA Receipt Scanner).
Analisis foto struk / nota transaksi belanja berikut ini dengan teliti.
Ekstrak informasinya dan kembalikan HANYA JSON MURNI tanpa markdown triple backticks (```json).

DAFTAR KATEGORI YANG TERSEDIA DI FINRA:
{$categoriesList}

ATURAN EKSTRAKSI:
1. "merchant": Nama toko/tempat/restoran (misal: "Indomaret", "Alfamart", "Starbucks", "Kopi Kenangan", "SPBU Pertamina", "Superindo", "Hokben", dll).
2. "date": Tanggal transaksi dalam format YYYY-MM-DD. Jika tahun tidak tertera, gunakan tahun sekarang (2026). Jika tanggal tidak terbaca, gunakan tanggal hari ini.
3. "amount": Angka Grand Total / Total Akhir yang dibayar pembeli (setelah diskon, PPN/pajak, service charge). Harus berupa angka murni (integer/float), tanpa "Rp", titik, atau koma ribuan.
4. "payment_method": Salah satu dari: "cash", "e_wallet", "bank_transfer", "credit_card".
5. "category_name": Pilih satu kategori yang paling cocok dari daftar kategori di atas.
6. "description": Buat judul deskripsi ringkas, misal: "Belanja di [Merchant]".
7. "items": Array daftar item barang yang dibeli (jika terbaca jelas). Tiap item berisi: {"name": string, "price": number, "qty": number}.
8. "notes": Ringkasan item atau catatan tambahan struk.

FORMAT JSON:
{
  "success": true,
  "merchant": "Nama Toko",
  "date": "YYYY-MM-DD",
  "amount": 48500,
  "payment_method": "cash",
  "category_name": "Makanan & Minuman",
  "description": "Belanja di Indomaret",
  "items": [
    {"name": "Roti Coklat", "price": 15000, "qty": 1},
    {"name": "Kopi Susu", "price": 12000, "qty": 1}
  ],
  "notes": "2 item belanjaan"
}

Jika gambar sama sekali bukan struk belanjaan, buram tak terbaca, atau kosong, kembalikan:
{
  "success": false,
  "message": "Gambar tidak tampak seperti struk belanjaan atau terlalu buram untuk dibaca. Mohon foto ulang dengan pencahayaan yang cukup."
}
EOT;

        $body = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => trim($base64Image),
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'maxOutputTokens' => 1500,
            ],
        ];

        foreach ($candidateModels as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
                $response = Http::withOptions([
                    'force_ip_resolve' => 'v4',
                    'connect_timeout' => 12,
                    'curl' => [
                        CURLOPT_RESOLVE => [
                            'generativelanguage.googleapis.com:443:172.217.114.4',
                            'generativelanguage.googleapis.com:443:172.217.119.4',
                            'generativelanguage.googleapis.com:443:172.217.112.4',
                        ],
                    ],
                ])->timeout(30)->post($url, $body);

                if ($response->successful()) {
                    $rawText = $response->json('candidates.0.content.parts.0.text') ?? '';
                    $cleanJson = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawText)));
                    $data = json_decode($cleanJson, true);

                    if (is_array($data) && isset($data['success'])) {
                        if ($data['success'] && ! empty($data['amount'])) {
                            // Find matching category ID
                            $matchedCat = null;
                            if (! empty($data['category_name'])) {
                                $matchedCat = TransactionCategory::where('name', 'like', "%{$data['category_name']}%")->first();
                            }
                            if (! $matchedCat) {
                                $matchedCat = TransactionCategory::where('name', 'like', '%Makanan%')->first()
                                    ?? TransactionCategory::where('type', 'expense')->first();
                            }

                            $data['category_id'] = $matchedCat?->id;
                            $data['category_name'] = $matchedCat?->name ?? 'Pengeluaran';
                            $data['amount'] = (float) $data['amount'];
                            $data['amount_formatted'] = 'Rp '.number_format($data['amount'], 0, ',', '.');
                            $data['date'] = ! empty($data['date']) ? $data['date'] : Carbon::now()->toDateString();
                            $data['model_used'] = $model;

                            return $data;
                        }

                        if (! $data['success']) {
                            return $data;
                        }
                    }
                } else {
                    Log::warning("Gemini Receipt Scan ({$model}) failed: ".$response->status().' - '.$response->body());
                }
            } catch (\Throwable $e) {
                Log::error("Gemini Receipt Scan ({$model}) Exception: ".$e->getMessage());
            }
        }

        return [
            'success' => false,
            'message' => 'Gagal membaca struk belanjaan via AI. Silakan pastikan gambar jelas dan coba kembali.',
        ];
    }
}
