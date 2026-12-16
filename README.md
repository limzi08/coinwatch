<img width="959" height="476" alt="image" src="https://github.com/user-attachments/assets/26e39ba1-f265-40c6-b678-114a75d76076" /># CoinWatch

Dashboard pelacak harga aset kripto dalam IDR dan USD, lengkap dengan grafik harga dan watchlist pribadi. Dibangun dengan Laravel 11 dan Vue.js (Inertia) sebagai proyek portofolio untuk menunjukkan integrasi API pihak ketiga: **caching, scheduler, penanganan error, dan pengamanan API key**.

<img width="959" height="476" alt="image" src="https://github.com/user-attachments/assets/4fa5a1cd-d079-471d-a598-2a1742cc5174" />


## Demo

- **Akun demo:**
  - Email: `demo@coinwatch.test`
  - Password: `password`

> Jika demo berjalan di hosting gratis, server bisa tertidur saat sepi dan butuh sekitar satu menit untuk bangun pada kunjungan pertama.

## Kenapa Arsitekturnya Seperti Ini?

Paket gratis CoinGecko punya kuota panggilan bulanan yang terbatas. Jika setiap pengunjung memicu panggilan ke CoinGecko, kuota akan cepat habis, dan API key bisa bocor jika dipanggil dari browser. Karena itu, Laravel bertindak sebagai **perantara dengan cache**:

```mermaid
flowchart LR
    A[Browser - Vue] --> B[API Laravel]
    B --> C[(Cache)]
    C -. data kedaluwarsa .-> D[CoinGecko API]
    E[Scheduler - tiap 15 menit] --> D
    D --> C
```

- **API key hanya di server** (`.env`), tidak pernah dikirim ke browser.
- **Scheduler** menjalankan perintah `coins:refresh` setiap 15 menit untuk mengambil 100 koin teratas (USD dan IDR) dan menyimpannya di cache.
- **Pengunjung selalu dilayani dari cache**, sehingga traffic tidak memengaruhi kuota CoinGecko.
- **Fallback:** jika CoinGecko gagal atau terkena rate limit, aplikasi menampilkan salinan data terakhir beserta label "terakhir diperbarui", bukan halaman error.
- **Throttle:** API milikku dibatasi 60 request per menit per pengguna/IP.
- **Service class:** seluruh panggilan CoinGecko dibungkus di `CoinGeckoService`, sehingga mudah diuji dan diganti.

## Fitur

- Daftar 100 koin teratas: logo, harga, perubahan 24 jam, market cap, dan sparkline 7 hari
- Pencarian koin dan pagination
- Toggle mata uang IDR dan USD
- Halaman detail koin dengan grafik harga (1D, 7D, 30D, 1Y) memakai Chart.js
- Register, login, dan watchlist pribadi (tambah dan hapus koin favorit)
- Loading skeleton, pesan error yang ramah, dan label "terakhir diperbarui"
- Tampilan responsif di HP
- Atribusi CoinGecko dan disclaimer bukan saran investasi
- Feature test dengan `Http::fake` (tanpa memanggil API sungguhan)

## Tech Stack

| Bagian | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.2+ |
| Frontend | Vue 3, Inertia.js, Tailwind CSS, Chart.js |
| Autentikasi | Laravel Breeze, Laravel Sanctum (cookie session) |
| Database | MySQL |
| Cache | Laravel Cache (driver database) |
| Sumber data | CoinGecko API (paket Demo) |
| Testing | PHPUnit, `Http::fake` |

## Endpoint API

| Method | Endpoint | Fungsi | Auth |
| --- | --- | --- | --- |
| GET | `/api/coins` | Daftar koin (`page`, `q`, `currency`), dari cache | Tidak |
| GET | `/api/coins/{id}` | Detail satu koin | Tidak |
| GET | `/api/coins/{id}/chart` | Data grafik (`days`: 1, 7, 30, 365; `currency`) | Tidak |
| GET | `/api/watchlist` | Watchlist milik user | Ya |
| POST | `/api/watchlist` | Tambah koin ke watchlist | Ya |
| DELETE | `/api/watchlist/{coin}` | Hapus koin dari watchlist | Ya |

## Struktur Database

