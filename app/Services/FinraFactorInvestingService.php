<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserFactorProfile;

class FinraFactorInvestingService
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService,
        protected FinraForecastService $forecastService,
    ) {}

    /**
     * Get definitions of the 5 factors in Eugene Fama & Kenneth French (2015) model.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getFactorDefinitions(): array
    {
        return [
            'MKT' => [
                'name' => 'Market Risk Premium (Rm - Rf)',
                'acronym' => 'MKT',
                'title' => 'Sensitivitas Pasar (Market Beta)',
                'description' => 'Premi imbal hasil atas kesediaan mengambil risiko fluktuasi pasar saham dibandingkan aset bebas risiko (SBN/BI-Rate).',
                'practical_meaning' => 'Tingkat kepekaan portofolio terhadap naik-turunnya IHSG secara menyeluruh.',
                'color' => '#3b82f6',
                'badge' => 'blue',
                'icon' => 'fa-chart-line',
            ],
            'SMB' => [
                'name' => 'Size (Small Minus Big)',
                'acronym' => 'SMB',
                'title' => 'Premi Ukuran Kapitalisasi (Size Factor)',
                'description' => 'Kecenderungan empiris bahwa emiten berkapitalisasi kecil/menengah (Small-Cap) memberi premi return jangka panjang lebih tinggi dibanding emiten raksasa (Mega-Cap).',
                'practical_meaning' => 'Porsi saham lapis 2 bertumbuh (mid/small-cap) vs saham konglomerat raksasa (bluechip).',
                'color' => '#8b5cf6',
                'badge' => 'purple',
                'icon' => 'fa-seedling',
            ],
            'HML' => [
                'name' => 'Value (High Minus Low Book-to-Market)',
                'acronym' => 'HML',
                'title' => 'Premi Valuasi Saham Murah (Value Factor)',
                'description' => 'Saham dengan rasio Price-to-Book (PBV) rendah dan dividen yield tinggi cenderung mengungguli saham bervaluasi mahal (growth/hype).',
                'practical_meaning' => 'Saham murah berfondasi riil & pembagi dividen rutin (Value Stocks) vs saham teknologi/hype.',
                'color' => '#10b981',
                'badge' => 'emerald',
                'icon' => 'fa-receipt',
            ],
            'RMW' => [
                'name' => 'Profitability (Robust Minus Weak Operating Profit)',
                'acronym' => 'RMW',
                'title' => 'Kualitas Profitabilitas (Quality Factor)',
                'description' => 'Perusahaan dengan margin laba operasi tebal dan Return on Equity (ROE) stabil secara konsisten menghasilkan abnormal return di pasar.',
                'practical_meaning' => 'Mesin pencetak laba kokoh dan berkesinambungan (High Margin & ROE).',
                'color' => '#f59e0b',
                'badge' => 'amber',
                'icon' => 'fa-gem',
            ],
            'CMA' => [
                'name' => 'Investment Style (Conservative Minus Aggressive Capex)',
                'acronym' => 'CMA',
                'title' => 'Kedisiplinan Alokasi Modal (Investment Factor)',
                'description' => 'Perusahaan yang berhati-hati dalam belanja modal (Capex terukur & utang rendah) berkinerja lebih tahan banting dibanding perusahaan yang agresif berutang demi ekspansi masif.',
                'practical_meaning' => 'Manajemen keuangan prudent, utang terkendali (DER rendah), dan cash flow sehat.',
                'color' => '#06b6d4',
                'badge' => 'cyan',
                'icon' => 'fa-scale-balanced',
            ],
        ];
    }

    /**
     * Get pre-configured Fama-French Factor Archetypes.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getArchetypes(): array
    {
        return [
            'defensive_quality' => [
                'key' => 'defensive_quality',
                'name' => 'Defensive Quality Compounder',
                'tagline' => 'Proteksi Modal Maksimal & Profitabilitas Tangguh',
                'description' => 'Cocok bagi investor dengan runway sedang atau yang menghindari fluktuasi tajam. Menitikberatkan pada kualitas laba emiten (RMW+) dan disiplin utang (CMA+).',
                'ideal_for' => 'Pemula, horizon 1-3 tahun, atau yang memprioritaskan rasa tenang.',
                'expected_cagr' => '9.5% - 11.5%',
                'factors' => [
                    'MKT' => 0.65, // Low market sensitivity
                    'SMB' => 0.15, // Mostly large cap
                    'HML' => 0.40, // Balanced value
                    'RMW' => 0.90, // Very high quality
                    'CMA' => 0.85, // Very conservative capital allocation
                ],
                'radar_scores' => [65, 15, 40, 90, 85], // MKT, SMB, HML, RMW, CMA (0-100 scale)
                'allocations' => [
                    ['category' => 'Obligasi Negara (SBN) & RDPU', 'percentage' => 40, 'note' => 'Bebas risiko & likuiditas', 'color' => '#3b82f6', 'icon' => 'fa-landmark'],
                    ['category' => 'Saham Quality Moat (BBCA, ICBP)', 'percentage' => 40, 'note' => 'High ROE, profit tangguh', 'color' => '#10b981', 'icon' => 'fa-gem'],
                    ['category' => 'Emas Murni Lindung Nilai', 'percentage' => 15, 'note' => 'Hedge inflasi', 'color' => '#f59e0b', 'icon' => 'fa-coins'],
                    ['category' => 'Kas Operasional Likuid', 'percentage' => 5, 'note' => 'Standby oportunistis', 'color' => '#06b6d4', 'icon' => 'fa-vault'],
                ],
            ],
            'balanced_compounder' => [
                'key' => 'balanced_compounder',
                'name' => 'Smart Beta Factor Balanced',
                'tagline' => 'Kombinasi Sempurna Value, Quality & Market Alpha',
                'description' => 'Portofolio all-weather teruji yang memanen premi Value (HML+) dan Profitability (RMW+) dengan beta pasar terkontrol.',
                'ideal_for' => 'Horizon 3-5 tahun, menginginkan return di atas deposito & inflasi secara konsisten.',
                'expected_cagr' => '12.0% - 14.5%',
                'factors' => [
                    'MKT' => 0.95,
                    'SMB' => 0.35,
                    'HML' => 0.70,
                    'RMW' => 0.75,
                    'CMA' => 0.60,
                ],
                'radar_scores' => [95, 35, 70, 75, 60],
                'allocations' => [
                    ['category' => 'Saham High Dividend & Value (IDX HighDiv20)', 'percentage' => 35, 'note' => 'HML Factor: PBV wajar + dividen', 'color' => '#10b981', 'icon' => 'fa-receipt'],
                    ['category' => 'Saham Core Quality (IDX30 / LQ45)', 'percentage' => 30, 'note' => 'RMW Factor: Laba prima', 'color' => '#8b5cf6', 'icon' => 'fa-chart-pie'],
                    ['category' => 'Obligasi SBN / Sukuk Ritel', 'percentage' => 25, 'note' => 'Kupon rutin bulanan', 'color' => '#3b82f6', 'icon' => 'fa-landmark'],
                    ['category' => 'Emas / Reksa Dana Pasar Uang', 'percentage' => 10, 'note' => 'Stabilisator portofolio', 'color' => '#f59e0b', 'icon' => 'fa-vault'],
                ],
            ],
            'deep_value_cashflow' => [
                'key' => 'deep_value_cashflow',
                'name' => 'Fama Value & High Yield Hunter',
                'tagline' => 'Eksploitasi HML Factor (Saham Murah Cash Rich)',
                'description' => 'Fokus memanen Value Premium Fama-French. Memilih saham-saham undervalue (PBV & PER rendah) dengan dividend yield di atas bunga acuan.',
                'ideal_for' => 'Investor pencari passive cashflow rutin & margin of safety tinggi.',
                'expected_cagr' => '13.5% - 16.0%',
                'factors' => [
                    'MKT' => 0.90,
                    'SMB' => 0.45,
                    'HML' => 0.95, // Maximum value tilt
                    'RMW' => 0.60,
                    'CMA' => 0.70,
                ],
                'radar_scores' => [90, 45, 95, 60, 70],
                'allocations' => [
                    ['category' => 'Saham Undervalued & Dividen Jumbo', 'percentage' => 50, 'note' => 'Saham komoditas/perbankan valuasi murah', 'color' => '#10b981', 'icon' => 'fa-sack-dollar'],
                    ['category' => 'Saham Mid-Cap Turnaround (SMB Tilt)', 'percentage' => 25, 'note' => 'Katalis re-rating valuasi', 'color' => '#8b5cf6', 'icon' => 'fa-seedling'],
                    ['category' => 'Obligasi Kupon Tinggi (FR / PBS)', 'percentage' => 15, 'note' => 'Kupon pasti per 6 bulan', 'color' => '#3b82f6', 'icon' => 'fa-landmark'],
                    ['category' => 'Kas Cadangan Serok Bawah', 'percentage' => 10, 'note' => 'Peluru saat pasar koreksi', 'color' => '#06b6d4', 'icon' => 'fa-vault'],
                ],
            ],
            'small_cap_alpha' => [
                'key' => 'small_cap_alpha',
                'name' => 'Small-Cap & Growth Alpha Seeker',
                'tagline' => 'Mengejar Return Eksponensial Melalui Premi SMB & Market Beta',
                'description' => 'Mengalokasikan porsi signifikan pada perusahaan skala menengah-kecil yang lincah ekspansi dengan profitabilitas positif untuk mendulang multi-bagger.',
                'ideal_for' => 'Investor muda dengan runway panjang (>6 bulan) & horizon >5 tahun.',
                'expected_cagr' => '15.0% - 20.0%',
                'factors' => [
                    'MKT' => 1.25, // High beta
                    'SMB' => 0.90, // Maximum small cap exposure
                    'HML' => 0.30,
                    'RMW' => 0.65,
                    'CMA' => 0.35, // More aggressive growth investments
                ],
                'radar_scores' => [100, 90, 30, 65, 35],
                'allocations' => [
                    ['category' => 'Saham Small-Mid Cap Liquid (IDX SMC)', 'percentage' => 50, 'note' => 'SMB Premium: Potensi multi-bagger', 'color' => '#8b5cf6', 'icon' => 'fa-rocket'],
                    ['category' => 'Saham Growth Leader (IDX Sector Tech/Consumer)', 'percentage' => 30, 'note' => 'Pertumbuhan revenue 15%+/th', 'color' => '#ec4899', 'icon' => 'fa-bolt'],
                    ['category' => 'Reksa Dana Saham Aktif Terpilih', 'percentage' => 15, 'note' => 'Pengelolaan manajer investasi profesional', 'color' => '#3b82f6', 'icon' => 'fa-chart-simple'],
                    ['category' => 'Dana Taktis / RDPU', 'percentage' => 5, 'note' => 'Likuiditas fleksibel', 'color' => '#10b981', 'icon' => 'fa-vault'],
                ],
            ],
        ];
    }

    /**
     * Diagnose and synthesize an optimal Fama-French Factor Profile based on user real financial metrics.
     *
     * @param  array<string, mixed>  $customAnswers
     * @return array<string, mixed>
     */
    public function evaluateUserFactorProfile(?User $user, array $customAnswers = []): array
    {
        $summary = $this->analyticsService->getMonthlySummary(null, $user);
        $forecast = $this->forecastService->getProjections(3, 0.0, $user);
        $runwayMonths = (float) ($forecast['baseline']['runway_months'] ?? 3.0);
        $savingsRate = (float) ($summary['savings_rate'] ?? 20.0);
        $monthlyIncome = (float) ($summary['income'] ?? 0);
        $monthlyExpense = (float) ($summary['expense'] ?? 0);
        $surplus = max(0, $monthlyIncome - $monthlyExpense);

        // Calculate financial capacity factor score (0-100)
        // High runway + high savings rate = High risk capacity for Size (SMB) & Beta (MKT)
        $capacityScore = 40;
        if ($runwayMonths >= 6.0) {
            $capacityScore += 25;
        } elseif ($runwayMonths >= 3.0) {
            $capacityScore += 10;
        }

        if ($savingsRate >= 35.0) {
            $capacityScore += 25;
        } elseif ($savingsRate >= 20.0) {
            $capacityScore += 15;
        }

        // Add custom quiz weight if answered
        $quizHorizon = isset($customAnswers['horizon']) ? (int) $customAnswers['horizon'] : 5;
        $quizPreference = $customAnswers['preference'] ?? 'balanced'; // 'quality', 'balanced', 'value', 'growth'

        if ($quizHorizon >= 5) {
            $capacityScore += 10;
        } elseif ($quizHorizon <= 2) {
            $capacityScore -= 15;
        }

        $capacityScore = max(10, min(100, $capacityScore));

        // Determine Archetype
        $archetypes = $this->getArchetypes();
        $savedProfile = $user ? UserFactorProfile::where('user_id', $user->id)->first() : null;
        $explicitArchetype = $customAnswers['archetype_key']
            ?? $customAnswers['preference']
            ?? ($savedProfile ? $savedProfile->archetype_key : null);

        if ($explicitArchetype && isset($archetypes[$explicitArchetype])) {
            $selectedKey = $explicitArchetype;
        } elseif ($quizPreference === 'growth' && $capacityScore >= 65) {
            $selectedKey = 'small_cap_alpha';
        } elseif ($quizPreference === 'value') {
            $selectedKey = 'deep_value_cashflow';
        } elseif ($quizPreference === 'quality' || $capacityScore < 45 || $runwayMonths < 3.0) {
            $selectedKey = 'defensive_quality';
        } else {
            $selectedKey = 'balanced_compounder';
        }

        $archetype = $archetypes[$selectedKey];

        // Recommended Monthly DCA
        $recommendedMonthlyDca = $surplus > 0
            ? max(500000, round($surplus * 0.70))
            : ($monthlyIncome > 0 ? round($monthlyIncome * 0.20) : 1500000);

        // Compute tailored 5-factor coefficients (Betas)
        $famaFactors = [
            'beta_market' => $archetype['factors']['MKT'],
            'weight_smb' => $archetype['factors']['SMB'],
            'weight_hml' => $archetype['factors']['HML'],
            'weight_rmw' => $archetype['factors']['RMW'],
            'weight_cma' => $archetype['factors']['CMA'],
        ];

        // Format allocations with rupiah amounts
        $dcaAllocations = [];
        foreach ($archetype['allocations'] as $item) {
            $amount = round(($recommendedMonthlyDca * $item['percentage']) / 100);
            $dcaAllocations[] = array_merge($item, [
                'monthly_amount' => $amount,
                'monthly_amount_fmt' => 'Rp '.number_format($amount, 0, ',', '.'),
            ]);
        }

        return [
            'archetype_key' => $selectedKey,
            'archetype' => $archetype,
            'all_archetypes' => $archetypes,
            'factor_definitions' => $this->getFactorDefinitions(),
            'financial_context' => [
                'runway_months' => $runwayMonths,
                'savings_rate' => $savingsRate,
                'monthly_income' => $monthlyIncome,
                'monthly_expense' => $monthlyExpense,
                'monthly_surplus' => $surplus,
                'capacity_score' => $capacityScore,
                'recommended_monthly_dca' => $recommendedMonthlyDca,
                'recommended_monthly_dca_fmt' => 'Rp '.number_format($recommendedMonthlyDca, 0, ',', '.'),
            ],
            'fama_factors' => $famaFactors,
            'radar_data' => [
                'labels' => ['Market (Beta)', 'Size (SMB)', 'Value (HML)', 'Quality (RMW)', 'Investment (CMA)'],
                'scores' => $archetype['radar_scores'],
            ],
            'dca_allocations' => $dcaAllocations,
        ];
    }

    /**
     * Save or update user factor profile in database.
     */
    public function saveUserProfile(User $user, string $archetypeKey, array $answers = []): UserFactorProfile
    {
        $archetypes = $this->getArchetypes();
        $archetype = $archetypes[$archetypeKey] ?? $archetypes['balanced_compounder'];

        return UserFactorProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'archetype_key' => $archetypeKey,
                'archetype_name' => $archetype['name'],
                'horizon_years' => (int) ($answers['horizon'] ?? 5),
                'risk_tolerance_score' => (int) ($answers['risk_score'] ?? 60),
                'beta_market' => $archetype['factors']['MKT'],
                'weight_smb' => $archetype['factors']['SMB'],
                'weight_hml' => $archetype['factors']['HML'],
                'weight_rmw' => $archetype['factors']['RMW'],
                'weight_cma' => $archetype['factors']['CMA'],
                'allocation_breakdown' => $archetype['allocations'],
                'answers' => $answers,
            ]
        );
    }
}
