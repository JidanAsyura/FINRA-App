<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FinraChatbotService
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService,
        protected FinraForecastService $forecastService,
        protected FinraBudgetRecommendationService $budgetService,
        protected FinraMarketAnalysisService $marketAnalysisService,
    ) {}

    /**
     * Process user query and return intelligent AI response.
     *
     * @return array<string, mixed>
     */
    public function reply(string $userMessage, string $sessionId = 'default', ?User $user = null): array
    {
        // 1. Save user message
        ChatMessage::create([
            'user_id' => $user?->id,
            'session_id' => $sessionId,
            'role' => 'user',
            'message' => $userMessage,
        ]);

        // 2. Fetch live financial context
        $context = $this->buildLiveContext($user);

        // 3. Fetch recent conversation history for multi-turn context
        $history = $this->getRecentConversationHistory($sessionId, $user?->id);

        // 4. Generate response (Gemini API with fallback to local intelligent engine)
        $aiResponse = $this->generateResponse($userMessage, $context, $history, $user);

        // 5. Save assistant reply
        ChatMessage::create([
            'user_id' => $user?->id,
            'session_id' => $sessionId,
            'role' => 'assistant',
            'message' => $aiResponse['text'],
            'data_context' => $aiResponse['data'] ?? null,
        ]);

        return $aiResponse;
    }

    /**
     * Get recent conversation history formatted for context.
     *
     * @return array<int, array{role: string, message: string}>
     */
    protected function getRecentConversationHistory(string $sessionId, ?int $userId = null): array
    {
        $query = ChatMessage::query();

        if ($userId) {
            $query->where('user_id', $userId);
        } else {
            $query->where('session_id', $sessionId);
        }

        return $query->latest()
            ->take(8)
            ->get()
            ->reverse()
            ->map(fn (ChatMessage $msg) => [
                'role' => $msg->role,
                'message' => $msg->message,
            ])
            ->values()
            ->all();
    }

    /**
     * Gather live financial statistics for context-awareness.
     *
     * @return array<string, mixed>
     */
    public function buildLiveContext(?User $user = null): array
    {
        $userId = $user?->id;
        $summary = $this->analyticsService->getMonthlySummary(user: $userId);
        $categories = $this->analyticsService->getCategoryExpenses(user: $userId);
        $health = $this->analyticsService->calculateFinancialHealthScore(user: $userId);
        $forecast = $this->forecastService->getProjections(3, 0.0, $userId);

        $goalsQuery = FinancialGoal::query();
        if ($userId) {
            $goalsQuery->where('user_id', $userId);
        }
        $goals = $goalsQuery->get();

        $topCategory = $categories->first();
        $overBudget = $categories->where('is_over_budget', true);

        return [
            'month' => $summary['month_label'],
            'income' => $summary['income'],
            'expense' => $summary['expense'],
            'net_balance' => $summary['net_balance'],
            'savings_rate' => $summary['savings_rate'],
            'daily_burn_rate' => $summary['daily_burn_rate'],
            'health_score' => $health['score'],
            'health_grade' => $health['grade'],
            'top_category' => $topCategory ? $topCategory['name'] : 'Belum ada',
            'top_category_spent' => $topCategory ? $topCategory['spent'] : 0,
            'over_budget_count' => $overBudget->count(),
            'runway_months' => $forecast['baseline']['runway_months'],
            'goals_count' => $goals->count(),
            'completed_goals_count' => $goals->where('is_completed', true)->count(),
        ];
    }

    /**
     * Generate response via Gemini API if key configured, or local rule-based AI engine.
     *
     * @param  array<string, mixed>  $context
     * @param  array<int, array{role: string, message: string}>  $history
     * @return array{text: string, data?: array<string, mixed>, suggestions?: array<int, string>}
     */
    protected function generateResponse(string $prompt, array $context, array $history = [], ?User $user = null): array
    {
        // 1. Try Google Gemini API if configured
        $apiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
        if (! empty($apiKey)) {
            $geminiResponse = $this->queryGemini($prompt, $context, $history, $user, $apiKey);
            if ($geminiResponse) {
                return $geminiResponse;
            }
        }

        // 2. Fallback to local rule-based engine if Gemini is offline or not configured
        return $this->generateLocalResponse($prompt, $context);
    }

    /**
     * Query Google Gemini API with rich financial context and conversational history.
     *
     * @param  array<string, mixed>  $context
     * @param  array<int, array{role: string, message: string}>  $history
     * @return array{text: string, suggestions?: array<int, string>}|null
     */
    protected function queryGemini(string $prompt, array $context, array $history, ?User $user, string $apiKey): ?array
    {
        try {
            $userName = $user?->name ?? 'Pengguna FINRA';
            $configuredModel = config('services.gemini.model', 'gemini-3.5-flash-lite');
            // Prioritize fast, high-availability models with generous free quotas
            $candidateModels = array_unique(array_filter([
                $configuredModel,
                'gemini-3.5-flash-lite',
                'gemini-3.5-flash',
                'gemini-flash-latest',
                'gemini-3.1-flash-lite',
            ]));

            $incomeFmt = number_format($context['income'], 0, ',', '.');
            $expenseFmt = number_format($context['expense'], 0, ',', '.');
            $netFmt = number_format($context['net_balance'], 0, ',', '.');
            $burnFmt = number_format($context['daily_burn_rate'], 0, ',', '.');
            $topFmt = number_format($context['top_category_spent'], 0, ',', '.');

            $systemInstruction = <<<EOT
Kamu adalah "FINRA AI", asisten penasihat keuangan pribadi cerdas (Personal Financial Advisor) untuk {$userName} di aplikasi FINRA.
Karakter: Ramah, bijak, solutif, realistis, dan menyemangati secara finansial.
Gunakan Bahasa Indonesia yang luwes, santai tapi profesional. Gunakan format Markdown rapi (bullet points, bold, emoji yang relevan).

DATA KEUANGAN REAL-TIME PENGGUNA ({$context['month']}):
- Pemasukan Bulan Ini: Rp {$incomeFmt}
- Pengeluaran Bulan Ini: Rp {$expenseFmt}
- Arus Kas Bersih (Net): Rp {$netFmt}
- Rasio Tabungan (Savings Rate): {$context['savings_rate']}%
- Burn Rate Harian: Rp {$burnFmt} / hari
- Skor Kesehatan Finansial: {$context['health_score']}/100 (Grade: {$context['health_grade']})
- Kategori Pengeluaran Terbesar: {$context['top_category']} (Rp {$topFmt})
- Kategori Over-Budget: {$context['over_budget_count']} kategori
- Cadangan Dana (Runway): {$context['runway_months']} bulan
- Target Finansial Aktif: {$context['goals_count']} target ({$context['completed_goals_count']} selesai)

KEAHLIAN KHUSUS - FACTOR INVESTING (FAMA-FRENCH FIVE-FACTOR MODEL):
Kamu sangat menguasai teori investasi kuantitatif Eugene Fama & Kenneth French (2015) yang meraih Nobel Ekonomi:
1. MKT (Market Beta): Premi fluktuasi pasar saham vs aset bebas risiko (SBN/BI-Rate).
2. SMB (Small Minus Big): Premi ukuran kapitalisasi. Saham small-mid cap cenderung mengalahkan mega cap dalam horizon panjang.
3. HML (High Minus Low PBV): Value premium. Saham bervaluasi murah dengan dividen tinggi mengungguli saham mahal (growth/hype).
4. RMW (Robust Minus Weak Operating Profit): Quality premium. Perusahaan berprofitabilitas tinggi (ROE kuat, margin tebal) lebih konsisten mencetak return.
5. CMA (Conservative Minus Aggressive Capex): Investment factor. Perusahaan yang belanja modalnya hati-hati dan utangnya rendah (DER rendah) lebih tahan krisis.

PANDUAN MENJAWAB:
1. Jawab pertanyaan pengguna SECARA LANGSUNG, NYAMBUNG, dan relevan dengan topik yang ditanyakan.
2. Pertanyaan user bisa sangat beragam, mulai dari pertanyaan langsung tentang kondisi dompetnya, pertanyaan konseptual, hingga SKENARIO PERANDAI-ANDAIAN (what-if analysis, simulasi pembelian, kredit cicilan, rencana nabung, kalkulasi compound interest/bunga majemuk, dll).
3. Jika user bertanya mengenai investasi, rekomendasi saham/portofolio, atau Fama-French, hubungkan dengan kondisi Runway dan kapasitas keuangannya saat ini, lalu berikan rekomendasi berbasis alokasi faktor (Quality/RMW, Value/HML, Small-Cap/SMB, Market Beta).
4. Jika user membuat skenario perandaian atau simulasi tabungan/investasi (contoh: "Misal saya nabung 2 juta perbulan selama 20 tahun return 8% kekumpul berapa?", "Kalau beli motor cicil 1 juta aman ga?"), lakukan kalkulasi matematis yang akurat dan berikan perbandingan realistis dengan kondisi keuangannya!
5. Berikan saran alokasi yang cerdas (misal: aturan 50/30/20, dana darurat 3-6 bulan, atau instrumen SBN/RDPU/Saham jika relevan).
6. Di bagian akhir jawaban, kamu BISA memberikan 2-3 ide pertanyaan lanjutan singkat.
EOT;

            // Build Gemini contents array with strictly valid alternating conversation history
            $contents = [];
            $pastHistory = array_slice($history, 0, -1);
            $lastRole = null;

            foreach ($pastHistory as $h) {
                $role = $h['role'] === 'user' ? 'user' : 'model';

                // First turn must be user
                if (empty($contents) && $role !== 'user') {
                    continue;
                }

                // Avoid duplicate consecutive roles
                if ($role === $lastRole) {
                    continue;
                }

                $contents[] = [
                    'role' => $role,
                    'parts' => [
                        ['text' => $h['message']],
                    ],
                ];
                $lastRole = $role;
            }

            // Ensure last turn before prompt was model (so current turn is user)
            if ($lastRole === 'user') {
                array_pop($contents);
            }

            // Append current user message
            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                ],
            ];

            $httpOptions = [
                'force_ip_resolve' => 'v4',
                'connect_timeout' => 12,
                'curl' => [
                    CURLOPT_RESOLVE => [
                        'generativelanguage.googleapis.com:443:172.217.114.4',
                        'generativelanguage.googleapis.com:443:172.217.119.4',
                        'generativelanguage.googleapis.com:443:172.217.112.4',
                        'generativelanguage.googleapis.com:443:172.217.118.4',
                        'generativelanguage.googleapis.com:443:172.217.115.4',
                    ],
                ],
            ];

            foreach ($candidateModels as $model) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                $response = Http::withOptions($httpOptions)->timeout(35)->post($url, [
                    'system_instruction' => [
                        'parts' => [
                            ['text' => $systemInstruction],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 1500,
                    ],
                ]);

                if ($response->successful()) {
                    $candidates = $response->json('candidates');
                    $replyText = $candidates[0]['content']['parts'][0]['text'] ?? null;

                    if (! empty($replyText)) {
                        return [
                            'text' => trim($replyText),
                            'suggestions' => [
                                'Bagaimana simulasi skenario keuangan lainnya?',
                                'Berapa persen alokasi untuk dana darurat?',
                                'Evaluasi pos pengeluaran terbesarku',
                            ],
                        ];
                    }
                } else {
                    Log::warning("Gemini Chat API ({$model}) returned non-200: ".$response->status().' - '.$response->body());
                }
            }
        } catch (\Throwable $e) {
            Log::error('Gemini Chat API Error: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Fallback: Local rule-based AI engine.
     *
     * @param  array<string, mixed>  $context
     * @return array{text: string, data?: array<string, mixed>, suggestions?: array<int, string>}
     */
    protected function generateLocalResponse(string $prompt, array $context): array
    {
        $lower = strtolower(trim($prompt));

        // Format currencies
        $incomeFmt = 'Rp '.number_format($context['income'], 0, ',', '.');
        $expenseFmt = 'Rp '.number_format($context['expense'], 0, ',', '.');
        $netFmt = 'Rp '.number_format($context['net_balance'], 0, ',', '.');
        $topFmt = 'Rp '.number_format($context['top_category_spent'], 0, ',', '.');

        // Pattern matching & NLP intent handling
        // 0. Skenario Simulasi Nabung / Investasi Bunga Majemuk (Compound Interest)
        if (
            (str_contains($lower, 'nabung') || str_contains($lower, 'investasi') || str_contains($lower, 'simulasi') || str_contains($lower, 'kalo saya') || str_contains($lower, 'kalau saya') || str_contains($lower, 'kekumpul'))
            && (str_contains($lower, 'tahun') || str_contains($lower, 'thn') || str_contains($lower, 'bulan') || str_contains($lower, 'return') || str_contains($lower, '%') || str_contains($lower, 'bunga'))
        ) {
            // Extract monthly deposit (e.g. 2 juta, 2.000.000, 2jt, 500rb)
            $monthlyDeposit = 2000000;
            if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:juta|jt)/i', $lower, $m)) {
                $monthlyDeposit = (float) str_replace(',', '.', $m[1]) * 1000000;
            } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:ribu|rb|k)/i', $lower, $m)) {
                $monthlyDeposit = (float) str_replace(',', '.', $m[1]) * 1000;
            } elseif (preg_match('/(\d{1,3}(?:\.\d{3})+)/', $lower, $m)) {
                $monthlyDeposit = (float) str_replace('.', '', $m[1]);
            }

            // Extract years (e.g. 20 tahun, 10 thn)
            $years = 10;
            if (preg_match('/(\d+)\s*(?:tahun|thn)/i', $lower, $m)) {
                $years = (int) $m[1];
            }

            // Extract annual return rate (e.g. 8%, 10 persen)
            $returnRate = 0.08;
            if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:%|persen)/i', $lower, $m)) {
                $returnRate = ((float) str_replace(',', '.', $m[1])) / 100;
            }

            // Compound calculation: FV = P * (((1 + r/12)^(12*t) - 1) / (r/12))
            $months = $years * 12;
            $monthlyRate = $returnRate / 12;
            if ($monthlyRate > 0) {
                $fv = $monthlyDeposit * ((pow(1 + $monthlyRate, $months) - 1) / $monthlyRate);
            } else {
                $fv = $monthlyDeposit * $months;
            }

            $totalContributed = $monthlyDeposit * $months;
            $interestGained = max(0, $fv - $totalContributed);

            $fvFmt = 'Rp '.number_format($fv, 0, ',', '.');
            $depFmt = 'Rp '.number_format($monthlyDeposit, 0, ',', '.');
            $contribFmt = 'Rp '.number_format($totalContributed, 0, ',', '.');
            $gainFmt = 'Rp '.number_format($interestGained, 0, ',', '.');
            $ratePct = round($returnRate * 100, 1).'%';

            return [
                'text' => "Simulasi yang sangat cerdas! Berikut kalkulasi pertumbuhan dana jika Anda rutin menyisihkan **{$depFmt}/bulan** selama **{$years} tahun** ({$months} bulan) dengan asumsi imbal hasil **{$ratePct}/tahun** (*compound interest* bulanan):\n\n"
                    ."• 💰 **Total Modal yang Disetor:** {$contribFmt}\n"
                    ."• 📈 **Total Akumulasi Akhir (Pokok + Bunga):** **{$fvFmt}**\n"
                    ."• 🚀 **Keuntungan Bunga Majemuk:** **{$gainFmt}** (Uang Anda bertumbuh +".round(($interestGained / max(1, $totalContributed)) * 100)."% murni dari imbal hasil bunga berbunga!)\n\n"
                    ."💡 **Rekomendasi Strategis FINRA:**\n"
                    ."1. Untuk mencapai return {$ratePct}/tahun secara konsisten dalam 20 tahun, alokasikan ke kombinasi **SBN (Surat Berharga Negara)** kupon 6.5%+ dan **Saham Bluechip / Indeks IDX30** berbasis faktor Quality (RMW) & Value (HML).\n"
                    .'2. Kunci suksesnya adalah konsistensi metode DCA (*Dollar Cost Averaging*) tepat di awal bulan setelah gajian.',
                'suggestions' => [
                    'Bagaimana jika return investasinya 10% pertahun?',
                    'Berapa alokasi investasi yang cocok untuk kondisi keuanganku?',
                    'Bagaimana cara konsisten menabung setiap bulan?',
                ],
            ];
        }

        // 1. Kondisi Keuangan / Summary
        if (str_contains($lower, 'kondisi') || str_contains($lower, 'evaluasi') || str_contains($lower, 'bagaimana keuangan') || str_contains($lower, 'status keuangan') || str_contains($lower, 'ringkasan')) {
            $statusMood = $context['net_balance'] >= 0 ? 'dalam kondisi positif ✅' : 'sedang defisit ⚠️';

            return [
                'text' => "Halo! Berdasarkan analisis data keuangan Anda bulan **{$context['month']}**:\n\n"
                    ."• **Pemasukan:** {$incomeFmt}\n"
                    ."• **Pengeluaran:** {$expenseFmt}\n"
                    ."• **Arus Kas Bersih:** {$netFmt} ({$statusMood})\n"
                    ."• **Tingkat Tabungan (Savings Rate):** {$context['savings_rate']}%\n"
                    ."• **Skor Kesehatan Finansial:** {$context['health_score']}/100 ({$context['health_grade']})\n"
                    ."• **Pengeluaran Terbesar:** {$context['top_category']} ({$topFmt})\n\n"
                    .($context['net_balance'] >= 0
                        ? 'Pengelolaan Anda cukup terkontrol. Pertahankan rasio tabungan di atas 20% untuk mempercepat pencapaian target finansial!'
                        : 'Perhatian: Pengeluaran bulan ini melebihi pemasukan. Disarankan untuk memangkas pengeluaran pada pos sekunder seperti hiburan atau belanja.'),
                'suggestions' => [
                    'Apa pengeluaran terbesarku?',
                    'Bagaimana tips berhemat bulan ini?',
                    'Berapa proyeksi tabunganku 3 bulan lagi?',
                ],
            ];
        }

        // 2. Pengeluaran Terbesar / Boros
        if (str_contains($lower, 'terbesar') || str_contains($lower, 'boros') || str_contains($lower, 'kategori terbesar') || str_contains($lower, 'paling banyak')) {
            return [
                'text' => "Berdasarkan catatan transaksi bulan ini:\n\n"
                    ."🏆 **Pos Pengeluaran Terbesar:** {$context['top_category']}\n"
                    ."💰 **Total Terpakai:** {$topFmt}\n\n"
                    .'Rata-rata pengeluaran harian (burn rate) Anda saat ini adalah **Rp '.number_format($context['daily_burn_rate'], 0, ',', '.')."/hari**.\n\n"
                    ."💡 **Tips FINRA:** Coba tetapkan batas harian mikro atau gunakan metode amplop digital agar pengeluaran pada kategori {$context['top_category']} tidak melebihi anggaran yang dialokasikan.",
                'suggestions' => [
                    'Apakah ada anggaran yang over limit?',
                    'Rekomendasi alokasi anggaran cerdas',
                ],
            ];
        }

        // 3. Anggaran & Budgeting (50/30/20)
        if (str_contains($lower, 'budget') || str_contains($lower, 'anggaran') || str_contains($lower, '50-30-20') || str_contains($lower, '50/30/20') || str_contains($lower, 'over')) {
            $budgetAnalysis = $this->budgetService->getBudgetRuleAnalysis();
            $needsPct = $budgetAnalysis['actual']['needs_percent'];
            $wantsPct = $budgetAnalysis['actual']['wants_percent'];
            $savingsPct = $budgetAnalysis['actual']['savings_percent'];

            $overNote = $context['over_budget_count'] > 0
                ? "⚠️ Terdapat **{$context['over_budget_count']} kategori** yang telah melebihi batas anggaran yang ditentukan!"
                : '✅ Semua pos kategori masih aman berada dalam batas anggaran yang Anda tetapkan.';

            return [
                'text' => "Berikut evaluasi alokasi anggaran Anda berdasarkan **Metode 50/30/20**:\n\n"
                    ."1. **Kebutuhan Pokok (Needs):** {$needsPct}% (Standar ideal: 50%)\n"
                    ."2. **Keinginan & Lifestyle (Wants):** {$wantsPct}% (Standar ideal: 30%)\n"
                    ."3. **Tabungan & Investasi (Savings):** {$savingsPct}% (Standar ideal: 20%)\n\n"
                    ."{$overNote}\n\n"
                    .'FINRA telah menyiapkan fitur **Rekomendasi Anggaran Cerdas** di menu Budgeting yang dapat langsung Anda terapkan dengan satu klik!',
                'suggestions' => [
                    'Bagaimana cara menerapkan aturan 50-30-20?',
                    'Berapa proyeksi keuanganku ke depan?',
                ],
            ];
        }

        // 4. Proyeksi Keuangan & Runway
        if (str_contains($lower, 'proyeksi') || str_contains($lower, 'ramalan') || str_contains($lower, 'runway') || str_contains($lower, 'masa depan') || str_contains($lower, 'tahan berapa lama')) {
            $forecast = $this->forecastService->getProjections(3);
            $runway = $context['runway_months'];

            $trajText = '';
            foreach ($forecast['trajectory'] as $t) {
                $trajText .= "• **{$t['month_name']}:** Proyeksi Saldo Rp ".number_format($t['accumulated_savings'], 0, ',', '.').' (Net: +Rp '.number_format($t['projected_net'], 0, ',', '.').")\n";
            }

            return [
                'text' => "📈 **Proyeksi Keuangan 3 Bulan ke Depan (FINRA AI Forecast):**\n\n"
                    .$trajText."\n"
                    ."🛡️ **Cashflow Runway:** Cadangan dana Anda saat ini diperkirakan dapat bertahan selama **{$runway} bulan** tanpa adanya pemasukan baru dengan pola belanja saat ini.\n\n"
                    .'Anda juga dapat melakukan simulasi penyesuaian belanja pada halaman Proyeksi Keuangan.',
                'suggestions' => [
                    'Bagaimana cara menambah runway dana darurat?',
                    'Bagaimana progres target finansialku?',
                ],
            ];
        }

        // 5. Target Finansial / Goals
        if (str_contains($lower, 'target') || str_contains($lower, 'goal') || str_contains($lower, 'dana darurat') || str_contains($lower, 'menabung')) {
            $goals = FinancialGoal::all();
            if ($goals->isEmpty()) {
                return [
                    'text' => "Anda belum membuat Target Finansial (Financial Goals). Membuat target seperti **Dana Darurat (3-6x pengeluaran bulanan)** atau **Investasi Properti** sangat dianjurkan agar Anda memiliki arah finansial yang jelas.\n\nBuka menu **Financial Goals** untuk menambahkan target pertama Anda!",
                    'suggestions' => [
                        'Berapa dana darurat yang ideal untuk saya?',
                        'Tips konsisten menabung setiap bulan',
                    ],
                ];
            }

            $goalsList = '';
            foreach ($goals->take(4) as $g) {
                $goalsList .= "• **{$g->name}:** {$g->percentage}% (Rp ".number_format($g->current_amount, 0, ',', '.').' / Rp '.number_format($g->target_amount, 0, ',', '.').")\n";
            }

            return [
                'text' => "🎯 **Status Target Finansial Anda:**\n\n"
                    .$goalsList."\n"
                    .'💡 **Saran FINRA:** Sisihkan dana tabungan di awal bulan tepat setelah menerima pendapatan (metode *pay yourself first*), bukan dari sisa belanja di akhir bulan.',
                'suggestions' => [
                    'Berapa dana darurat yang ideal untuk saya?',
                    'Bagaimana proyeksi keuanganku ke depan?',
                ],
            ];
        }

        // 6. Financial Freedom / FIRE
        if (str_contains($lower, 'freedom') || str_contains($lower, 'fire') || str_contains($lower, 'kebebasan finansial') || str_contains($lower, 'pensiun dini')) {
            $monthlyExp = $context['expense'] > 0 ? $context['expense'] : 5000000;
            $fireTarget = $monthlyExp * 12 * 25; // 25x annual expense
            $fireTargetFmt = 'Rp '.number_format($fireTarget, 0, ',', '.');
            $monthlyPassive = 'Rp '.number_format(($fireTarget * 0.04) / 12, 0, ',', '.');

            return [
                'text' => "🏖️ **Target Financial Freedom (FIRE - Financial Independence, Retire Early):**\n\n"
                    ."Berdasarkan pengeluaran bulanan Anda sebesar **{$expenseFmt}**:\n\n"
                    ."• **Target Nomor FIRE Anda (Aturan 25x):** {$fireTargetFmt}\n"
                    ."• **Passive Income yang Dihasilkan (4% SWR):** {$monthlyPassive}/bulan\n\n"
                    ."Ketika portofolio investasi Anda mencapai {$fireTargetFmt}, Anda dapat menarik 4% setiap tahunnya tanpa pernah mengurangi nilai pokok modal Anda selamanya!\n\n"
                    .'FINRA menyediakan simulasi interaktif lengkap di menu **Financial Freedom (FIRE)**, termasuk spektrum Lean FIRE, Fat FIRE, dan kurva proyeksi waktu pencapaian.',
                'suggestions' => [
                    'Berapa rekomendasi investasiku per bulan?',
                    'Bagaimana cara memulai investasi untuk pemula?',
                    'Bagaimana kondisi keuanganku bulan ini?',
                ],
            ];
        }

        // 7. Analisis Pasar Real-Time & Rekomendasi Alokasi ("Pasar lagi bagus kemana?", "Harga emas?", "IHSG?")
        if (str_contains($lower, 'pasar') || str_contains($lower, 'ihsg') || str_contains($lower, 'kemana') || str_contains($lower, 'saham apa') || str_contains($lower, 'harga emas') || str_contains($lower, 'bitcoin') || str_contains($lower, 'crypto') || str_contains($lower, 'kurs') || str_contains($lower, 'dollar') || str_contains($lower, 'analisis')) {
            $analysis = $this->marketAnalysisService->analyzeMarket();
            $quotes = $analysis['market_data'];
            $sentiment = $analysis['sentiment'];
            $ihsgPrice = number_format($quotes['idx']['composite']['price'] ?? 7250, 1);
            $ihsgChange = $quotes['idx']['composite']['change_pct'] ?? 0;
            $usdIdr = 'Rp '.number_format($quotes['fx']['usd_idr'] ?? 16250);
            $goldPrice = 'Rp '.number_format($quotes['gold']['price_per_gram'] ?? 1450000);
            $btcPrice = 'Rp '.number_format($quotes['crypto']['btc']['price_idr'] ?? 1490000000);

            return [
                'text' => "📊 **Analisis Pasar Real-Time & Rekomendasi FINRA AI:**\n\n"
                    ."• **Indeks IHSG:** {$ihsgPrice} ({$ihsgChange}%)\n"
                    ."• **Kurs USD/IDR:** {$usdIdr}\n"
                    ."• **Emas Murni Antam (Est):** {$goldPrice} / gram\n"
                    ."• **Bitcoin (BTC):** {$btcPrice}\n"
                    ."• **Suku Bunga BI-Rate:** {$quotes['macro']['bi_rate']}%\n"
                    ."• **Skor Sentimen Pasar:** {$sentiment['score']}/100 ({$sentiment['label']})\n\n"
                    ."💡 **Kemana Sebaiknya Berinvestasi Saat Ini?**\n"
                    ."1. **Surat Berharga Negara (SBN / Obligasi) — SANGAT MENARIK (9.4/10):** Suku bunga BI-Rate berada pada level puncak ({$quotes['macro']['bi_rate']}%). Momen emas mengunci kupon 6.5%+ sebelum suku bunga dipangkas!\n"
                    ."2. **Saham Bluechip (BBCA / BBRI / BMRI) — AKUMULASI (DCA):** Lakukan akumulasi berkala karena fundamental perbankan Indonesia sangat kokoh.\n"
                    ."3. **Emas Logam Mulia — LINDUNG NILAI (10%):** Pertahankan porsi 10% untuk proteksi terhadap pelemahan nilai tukar.\n"
                    ."4. **Reksa Dana Pasar Uang (RDPU):** Parkir dana darurat Anda di sini agar likuid dan tetap bertumbuh bebas pajak.\n\n"
                    .'Buka menu **Rekomendasi Investasi** untuk melihat live market ticker interaktif dan simulator compound growth!',
                'suggestions' => [
                    'Berapa rekomendasi investasiku per bulan?',
                    'Bagaimana cara mencapai Financial Freedom?',
                    'Bagaimana kondisi keuanganku bulan ini?',
                ],
            ];
        }

        // 8. Rekomendasi Investasi & Portofolio
        if (str_contains($lower, 'investasi') || str_contains($lower, 'rekomendasi investasi') || str_contains($lower, 'reksadana') || str_contains($lower, 'reksa dana') || str_contains($lower, 'saham') || str_contains($lower, 'sbn') || str_contains($lower, 'dca')) {
            $surplus = max(0, $context['income'] - $context['expense']);
            $dcaCapacity = $surplus > 0 ? max(500000, round($surplus * 0.70)) : 1500000;
            $dcaFmt = 'Rp '.number_format($dcaCapacity, 0, ',', '.');

            return [
                'text' => "🪙 **Rekomendasi Strategi Investasi FINRA AI:**\n\n"
                    ."Berdasarkan kemampuan surplus kas Anda saat ini, Anda disarankan menyisihkan **{$dcaFmt} / bulan** secara rutin (metode Dollar Cost Averaging - DCA).\n\n"
                    ."📊 **Alokasi Portofolio Ideal (Profil Moderat):**\n"
                    ."• **35% Obligasi Negara (SBN / ORI / Sukuk):** Kupon pasti bulanan & bebas risiko gagal bayar.\n"
                    ."• **35% Saham Indeks (IDX30 / LQ45):** Pertumbuhan modal jangka panjang di atas inflasi.\n"
                    ."• **20% Reksa Dana Pasar Uang (RDPU):** Sangat likuid untuk cadangan dana darurat.\n"
                    ."• **10% Emas Logam Mulia:** Lindung nilai (safe haven) terhadap inflasi rupiah.\n\n"
                    .'Kunjungi menu **Rekomendasi Investasi** untuk mencoba kalkulator simulasi bunga berbunga (Compound Interest) dan tes profil risiko interaktif!',
                'suggestions' => [
                    'Bagaimana cara mencapai Financial Freedom?',
                    'Apa itu Bunga Majemuk (Compound Interest)?',
                    'Bagaimana kondisi keuanganku bulan ini?',
                ],
            ];
        }

        // 8. Fama-French Five-Factor Model & Factor Investing
        if (str_contains($lower, 'fama') || str_contains($lower, 'french') || str_contains($lower, 'five factor') || str_contains($lower, 'faktor') || str_contains($lower, 'smart beta') || str_contains($lower, 'smb') || str_contains($lower, 'hml') || str_contains($lower, 'rmw') || str_contains($lower, 'cma')) {
            $runway = $context['runway_months'] ?? 3.0;

            return [
                'text' => "🏛️ **Fama-French Five-Factor Model di FINRA:**\n\n"
                    ."Model kuantitatif Eugene Fama & Kenneth French (2015) membuktikan bahwa return saham digerakkan oleh 5 faktor sistematis:\n\n"
                    ."1. **Market Beta (MKT):** Risiko pasar umum (IHSG vs SBN/BI-Rate).\n"
                    ."2. **Size Factor (SMB - Small Minus Big):** Emiten small-mid cap berpotensi memberi premi pertumbuhan lebih tinggi.\n"
                    ."3. **Value Factor (HML - High Minus Low PBV):** Saham bervaluasi murah dengan dividen tinggi mengungguli saham hype.\n"
                    ."4. **Profitability (RMW - Robust Minus Weak):** Emiten dengan laba operasi dan ROE tinggi lebih konsisten mencetak laba.\n"
                    ."5. **Investment Style (CMA - Conservative Minus Aggressive):** Emiten dengan capex terukur dan utang rendah lebih tahan banting.\n\n"
                    ."💡 **Analisis Kapasitas Anda:** Dengan cadangan dana (runway) Anda saat ini sebesar **{$runway} bulan**, Anda memiliki kapasitas yang cukup baik untuk memanen kombinasi faktor **Quality (RMW)** dan **Value (HML)** di menu Rekomendasi Investasi!",
                'suggestions' => [
                    'Apa itu premi faktor SMB dan HML?',
                    'Bagaimana profil Fama-French yang cocok untuk saya?',
                    'Berapa alokasi investasi bulananku?',
                ],
            ];
        }

        // 9. Kamus Istilah Keuangan
        if (str_contains($lower, 'inflasi')) {
            return [
                'text' => "📉 **Apa itu Inflasi?**\n\nInflasi adalah penurunan daya beli mata uang dari waktu ke waktu, yang menyebabkan harga barang dan jasa secara umum mengalami kenaikan.\n\n**Tips:** Simpan uang Anda pada instrumen investasi yang memberikan imbal hasil (return) di atas rata-rata inflasi tahunan (misal: Reksadana, Obligasi Pemerintah, atau Saham).",
            ];
        }

        if (str_contains($lower, 'bunga majemuk') || str_contains($lower, 'compound interest')) {
            return [
                'text' => "🌱 **Bunga Majemuk (Compound Interest):**\n\nSering disebut sebagai 'keajaiban dunia ke-8', yaitu bunga yang dihitung tidak hanya dari modal awal tetapi juga dari akumulasi bunga sebelumnya ('bunga berbunga').\n\nSemakin awal Anda mulai berinvestasi secara rutin, efek bunga majemuk akan berlipat ganda secara eksponensial dalam jangka panjang.",
            ];
        }

        if (str_contains($lower, 'portofolio') || str_contains($lower, 'diversifikasi')) {
            return [
                'text' => "🧺 **Diversifikasi Portofolio:**\n\nPrinsip *'Don't put all your eggs in one basket'* (Jangan letakkan semua telur dalam satu keranjang). Diversifikasi menyebarkan dana Anda ke berbagai kelas aset (Pasar Uang, Obligasi, Saham, Emas) untuk meminimalisir risiko penurunan nilai portofolio.",
            ];
        }

        // 9. Pure Greeting vs General Financial Question
        $greetings = ['halo', 'hai', 'hi', 'hey', 'hello', 'selamat pagi', 'selamat siang', 'selamat malam', 'p', 'start', 'mulai', 'tes', 'test', 'assalamualaikum'];
        $isPureGreeting = in_array($lower, $greetings) || mb_strlen($lower) <= 4;

        if ($isPureGreeting) {
            return [
                'text' => "Halo! Saya **FINRA**, asisten analitik finansial cerdas Anda. Berikut rangkuman cepat kondisi akun Anda saat ini:\n\n"
                    ."• Saldo Bersih Bulan Ini: **{$netFmt}**\n"
                    ."• Health Score: **{$context['health_score']}/100** ({$context['health_grade']})\n"
                    ."• Pos Terbesar: **{$context['top_category']}**\n\n"
                    .'Ada yang ingin Anda tanyakan seputar evaluasi pengeluaran, simulasi tabungan/investasi, target Financial Freedom, atau anggaran 50/30/20?',
                'suggestions' => [
                    'Bagaimana target Financial Freedom saya?',
                    'Rekomendasi investasi apa yang cocok untuk saya?',
                    'Bagaimana kondisi keuanganku bulan ini?',
                    'Apa pengeluaran terbesarku?',
                ],
            ];
        }

        // Contextual intelligent financial advice fallback for general user questions
        return [
            'text' => "Terima kasih atas pertanyaannya: *\"{$prompt}\"*.\n\n"
                ."Berdasarkan analisis portofolio keuangan Anda bulan **{$context['month']}**:\n"
                ."• **Pemasukan:** {$incomeFmt}\n"
                ."• **Pengeluaran:** {$expenseFmt}\n"
                ."• **Arus Kas Bersih:** {$netFmt}\n"
                ."• **Cadangan Runway:** {$context['runway_months']} bulan\n\n"
                ."💡 **Saran Finansial FINRA:**\n"
                .'Untuk setiap keputusan alokasi atau skenario perandaian baru, prioritaskan menjaga arus kas tetap surplus dan cadangan dana darurat minimal 3-6 bulan pengeluaran. Anda juga dapat menjelajahi menu **Rekomendasi Investasi** dan **Target Finansial (Goals)** untuk memetakan pertumbuhan jangka panjang.',
            'suggestions' => [
                'Bagaimana kondisi keuanganku bulan ini?',
                'Rekomendasi investasi apa yang cocok untuk saya?',
                'Berapa proyeksi tabunganku 3 bulan lagi?',
            ],
        ];
    }
}