- `users`: id, name, email, password, timestamps
- `watchlists`: id, user_id, coin_id, created_at (unique: `user_id` + `coin_id`)
- `price_snapshots`: id, coin_id, price_usd, price_idr, market_cap, change_24h, captured_at (index: `coin_id` + `captured_at`)

`coin_id` memakai ID dari CoinGecko (misalnya `bitcoin`), jadi tidak diperlukan tabel koin penuh.

## Menjalankan di Lokal

### Prasyarat

PHP 8.2+, Composer, Node.js 18+, MySQL, dan Git.

### Mendapatkan API key CoinGecko

1. Daftar paket **Demo** (gratis) di situs CoinGecko.
2. Buat API key di dashboard developer, lalu salin.

### Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/limzi08/coinwatch.git
cd coinwatch

# 2. Install dependensi
composer install
npm install

# 3. Salin file environment dan buat app key
cp .env.example .env
php artisan key:generate
```

Buat database kosong bernama `coinwatch`, lalu sesuaikan `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=coinwatch
DB_USERNAME=root
DB_PASSWORD=

COINGECKO_API_KEY=isi_api_key_kamu
COINGECKO_BASE_URL=https://api.coingecko.com/api/v3
```

Lanjutkan:

```bash
# 4. Buat tabel dan isi data demo
php artisan migrate --seed

# 5. Isi cache data koin untuk pertama kali
php artisan coins:refresh
```

### Menjalankan aplikasi

Buka tiga terminal:

```bash
php artisan serve          # backend
npm run dev                # frontend
php artisan schedule:work  # refresh data otomatis tiap 15 menit (opsional)
```

Buka `http://127.0.0.1:8000` dan login dengan akun demo di atas. Gunakan `localhost:8000` atau `127.0.0.1:8000`, bukan domain lain, agar watchlist (Sanctum) berfungsi.

## Menjalankan Test

```bash
php artisan test
```

Test mencakup: daftar koin dilayani dari cache tanpa panggilan API baru, fallback ke salinan lama saat CoinGecko gagal (429), watchlist butuh login, user hanya dapat mengubah watchlist miliknya, dan validasi `coin_id`.

## Deploy

Di server, scheduler tidak berjalan sendiri. Beberapa hal yang perlu diperhatikan:

- Tambahkan cron: `* * * * * cd /path/ke/coinwatch && php artisan schedule:run >> /dev/null 2>&1`
- Di platform tanpa cron, jalankan proses terpisah dengan `php artisan schedule:work`.
- Jalankan `php artisan coins:refresh` sekali setelah deploy agar cache terisi.
- Set `SANCTUM_STATEFUL_DOMAINS` sesuai domain produksi (tanpa `https://`).
- Jangan commit `.env`. Hanya `.env.example` (tanpa nilai asli) yang masuk repositori.

## Struktur Penting

```
app/
├── Console/Commands/RefreshCoins.php      # perintah coins:refresh
├── Http/
│   ├── Controllers/Api/                   # CoinController, WatchlistController
│   ├── Requests/StoreWatchlistRequest.php
│   └── Resources/                         # CoinResource, CoinDetailResource
├── Models/                                # User, Watchlist, PriceSnapshot
└── Services/
    ├── CoinGeckoService.php               # pemanggil CoinGecko API
    └── CoinDataService.php                # cache, TTL, dan fallback
routes/api.php
routes/console.php                         # jadwal scheduler
resources/js/Pages/                        # Coins/Index, Coins/Show, Watchlist
tests/Feature/CoinApiTest.php
```

## Konsep yang Dipraktikkan

HTTP Client Laravel, cache dan TTL, scheduler dan Artisan command, service class, API Resource, middleware throttle, pengamanan secret di `.env`, autentikasi Sanctum, penanganan error dengan fallback, dan pengujian dengan `Http::fake`.

## Atribusi dan Disclaimer

Data harga oleh [CoinGecko](https://www.coingecko.com). Aplikasi ini dibuat untuk tujuan belajar dan portofolio, hanya menampilkan informasi, dan **bukan saran investasi atau keuangan**.

## Kontak

**Alim Afandi** · [LinkedIn](https://www.linkedin.com/in/alim-afandi-2a54ab371/)) · [GitHub](https://github.com/limzi08)
