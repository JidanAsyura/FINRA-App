<?php

namespace App\Services;

class FinraInvestmentService
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService
    ) {}

    /**
     * Get predefined risk profiles and recommended allocations.
     *
     * @return array<string, mixed>
     */
    public function getRiskProfiles(): array
    {
        return [
            'konservatif' => [
                'name' => 'Konservatif',
                'title' => 'Prioritas Keamanan Modal & Likuiditas',
                'description' => 'Cocok untuk pemula atau horizon pendek (1-2 tahun) yang memprioritaskan proteksi nilai modal utama dan stabilitas.',
                'expected_return_min' => 5.5,
                'expected_return_max' => 7.5,
                'default_return' => 6.5,
                'risk_level' => 'Rendah',
                'horizon' => '1 - 2 Tahun',
                'badge_color' => 'emerald',
                'allocations' => [
                    ['category' => 'Pasar Uang & Deposito', 'percentage' => 55, 'color' => '#10b981', 'icon' => 'fa-vault'],
                    ['category' => 'Obligasi Negara (SBN)', 'percentage' => 35, 'color' => '#3b82f6', 'icon' => 'fa-landmark'],
                    ['category' => 'Emas Logam Mulia', 'percentage' => 10, 'color' => '#f59e0b', 'icon' => 'fa-coins'],
                ],
            ],
            'moderat' => [
                'name' => 'Moderat',
                'title' => 'Pertumbuhan Seimbang & Terukur',
                'description' => 'Mencari pertumbuhan modal jangka menengah (3-5 tahun) dengan toleransi fluktuasi pasar yang wajar demi hasil di atas inflasi.',
                'expected_return_min' => 8.0,
                'expected_return_max' => 11.5,
                'default_return' => 9.5,
                'risk_level' => 'Menengah',
                'horizon' => '3 - 5 Tahun',
                'badge_color' => 'blue',
                'allocations' => [
                    ['category' => 'Obligasi & SBN', 'percentage' => 35, 'color' => '#3b82f6', 'icon' => 'fa-landmark'],
                    ['category' => 'Saham Bluechip & Indeks', 'percentage' => 35, 'color' => '#8b5cf6', 'icon' => 'fa-arrow-trend-up'],
                    ['category' => 'Pasar Uang (Kas)', 'percentage' => 20, 'color' => '#10b981', 'icon' => 'fa-vault'],
                    ['category' => 'Emas Logam Mulia', 'percentage' => 10, 'color' => '#f59e0b', 'icon' => 'fa-coins'],
                ],
            ],
            'agresif' => [
                'name' => 'Agresif',
                'title' => 'Maksimalisasi Capital Gain & Bunga Berbunga',
                'description' => 'Berorientasi jangka panjang (>5 tahun) untuk mengejar pertumbuhan aset eksponensial dan siap menghadapi volatilitas pasar.',
                'expected_return_min' => 12.0,
                'expected_return_max' => 17.0,
                'default_return' => 14.0,
                'risk_level' => 'Tinggi',
                'horizon' => '5+ Tahun',
                'badge_color' => 'purple',
                'allocations' => [
                    ['category' => 'Saham & ETF Pertumbuhan', 'percentage' => 60, 'color' => '#8b5cf6', 'icon' => 'fa-arrow-trend-up'],
                    ['category' => 'Obligasi & SBN', 'percentage' => 20, 'color' => '#3b82f6', 'icon' => 'fa-landmark'],
                    ['category' => 'Emas Logam Mulia', 'percentage' => 10, 'color' => '#f59e0b', 'icon' => 'fa-coins'],
                    ['category' => 'Pasar Uang / Kas Siap Pakai', 'percentage' => 10, 'color' => '#10b981', 'icon' => 'fa-vault'],
                ],
            ],
        ];
    }

    /**
     * Get curated OJK-regulated Indonesian investment instruments.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCuratedInstruments(): array
    {
        return [
            [
                'name' => 'Surat Berharga Negara (SBN / ORI / Sukuk)',
                'type' => 'Obligasi Pemerintah',
                'risk' => 'Sangat Rendah (Bebas Risiko Gagal Bayar)',
                'risk_badge' => 'emerald',
                'expected_yield' => '6.3% - 6.8% / tahun',
                'tax' => 'Pajak Kupon hanya 10% (lebih rendah dari deposito 20%)',
                'liquidity' => 'Kupon cair tiap bulan ke rekening, tradable di secondary market',
                'min_investment' => 'Rp 1.000.000',
                'recommended_platforms' => 'Bibit, Bareksa, BCA myBCA, Mandiri Livin',
                'icon' => 'fa-landmark',
            ],
            [
                'name' => 'Reksa Dana Pasar Uang (RDPU)',
                'type' => 'Pasar Uang & Deposito Berjangka',
                'risk' => 'Rendah (Ideal untuk Dana Darurat)',
                'risk_badge' => 'emerald',
                'expected_yield' => '4.8% - 5.8% / tahun',
                'tax' => '0% (Bukan objek pajak)',
                'liquidity' => 'Sangat Tinggi (Pencairan T+0 s.d T+1)',
                'min_investment' => 'Rp 10.000 - Rp 100.000',
                'recommended_platforms' => 'Sucorinvest Money Market, Batavia Dana Kas, Mandiri Investasi',
                'icon' => 'fa-vault',
            ],
            [
                'name' => 'Reksa Dana Pendapatan Tetap (RDPT)',
                'type' => 'Obligasi Negara & Korporasi',
                'risk' => 'Rendah - Menengah',
                'risk_badge' => 'blue',
                'expected_yield' => '6.5% - 8.5% / tahun',
                'tax' => '0% (Bukan objek pajak)',
                'liquidity' => 'Tinggi (Pencairan T+2)',
                'min_investment' => 'Rp 100.000',
                'recommended_platforms' => 'Manulife Obligasi Unggulan, Danamas Stabil, Trimegah',
                'icon' => 'fa-file-invoice-dollar',
            ],
            [
                'name' => 'Saham Indeks (IDX30 / LQ45) & Bluechip',
                'type' => 'Ekuitas / Saham Terpilih',
                'risk' => 'Tinggi (Potensi Pertumbuhan Eksponensial)',
                'risk_badge' => 'purple',
                'expected_yield' => '11.0% - 16.0% / tahun (Historis CAGR)',
                'tax' => 'Pajak Final 0.1% transaksi penjualan, Dividen 0% jika diinvestasikan kembali',
                'liquidity' => 'Tinggi (Pencairan T+2 bursa buka)',
                'min_investment' => '1 Lot (100 lembar)',
                'recommended_platforms' => 'Stockbit, Mirae Asset, Indo Premier (IPOT), Ajaib',
                'icon' => 'fa-chart-pie',
            ],
            [
                'name' => 'Emas Fisik & Tabungan Emas Digital',
                'type' => 'Komoditas Lindung Nilai (Hedge)',
                'risk' => 'Rendah - Menengah (Safe Haven)',
                'risk_badge' => 'amber',
                'expected_yield' => '7.0% - 10.0% / tahun (Melawan Inflasi)',
                'tax' => 'PPh 22 saat beli/jual sesuai ketentuan',
                'liquidity' => 'Mudah dicairkan ke rupiah',
                'min_investment' => 'Mulai Rp 10.000 (0.01 gram)',
                'recommended_platforms' => 'Antam Logam Mulia, Pegadaian Digital, Pluang, Tokopedia Emas',
                'icon' => 'fa-coins',
            ],
            [
                'name' => 'Deposito Bank Digital Berbunga Tinggi',
                'type' => 'Simpanan Perbankan Terdaftar OJK & LPS',
                'risk' => 'Sangat Rendah (Dijamin LPS hingga Rp 2 Miliar)',
                'risk_badge' => 'emerald',
                'expected_yield' => '5.0% - 6.5% / tahun',
                'tax' => 'Pajak Bunga 20%',
                'liquidity' => 'Kunci 1, 3, 6, atau 12 bulan',
                'min_investment' => 'Mulai Rp 1.000.000',
                'recommended_platforms' => 'Seabank, Neobank, Bank Jago, Krom Bank',
                'icon' => 'fa-piggy-bank',
            ],
        ];
    }

    /**
     * Calculate compound interest growth projection for interactive simulation.
     *
     * @return array<string, mixed>
     */
    public function calculateCompoundInterest(
        float $initialAmount = 10000000,
        float $monthlyContribution = 2000000,
        float $annualRatePercent = 10.0,
        int $years = 10
    ): array {
        $monthlyRate = ($annualRatePercent / 100) / 12;
        $totalMonths = $years * 12;

        $balance = $initialAmount;
        $totalInvested = $initialAmount;

        $yearlyLabels = [];
        $yearlyBalance = [];
        $yearlyInvested = [];
        $yearlyInterestEarned = [];

        // Record initial year 0
        $yearlyLabels[] = 'Awal';
        $yearlyBalance[] = round($balance);
        $yearlyInvested[] = round($totalInvested);
        $yearlyInterestEarned[] = 0;

        for ($y = 1; $y <= $years; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                $balance = ($balance * (1 + $monthlyRate)) + $monthlyContribution;
                $totalInvested += $monthlyContribution;
            }

            $yearlyLabels[] = 'Thn '.$y;
            $yearlyBalance[] = round($balance);
            $yearlyInvested[] = round($totalInvested);
            $yearlyInterestEarned[] = round(max(0, $balance - $totalInvested));
        }

        $totalProfit = max(0, $balance - $totalInvested);
        $profitMultiple = $totalInvested > 0 ? round($balance / $totalInvested, 2) : 1;

        return [
            'initial_amount' => $initialAmount,
            'monthly_contribution' => $monthlyContribution,
            'annual_rate' => $annualRatePercent,
            'years' => $years,
            'final_balance' => round($balance),
            'total_invested' => round($totalInvested),
            'total_profit' => round($totalProfit),
            'profit_multiple' => $profitMultiple,
            'chart_data' => [
                'labels' => $yearlyLabels,
                'balance' => $yearlyBalance,
                'invested' => $yearlyInvested,
                'profit' => $yearlyInterestEarned,
            ],
        ];
    }

    /**
     * Generate smart personalized investment plan based on user financial surplus.
     *
     * @return array<string, mixed>
     */
    public function generatePersonalizedPlan(string $selectedProfile = 'moderat'): array
    {
        $profiles = $this->getRiskProfiles();
        $profile = $profiles[$selectedProfile] ?? $profiles['moderat'];

        $summary = $this->analyticsService->getMonthlySummary();
        $monthlyIncome = (float) ($summary['income'] ?? 0);
        $monthlyExpense = (float) ($summary['expense'] ?? 0);
        $surplus = max(0, $monthlyIncome - $monthlyExpense);

        // Recommended monthly investment capacity:
        // If user has surplus, recommend 60% of surplus or 20% of income (50/30/20 rule)
        $recommendedMonthlyDca = $surplus > 0
            ? max(500000, round($surplus * 0.70))
            : ($monthlyIncome > 0 ? round($monthlyIncome * 0.20) : 1500000);

        // Break down recommended monthly DCA per asset allocation
        $dcaBreakdown = [];
        foreach ($profile['allocations'] as $alloc) {
            $amount = round(($recommendedMonthlyDca * $alloc['percentage']) / 100);
            $dcaBreakdown[] = array_merge($alloc, [
                'monthly_amount' => $amount,
            ]);
        }

        // 10-year projection with this DCA
        $projection10Years = $this->calculateCompoundInterest(
            initialAmount: max(0, (float) ($summary['net_balance'] ?? 0)),
            monthlyContribution: $recommendedMonthlyDca,
            annualRatePercent: $profile['default_return'],
            years: 10
        );

        return [
            'profile_key' => $selectedProfile,
            'profile' => $profile,
            'all_profiles' => $profiles,
            'monthly_income' => $monthlyIncome,
            'monthly_expense' => $monthlyExpense,
            'monthly_surplus' => $surplus,
            'recommended_monthly_dca' => $recommendedMonthlyDca,
            'dca_breakdown' => $dcaBreakdown,
            'projection' => $projection10Years,
            'instruments' => $this->getCuratedInstruments(),
        ];
    }
}
