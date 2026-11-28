<?php

namespace Database\Seeders;

use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class TransactionCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Expense Categories
            [
                'name' => 'Makanan & Minuman',
                'slug' => 'makanan-minuman',
                'type' => 'expense',
                'icon' => 'utensils',
                'color' => '#f59e0b',
                'budget_rule_type' => 'needs',
                'keywords' => 'makan,minum,kopi,cafe,starbucks,gofood,grabfood,shopeefood,warung,resto,mcd,kfc,mie,bakso,snack,restoran',
            ],
            [
                'name' => 'Tempat Tinggal & Utilitas',
                'slug' => 'tempat-tinggal-utilitas',
                'type' => 'expense',
                'icon' => 'home',
                'color' => '#6366f1',
                'budget_rule_type' => 'needs',
                'keywords' => 'listrik,pln,pdam,air,wifi,indihome,sewa,kost,kontrakan,ipl,gas,kebersihan',
            ],
            [
                'name' => 'Transportasi',
                'slug' => 'transportasi',
                'type' => 'expense',
                'icon' => 'car',
                'color' => '#06b6d4',
                'budget_rule_type' => 'needs',
                'keywords' => 'bensin,pertamax,pertalite,solar,gojek,grab,tol,parkir,krl,mrt,ojol,servis,cuci mobil,cuci motor',
            ],
            [
                'name' => 'Kesehatan & Medis',
                'slug' => 'kesehatan',
                'type' => 'expense',
                'icon' => 'heart-pulse',
                'color' => '#ef4444',
                'budget_rule_type' => 'needs',
                'keywords' => 'obat,apotek,dokter,klinik,rumah sakit,vitamin,bpjs,asuransi kesehatan,laboratorium',
            ],
            [
                'name' => 'Belanja & Kebutuhan',
                'slug' => 'belanja-kebutuhan',
                'type' => 'expense',
                'icon' => 'shopping-bag',
                'color' => '#ec4899',
                'budget_rule_type' => 'wants',
                'keywords' => 'shopee,tokopedia,supermarket,alfamart,indomaret,baju,sepatu,skincare,fashion,mall,hypermart',
            ],
            [
                'name' => 'Hiburan & Lifestyle',
                'slug' => 'hiburan-lifestyle',
                'type' => 'expense',
                'icon' => 'film',
                'color' => '#8b5cf6',
                'budget_rule_type' => 'wants',
                'keywords' => 'bioskop,cgv,xxi,netflix,spotify,game,steam,nongkrong,karaoke,hobi,buku,liburan,staycation',
            ],
            [
                'name' => 'Pendidikan & Pengembangan Diri',
                'slug' => 'pendidikan',
                'type' => 'expense',
                'icon' => 'graduation-cap',
                'color' => '#14b8a6',
                'budget_rule_type' => 'needs',
                'keywords' => 'kursus,buku,udemy,seminar,spp,kuliah,webinar,sertifikasi',
            ],
            [
                'name' => 'Investasi & Tabungan Terencana',
                'slug' => 'investasi-tabungan',
                'type' => 'expense',
                'icon' => 'trending-up',
                'color' => '#10b981',
                'budget_rule_type' => 'savings',
                'keywords' => 'bibit,bareksa,ajaib,saham,crypto,deposito,emas,reksadana,rdpu,rdpt',
            ],
            [
                'name' => 'Lain-lain',
                'slug' => 'lain-lain',
                'type' => 'expense',
                'icon' => 'more-horizontal',
                'color' => '#64748b',
                'budget_rule_type' => 'wants',
                'keywords' => 'lain,misc,admin bank,donasi,sedekah,hadiah,pajak',
            ],

            // Income Categories
            [
                'name' => 'Gaji Pokok & Tunjangan',
                'slug' => 'gaji-pokok',
                'type' => 'income',
                'icon' => 'wallet',
                'color' => '#10b981',
                'budget_rule_type' => 'income',
                'keywords' => 'gaji,salary,payroll,upah,tunjangan,thr,bonus',
            ],
            [
                'name' => 'Freelance & Side Project',
                'slug' => 'freelance-proyek',
                'type' => 'income',
                'icon' => 'briefcase',
                'color' => '#3b82f6',
                'budget_rule_type' => 'income',
                'keywords' => 'freelance,proyek,project,klien,side job,konsultasi,jasa',
            ],
            [
                'name' => 'Dividen & Imbal Hasil Investasi',
                'slug' => 'dividen-investasi',
                'type' => 'income',
                'icon' => 'coins',
                'color' => '#8b5cf6',
                'budget_rule_type' => 'income',
                'keywords' => 'dividen,kupon,imbal hasil,profit,capital gain,bunga deposito',
            ],
        ];

        foreach ($categories as $cat) {
            TransactionCategory::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
