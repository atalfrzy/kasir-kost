# Kantin Nav

Panduan [pemasangan di Oracle Cloud Always Free](deploy/README.md) mencakup pembuatan server, pemindahan data, HTTPS, dan aktivasi WhatsApp.

Aplikasi kantin mandiri untuk penghuni kost: self-checkout tanpa login di halaman pembeli dan dashboard pengelolaan untuk pemilik kost.

## Stack

- Laravel 12 + Blade + Bootstrap 5 + Bootstrap Icons + Vanilla JavaScript.
- MySQL untuk Laragon, SQLite sebagai fallback/testing.
- `maatwebsite/excel` untuk export XLSX multi-worksheet.
- Bot WhatsApp lokal di `whatsapp-bot/` menggunakan Express + Baileys.

## Menjalankan di Laragon

1. Letakkan folder ini sebagai `C:\laragon\www\kantin-nav` atau gunakan virtual host `kantin-nav.test` yang menunjuk ke folder project ini.
2. Buat database MySQL bernama `kantin_nav` dari HeidiSQL/phpMyAdmin.
3. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY` dengan `php artisan key:generate`. Set `DB_CONNECTION=mysql`, `DB_DATABASE=kantin_nav`, dan kredensial MySQL Laragon.
4. Jalankan:

```powershell
composer install
npm install
npm run build
php artisan storage:link
php artisan migrate --seed
```

5. Akses pembeli di `http://kantin-nav.test` dan admin di `http://kantin-nav.test/admin/login`.

Seeder membuat akun admin dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD`. Ganti password tersebut sebelum dipakai di jaringan lokal.

Jika tidak memakai MySQL, set `DB_CONNECTION=sqlite` dan pastikan `database/database.sqlite` ada, lalu jalankan migration + seed.

## WhatsApp bot

Gunakan Node.js 22.15 atau lebih baru. Untuk instalasi pertama, jalankan dari folder proyek dan pertahankan konfigurasi yang sudah ada.

```powershell
Set-Location whatsapp-bot
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
npm.cmd ci
```

Samakan `WEBHOOK_SECRET` dengan `WHATSAPP_WEBHOOK_TOKEN` Laravel. Samakan `OWNER_WHATSAPP_NUMBER` dengan `WHATSAPP_OWNER_NUMBER` Laravel dalam format internasional tanpa tanda tambah, misalnya awalan 62. Jika mengubah konfigurasi, jalankan `php artisan config:clear` dari folder proyek dan mulai ulang bot.

Jalankan `npm.cmd start` dari folder `whatsapp-bot`. Pindai QR di terminal melalui menu Perangkat tertaut di WhatsApp saat pertama kali menyambungkan akun. Sesi disimpan di `auth_session/`. Cukup jalankan satu proses bot dan biarkan terminal tetap terbuka. Jika akun yang terhubung juga menjadi penerima, periksa chat dengan diri sendiri.

Bot hanya menerima koneksi lokal.

- `GET http://127.0.0.1:3001/health`
- `POST http://127.0.0.1:3001/send-wa` dengan header `Authorization: Bearer <WEBHOOK_SECRET>`.

Baileys merupakan integrasi WhatsApp tidak resmi. Kompatibilitas dan ketentuan layanan WhatsApp dapat berubah; gunakan untuk kebutuhan internal dan jangan mengekspos session atau secret.

## Scheduler retry WhatsApp

Laravel menyimpan notifikasi yang gagal dan command retry tersedia:

```powershell
php artisan whatsapp:retry
php artisan schedule:work
```

Jalankan `php artisan schedule:work` di terminal terpisah untuk mencoba ulang setiap lima menit sampai batas `WHATSAPP_MAX_RETRIES`. Perintah `php artisan whatsapp:retry` menjalankan satu putaran secara manual. Di menu WhatsApp admin, tombol **Kirim ulang** berlaku untuk satu notifikasi nomor aktif. Riwayat nomor lama tetap tersimpan dan tidak ikut dikirim. Status **Terkirim** berarti bot telah menerima ID pesan WhatsApp atau mengenali invoice yang sudah dikirim. Status ini tidak memastikan penerima telah membaca pesan.

## Pengujian

```powershell
php -d extension=zip vendor/bin/phpunit
npm.cmd --prefix whatsapp-bot test
```

Test mencakup validasi pembayaran, stok atomik/tidak negatif, snapshot modal dan laba, idempotency, autentikasi admin, serta response export XLSX. Pada PHP Laragon, aktifkan `extension=zip` di `php.ini` agar Excel dapat membuat file `.xlsx`:

```ini
extension=zip
```

Setelah mengubah `php.ini`, restart Apache/Laragon.

## Smartphone di Wi-Fi lokal

Jalankan Apache melalui Laragon, pastikan Windows Firewall mengizinkan port Apache, lalu akses alamat IP laptop dari smartphone (contoh `http://192.168.1.20/kantin-nav/public`). Jangan expose port bot WhatsApp ke jaringan; bot tetap localhost.
