<div align="center">
  <img src="public/icons/finwise.svg" alt="finWise" width="112" height="112">

  <h1>finWise</h1>

  <p><strong>Keuangan lebih tertata. Keputusan terasa lebih mudah.</strong></p>
  <p>Aplikasi keuangan pribadi untuk mencatat transaksi, membaca arus uang, dan menjaga target tetap di jalur.</p>

  <p>
    <img alt="PHP 8.3+" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
    <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
    <img alt="Livewire 4" src="https://img.shields.io/badge/Livewire-4-FB70A9?style=for-the-badge&logo=livewire&logoColor=white">
    <img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  </p>

  <p><sub>Bahasa Indonesia · English · 日本語</sub></p>
  <p><a href="#fitur">Fitur</a> · <a href="#mulai">Mulai</a> · <a href="#perintah">Perintah</a> · <a href="#produksi">Produksi</a></p>
</div>

---

## Tentang

finWise menyatukan pencatatan pemasukan, pengeluaran, transfer, anggaran, dan target simpanan. Analisis membantu melihat kebiasaan finansial; mode offline menjaga transaksi baru tetap bisa dicatat saat koneksi terputus.

**Teknologi:** Laravel 13 · PHP 8.3+ · Livewire 4 · Blade · Tailwind CSS 4 · Vite Plus.

## Fitur

| Fitur | Yang bisa dilakukan |
|---|---|
| Halaman landing | Pengunjung dapat masuk dari header dan membuat akun melalui tombol ajakan di halaman. |
| Transaksi | Catat pemasukan, pengeluaran, dan transfer antarakun. Cari serta filter riwayat. |
| Analisis | Lihat tren batang atau garis, maupun komposisi kategori. Pilih jenis grafik di Profil. |
| Rencana keuangan | Kelola anggaran kategori dan pantau target simpanan. |
| Offline | Baca snapshot terakhir dan antrekan transaksi baru untuk sinkronisasi. |
| Chat dan panggilan | Gunakan chat pribadi/grup, foto, stiker, status baca, dan panggilan suara. |
| Sudoku | Mainkan game 9x9 di ruang game terpisah, sorot angka yang sama di papan, ikuti tutorial klik interaktif, pilih tingkat kesulitan, raih skor, dan lihat peringkat kumulatif beserta jumlah permainan selesai. Tidak perlu worker atau WebSocket. |
| Super Mario | Mainkan game dan lihat peringkat skor tertinggi atau kumulatif beserta jumlah permainan. |
| Quiz | Buat dan mainkan kuis pilihan ganda. Impor teks tertanam dari PDF untuk menyusun soal; PDF hasil scan tidak didukung. |
| Personalisasi | Atur tema, aksen, font, ukuran teks, pola, bahasa, grafik, dan suara loader game. Loader selalu tampil saat membuka game. |
| Privasi | Data finansial dibatasi per akun. Foto chat disimpan privat untuk peserta percakapan. |

## Mulai

### Kebutuhan

- PHP **8.3+** dengan ekstensi PDO SQLite, OpenSSL, cURL, mbstring, iconv, dan zlib
- Composer
- Node.js dan npm
- SQLite

### Instalasi lokal

1. Pasang dependensi:

   ```sh
   composer install
   npm install
   ```

2. Siapkan `.env` dan database SQLite. Jika berkas sudah ada, jangan menimpanya.

   **Windows PowerShell**

   ```powershell
   Copy-Item .env.example .env
   New-Item -ItemType File -Path database/database.sqlite
   ```

   **macOS / Linux**

   ```sh
   cp .env.example .env
   touch database/database.sqlite
   ```

3. Siapkan aplikasi:

   ```sh
   php artisan key:generate
   php artisan migrate
   npm run build
   ```

4. Jalankan `composer dev`. Buka alamat lokal yang ditampilkan, lalu buat akun.

Untuk data demo lokal, jalankan `php artisan db:seed`. Akun demo: `test@example.com` / `password`; jangan gunakan kredensial ini di produksi.

## Perintah

| Perintah | Kegunaan |
|---|---|
| `composer dev` | Menjalankan server, queue listener, log viewer, dan Vite Plus. |
| `composer test` | Menjalankan Pint, PHPStan, dan tes aplikasi. |
| `php artisan test` | Menjalankan tes Pest/PHPUnit. |
| `composer lint:check` | Memeriksa format PHP. |
| `composer types:check` | Menjalankan analisis statis PHPStan. |
| `npm run build` | Membangun aset frontend. |

## Produksi

Bangun aset dan jalankan migrasi:

```sh
npm run build
php artisan migrate --force
```

Gunakan HTTPS untuk fitur browser seperti Web Push dan mikrofon. finWise mendukung shared hosting; Sudoku berjalan langsung melalui Laravel dan tidak mensyaratkan queue worker, scheduler, atau WebSocket.

### Web Push

Buat kunci VAPID dengan `php artisan webpush:generate-keys`, lalu simpan `PUSH_VAPID_PUBLIC_KEY`, `PUSH_VAPID_PRIVATE_KEY`, dan `PUSH_VAPID_SUBJECT` di `.env`. Jaga private key tetap rahasia. Di iPhone/iPad, Web Push memerlukan PWA yang dipasang ke Home Screen dan iOS/iPadOS 16.4 atau lebih baru.

### Maintenance

```dotenv
APP_MAINTENANCE=true
APP_MAINTENANCE_MESSAGE=
APP_MAINTENANCE_RETRY=60
```

Atur `APP_MAINTENANCE=false` untuk membuka aplikasi kembali.

## Catatan

- Nominal disimpan sebagai integer Rupiah; tanggal transaksi menggunakan tanggal kalender.
- Snapshot offline memuat maksimal 200 transaksi terbaru. Pastikan antrean tersinkron sebelum menghapus data browser.
- Panggilan suara WebRTC peer-to-peer dapat gagal pada jaringan yang memerlukan TURN.
- Foto profil disimpan sebagai WebP 1024x1024 dengan batas 1,5 MB di `public/profile-photos/`.
- Preferensi tampilan disimpan di browser.
- Quiz mengekstrak teks PDF langsung melalui PHP, tanpa OCR, server terpisah, atau worker hosting. PDF maksimal 15 MB dan 500 halaman; browser membuat PDF pratinjau sementara yang hanya memuat halaman terpilih, lalu menampilkannya melalui PDF viewer bawaan. Maksimal 50 halaman diproses. Unggahan disimpan sementara di `storage/app/private/quiz-imports`, lalu dihapus setelah diproses.

## Struktur

```text
app/                 Logika aplikasi, Livewire, model, dan layanan
routes/              Route web dan perintah Artisan
database/            Migrasi, seeder, dan factory
resources/views/     Tampilan Blade
resources/css/       CSS sumber
resources/js/        JavaScript aplikasi
lang/{id,en,ja}/     Terjemahan UI dan validasi
public/              Aset publik, ikon, PWA, dan mode offline
tests/               Tes Feature dan Unit
```

## Lisensi

Proyek ini menggunakan lisensi MIT.
