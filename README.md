# FINRA — Financial Intelligent Assistant for Daily Analytics

Aplikasi web asisten keuangan harian: mencatat transaksi, menyusun budget, memantau anomali pengeluaran, dan memberi rekomendasi alokasi investasi berbasis model multi-faktor Fama-French.

> **Proyek kelompok 2 orang** — dikerjakan berdua, bukan proyek individu.
> Tugas **INFO-3530 Kecerdasan Buatan**, Program Studi Informatika, Universitas Bhayangkara Jakarta Raya.

## 👥 Tim Pengembang (Kelompok 17 — F5A1)

| Nama | NIM | Peran |
|---|---|---|
| **Jidan Asyura Hartana** | `202410715146` | Lead AI & Backend Architecture (50%) |
| **Yusuf Sanjaya** | `202410715162` | System Requirements & Evaluation (50%) |

## ✨ Fitur

- **Autentikasi** — register/login email, plus login Google OAuth.
- **Pencatatan transaksi** — input manual, scan struk (Gemini Vision), dan import otomatis dari email/Gmail.
- **Smart budgeting** — rekomendasi alokasi 50/30/20 dan perbandingan realisasi vs budget.
- **Anomaly detection** — peringatan dini saat pengeluaran menyimpang dari kebiasaan (Z-Score).
- **Financial forecast** — proyeksi arus kas beberapa bulan ke depan.
- **Financial freedom (FIRE)** — kalkulasi target dana pensiun dan waktu pencapaiannya.
- **Rekomendasi investasi** — simulasi portofolio berbasis profil faktor (Fama-French), data pasar, dan refresh harga.
- **Financial goals** — target tabungan dengan progres dan penambahan dana.
- **Laporan** — ringkasan dan statement keuangan yang bisa dicetak.
- **Chatbot keuangan** — tanya jawab berbasis Gemini, dengan fallback ke mesin rule-based lokal bila API key kosong.
- **Recurring income** — pemasukan berulang otomatis lewat scheduler.
- **REST API** — endpoint API dengan Laravel Sanctum untuk klien eksternal.

## 🧱 Stack

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Blade, Tailwind CSS 4, Chart.js, Vite 8 |
| Database | SQLite (default), bisa diganti MySQL/PostgreSQL |
| Auth | Session + Laravel Socialite (Google), Sanctum untuk API |
| AI | Google Gemini API (chatbot & OCR struk) |

## 🚀 Menjalankan Secara Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate

# isi kredensial di .env (lihat bagian Konfigurasi), lalu:
php artisan migrate --seed
npm install
npm run build

php artisan serve
```

Buka `http://localhost:8000`, lalu daftar akun baru lewat halaman `/register`.

### Konfigurasi `.env` opsional

```env
# Chatbot & scan struk (tanpa key ini chatbot memakai mesin lokal)
GEMINI_API_KEY=
GEMINI_MODEL=gemini-flash-latest

# Login & import Gmail
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

### Perintah berguna

```bash
php artisan import:dataset-transactions   # impor dataset transaksi contoh
php artisan finra:process-recurring       # jalankan pemasukan berulang
php artisan schedule:work                 # scheduler lokal
php artisan test                          # jalankan test
```

## 📁 Struktur Penting

```
app/Services/          # logika inti FINRA (analytics, anomaly, budget, forecast,
                       # factor investing, chatbot, OCR struk, parser email)
app/Http/Controllers/  # controller web + Api/
resources/views/       # halaman Blade per fitur
database/migrations/   # skema transaksi, budget, goals, alerts, recurring income, dll.
scripts/               # finra_factor_analysis.py (analisis faktor, PoC)
```

## 🔗 Repositori Terkait

- **[JidanAsyura/FINRA](https://github.com/JidanAsyura/FINRA)** — naskah akademik, proposal, dataset, dan PoC Python. Aplikasi web ini sengaja dipisah ke repo sendiri.

## 📄 Lisensi

MIT.
