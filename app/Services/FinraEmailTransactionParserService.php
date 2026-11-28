<?php

namespace App\Services;

use App\Models\TransactionCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FinraEmailTransactionParserService
{
    /**
     * Parse raw email text/receipt and extract structured transaction details.
     *
     * @return array<string, mixed>
     */
    public function parse(string $content, ?string $subject = null, ?string $sender = null): array
    {
        $cleanContent = trim(strip_tags($content));
        $fullText = ($subject ? "Subjek: {$subject}\n" : '').($sender ? "Pengirim: {$sender}\n" : '').$cleanContent;

        // Try AI parser if Gemini API key exists
        $geminiKey = env('GEMINI_API_KEY');
        if (! empty($geminiKey)) {
            $aiResult = $this->parseWithGemini($fullText, $geminiKey);
            if ($aiResult && ($aiResult['success'] ?? false) && ($aiResult['amount'] ?? 0) > 0) {
                return $aiResult;
            }
        }

        // Fallback to high-performance local intelligent rule parser
        return $this->parseWithRuleEngine($cleanContent, $subject, $sender);
    }

    /**
     * Intelligent local regex and rule parser for Indonesian banking & e-wallet emails.
     *
     * @return array<string, mixed>
     */
    public function parseWithRuleEngine(string $content, ?string $subject = null, ?string $sender = null): array
    {
        $text = strtolower($content.' '.($subject ?? '').' '.($sender ?? ''));

        // 1. Detect Provider / Channel
        $provider = 'Transaksi Digital';
        $paymentMethod = 'bank_transfer';

        if (str_contains($text, 'bca') || str_contains($text, 'klikbca') || str_contains($text, 'mybca')) {
            $provider = 'Bank Central Asia (BCA)';
            $paymentMethod = 'bank_transfer';
        } elseif (str_contains($text, 'mandiri') || str_contains($text, 'livin')) {
            $provider = 'Bank Mandiri (Livin\')';
            $paymentMethod = 'bank_transfer';
        } elseif (str_contains($text, 'brimo') || str_contains($text, 'bri')) {
            $provider = 'Bank Rakyat Indonesia (BRI)';
            $paymentMethod = 'bank_transfer';
        } elseif (str_contains($text, 'bni') || str_contains($text, 'wondr')) {
            $provider = 'Bank Negara Indonesia (BNI)';
            $paymentMethod = 'bank_transfer';
        } elseif (str_contains($text, 'gopay') || str_contains($text, 'gojek') || str_contains($text, 'gofood')) {
            $provider = 'GoPay';
            $paymentMethod = 'ewallet';
        } elseif (str_contains($text, 'ovo')) {
            $provider = 'OVO';
            $paymentMethod = 'ewallet';
        } elseif (str_contains($text, 'dana')) {
            $provider = 'DANA';
            $paymentMethod = 'ewallet';
        } elseif (str_contains($text, 'shopeepay') || str_contains($text, 'shopee')) {
            $provider = 'ShopeePay';
            $paymentMethod = 'ewallet';
        } elseif (str_contains($text, 'qris')) {
            $provider = 'QRIS';
            $paymentMethod = 'qris';
        } elseif (str_contains($text, 'tokopedia')) {
            $provider = 'Tokopedia';
            $paymentMethod = 'ewallet';
        }

        if (str_contains($text, 'qris')) {
            $paymentMethod = 'qris';
        }

        // 2. Detect Type (Income vs Expense)
        $isIncome = false;
        $incomeKeywords = [
            'transfer masuk', 'dana masuk', 'uang masuk', 'kredit', 'cr', 'top up masuk',
            'top-up berhasil', 'gaji', 'payroll', 'salary', 'menerima uang', 'penerimaan',
            'incoming transfer', 'credit', 'payment received',
        ];

        foreach ($incomeKeywords as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/i', $content.' '.($subject ?? ''))) {
                $isIncome = true;
                break;
            }
        }

        $type = $isIncome ? 'income' : 'expense';

        // 3. Extract Amount (IDR)
        $amount = $this->extractAmount($content);

        // 4. Extract Date
        $date = $this->extractDate($content);

        // 5. Extract Reference / Mutasi ID
        $referenceId = $this->extractReferenceId($content);

        // 6. Extract Merchant / Description
        $merchant = $this->extractMerchant($content, $provider);
        $description = $merchant ? "{$merchant} ({$provider})" : ($subject ? trim($subject) : "Transaksi {$provider}");

        // 7. Auto Map Category
        $category = $this->matchCategory($text, $type);

        return [
            'success' => $amount > 0,
            'source_name' => $provider,
            'type' => $type,
            'amount' => $amount,
            'amount_formatted' => 'Rp '.number_format($amount, 0, ',', '.'),
            'date' => $date,
            'description' => $description,
            'merchant' => $merchant,
            'payment_method' => $paymentMethod,
            'category_id' => $category?->id,
            'category_name' => $category?->name ?? 'Lain-lain',
            'reference_id' => $referenceId,
            'confidence' => $amount > 0 ? 0.90 : 0.40,
            'raw_excerpt' => mb_substr($content, 0, 300),
        ];
    }

    /**
     * Extract nominal amount from text.
     */
    protected function extractAmount(string $content): float
    {
        // Patterns:
        // Rp 150.000,00 | Rp. 150.000 | IDR 25,000 | Total: 45.000 | Nominal: Rp 1.500.000
        $patterns = [
            '/(?:rp|idr)\.?\s*([\d\.,]+)/i',
            '/(?:nominal|jumlah|total|sebesar)\s*(?::|=|\s)?\s*(?:rp|idr)?\.?\s*([\d\.,]+)/i',
            '/(?:debet|kredit|debit|credit)\s*(?::|=|\s)?\s*(?:rp|idr)?\.?\s*([\d\.,]+)/i',
            '/([\d\.,]+)\s*(?:idr|rupiah)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $content, $matches)) {
                foreach ($matches[1] as $raw) {
                    $cleaned = $this->normalizeNumberString($raw);
                    if ($cleaned > 0) {
                        return $cleaned;
                    }
                }
            }
        }

        return 0.0;
    }

    /**
     * Convert Indonesian formatted number "150.000,00" or "150,000.00" to float.
     */
    protected function normalizeNumberString(string $val): float
    {
        $val = trim($val, " \t\n\r\0\x0B.,");

        // Format: 150.000,00 (Indonesian standard)
        if (preg_match('/^(\d{1,3}(?:\.\d{3})+)(?:,(\d{1,2}))?$/', $val, $m)) {
            $num = str_replace('.', '', $m[1]);
            if (! empty($m[2])) {
                $num .= '.'.$m[2];
            }

            return (float) $num;
        }

        // Format: 150,000.00 (International standard)
        if (preg_match('/^(\d{1,3}(?:,\d{3})+)(?:\.(\d{1,2}))?$/', $val, $m)) {
            $num = str_replace(',', '', $m[1]);
            if (! empty($m[2])) {
                $num .= '.'.$m[2];
            }

            return (float) $num;
        }

        // Simple digits: 50000 or 50000.00
        $clean = preg_replace('/[^\d\.]/', '', str_replace(',', '.', $val));

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    /**
     * Extract date from text or return today.
     */
    protected function extractDate(string $content): string
    {
        // 12 Okt 2026 / 12 Oktober 2026 / 12-10-2026 / 2026-10-12
        $monthMap = [
            'jan' => '01', 'januari' => '01',
            'feb' => '02', 'februari' => '02',
            'mar' => '03', 'maret' => '03',
            'apr' => '04', 'april' => '04',
            'mei' => '05', 'may' => '05',
            'jun' => '06', 'juni' => '06',
            'jul' => '07', 'juli' => '07',
            'agu' => '08', 'agustus' => '08', 'aug' => '08',
            'sep' => '09', 'september' => '09',
            'okt' => '10', 'oktober' => '10', 'oct' => '10',
            'nov' => '11', 'november' => '11',
            'des' => '12', 'desember' => '12', 'dec' => '12',
        ];

        // DD-MM-YYYY or DD/MM/YYYY
        if (preg_match('/(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})/', $content, $m)) {
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $year = $m[3];

            return "{$year}-{$month}-{$day}";
        }

        // DD MonthName YYYY
        if (preg_match('/(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})/', $content, $m)) {
            $monthName = strtolower(substr($m[2], 0, 3));
            if (isset($monthMap[$monthName])) {
                $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                $month = $monthMap[$monthName];
                $year = $m[3];

                return "{$year}-{$month}-{$day}";
            }
        }

        return Carbon::now()->toDateString();
    }

    /**
     * Extract transaction/receipt reference ID.
     */
    protected function extractReferenceId(string $content): ?string
    {
        $patterns = [
            '/(?:no\.?\s*referensi|ref\.?\s*no|id\s*transaksi|no\s*transaksi|order\s*id|invoice)\s*[:=]?\s*([A-Za-z0-9\-_]{6,30})/i',
            '/(?:NMID|RRN)\s*[:=]?\s*([A-Za-z0-9]{6,25})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content, $m)) {
                return trim($m[1]);
            }
        }

        return null;
    }

    /**
     * Extract merchant or beneficiary name.
     */
    protected function extractMerchant(string $content, string $provider): ?string
    {
        $patterns = [
            '/(?:ke|penerima|merchant|merchant\s*name|toko|tujuan)\s*[:=]?\s*([^\n\r,]{3,40})/i',
            '/(?:pembayaran\s*(?:di|ke|untuk))\s*[:=]?\s*([^\n\r,]{3,40})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content, $m)) {
                $raw = trim($m[1]);
                $cleaned = preg_replace('/^(pt\.?|cv\.?|toko)\s*/i', '', $raw);

                return ucwords(strtolower(trim($cleaned)));
            }
        }

        return null;
    }

    /**
     * Auto match TransactionCategory based on keywords.
     */
    protected function matchCategory(string $text, string $type): ?TransactionCategory
    {
        if ($type === 'income') {
            if (str_contains($text, 'gaji') || str_contains($text, 'salary') || str_contains($text, 'payroll')) {
                return TransactionCategory::where('name', 'like', '%Gaji%')->first();
            }
            if (str_contains($text, 'dividen') || str_contains($text, 'reksa dana') || str_contains($text, 'bunga')) {
                return TransactionCategory::where('name', 'like', '%Dividen%')->first();
            }

            return TransactionCategory::where('name', 'like', '%Freelance%')->first()
                ?? TransactionCategory::where('type', 'income')->first();
        }

        // Expense mapping
        $rules = [
            'Makanan & Minuman' => ['kopi', 'makan', 'resto', 'cafe', 'mcd', 'kfc', 'gofood', 'grabfood', 'shopeefood', 'starbucks', 'indomaret', 'alfamart', 'bakso', 'mie', 'sate', 'warung', 'food'],
            'Transportasi' => ['gojek', 'goride', 'gocar', 'grab', 'maxim', 'pertamina', 'spbu', 'bensin', 'shell', 'tol', 'kai', 'kereta', 'tiket', 'parkir'],
            'Tempat Tinggal & Utilitas' => ['pln', 'listrik', 'pdam', 'air', 'wifi', 'indihome', 'biznet', 'myrepublic', 'sewa', 'kost', 'kontrakan', 'iuran'],
            'Kesehatan & Medis' => ['apotek', 'halodoc', 'alodokter', 'kimia farma', 'k24', 'dokter', 'klinik', 'rumah sakit', 'obat'],
            'Belanja & Kebutuhan' => ['tokopedia', 'shopee', 'lazada', 'blibli', 'superindo', 'hypermart', 'transmart', 'alfamidi', 'mall', 'baju', 'uniqlo'],
            'Hiburan & Lifestyle' => ['netflix', 'spotify', 'youtube', 'bioskop', 'cgv', 'cinema', 'game', 'steam', 'playstation', 'nongkrong'],
            'Investasi & Tabungan Terencana' => ['bibit', 'bareksa', 'ajaib', 'stockbit', 'pluang', 'indodax', 'tokocrypto', 'sbn', 'emas'],
            'Pendidikan & Pengembangan Diri' => ['kursus', 'udemy', 'buku', 'gramedia', 'kuliah', 'spp', 'sekolah', 'seminar'],
        ];

        foreach ($rules as $categoryName => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($text, $kw)) {
                    $cat = TransactionCategory::where('name', 'like', "%{$categoryName}%")->first();
                    if ($cat) {
                        return $cat;
                    }
                }
            }
        }

        // Fallback to Makanan & Minuman or Lain-lain
        return TransactionCategory::where('name', 'like', '%Lain-lain%')->first()
            ?? TransactionCategory::where('type', 'expense')->first();
    }

    /**
     * Optional advanced extraction using Gemini 1.5 Flash.
     *
     * @return array<string, mixed>|null
     */
    protected function parseWithGemini(string $text, string $apiKey): ?array
    {
        try {
            $prompt = <<<EOT
Kamu adalah AI Financial Assistant FINRA untuk perbankan dan e-wallet Indonesia.
Analisis teks bukti transaksi / email mutasi berikut dan kembalikan HANYA JSON murni tanpa markdown triple backticks.

Format JSON yang wajib kamu kembalikan:
{
  "success": true,
  "source_name": "Nama Bank/Platform (misal: BCA, GoPay, Mandiri, BRI, QRIS)",
  "type": "expense" atau "income",
  "amount": 45000 (angka integer/float tanpa titik/koma format mata uang),
  "date": "YYYY-MM-DD",
  "description": "Deskripsi transaksi singkat dan informatif",
  "merchant": "Nama Toko / Penerima / Pengirim",
  "payment_method": "qris" atau "bank_transfer" atau "ewallet" atau "credit_card",
  "category_name": "Salah satu dari: Makanan & Minuman, Transportasi, Tempat Tinggal & Utilitas, Kesehatan & Medis, Belanja & Kebutuhan, Hiburan & Lifestyle, Pendidikan & Pengembangan Diri, Investasi & Tabungan Terencana, Gaji Pokok & Tunjangan, Freelance & Side Project, Lain-lain",
  "reference_id": "Nomor referensi transaksi jika ada atau null"
}

Teks Transaksi / Email:
{$text}
EOT;

            $response = Http::withOptions([
                'force_ip_resolve' => 'v4',
                'connect_timeout' => 10,
                'curl' => [
                    CURLOPT_RESOLVE => [
                        'generativelanguage.googleapis.com:443:172.217.114.4',
                        'generativelanguage.googleapis.com:443:172.217.119.4',
                        'generativelanguage.googleapis.com:443:172.217.112.4',
                    ],
                ],
            ])->timeout(20)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'maxOutputTokens' => 500,
                ],
            ]);

            if ($response->successful()) {
                $candidates = $response->json('candidates');
                $rawOutput = $candidates[0]['content']['parts'][0]['text'] ?? '';
                $cleanJson = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawOutput)));
                $data = json_decode($cleanJson, true);

                if (is_array($data) && ! empty($data['amount'])) {
                    $category = TransactionCategory::where('name', $data['category_name'] ?? '')->first()
                        ?? TransactionCategory::where('type', $data['type'] ?? 'expense')->first();

                    $data['category_id'] = $category?->id;
                    $data['amount'] = (float) $data['amount'];
                    $data['amount_formatted'] = 'Rp '.number_format($data['amount'], 0, ',', '.');
                    $data['confidence'] = 0.98;
                    $data['raw_excerpt'] = mb_substr($text, 0, 300);

                    return $data;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gemini Email Parse Fallback: '.$e->getMessage());
        }

        return null;
    }
}
