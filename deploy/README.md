# Kantin Nav di Oracle Cloud

Targetnya satu VM baru khusus Kantin Nav, dengan Ubuntu 24.04 ARM, 1 OCPU, RAM 6 GB, boot volume 50 GB, dan IPv4 publik. Jangan gunakan skrip instalasi awal pada server yang sudah berisi situs atau database. Laravel, MySQL dan bot berada di satu VM. Tidak ada kebutuhan Vercel atau domain berbayar.

## Akun dan biaya

1. Pemilik membuat akun di [Oracle Cloud Free Tier](https://www.oracle.com/cloud/free/), menyelesaikan verifikasi pribadi, lalu masuk ke Console. Jangan membagikan kata sandi, OTP, informasi kartu atau kunci privat.
2. Tetap pada akun gratis. Gunakan home region dan pastikan sisa [kuota Always Free](https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm) mencukupi. Jangan lanjut bila biaya muncul, bila resource hanya ditanggung kredit uji coba, atau jika kapasitas habis. Kuota dan ketersediaan bergantung pada akun. VM yang jarang dipakai bisa diambil kembali Oracle.
3. Sediakan pasangan kunci SSH untuk komputer pengelola. Simpan kunci privat di profil pengguna di luar repositori dan folder Laragon. Gunakan hanya file publik berakhiran .pub sebagai input Oracle.

## Membuat VM

Konfigurasi Terraform tersedia di `deploy/oracle/main.tf`. Gunakan Oracle Resource Manager dengan ZIP yang berisi main.tf di tingkat teratas, atau Terraform di Cloud Shell dengan sesi OCI milik pemilik. Pilih tenancy, compartment dan region asal akun. Isi `ssh_public_key` dengan isi file publik dan `ssh_ipv4` dengan IP publik jaringan pengelola saat ini. Indeks availability domain dimulai dari 0.

Tinjau Plan dan kuota sebelum Apply. Template membuat jaringan tersendiri dan hanya mengizinkan TCP 80/443 untuk publik, TCP 22 untuk satu IP pengelola, dan ICMP untuk penentuan ukuran paket. Jangan membuka port MySQL 3306 atau WhatsApp 3001. Perbarui `ssh_ipv4` lewat Plan dan Apply bila IP pengelola berubah. Simpan state dengan aman. Jangan menjalankan Apply berulang menggunakan state baru.

## Rilis dari Windows

Jalankan dari folder proyek setelah instalasi dependensi. Perintah ini membangun aset dan menyalin hanya berkas yang diizinkan ke `.deploy/kantin-nav.tar.gz`. Data penjualan, kredensial, dan sesi bot tidak termasuk.

```powershell
npm.cmd run release
$ip = Read-Host 'IPv4 publik VPS dari output Terraform'
$keyPath = Read-Host 'Lokasi lokal kunci privat SSH'
ssh.exe -i $keyPath "ubuntu@$ip" 'mkdir -p -m 700 ~/kantin-install'
scp.exe -i $keyPath .deploy/kantin-nav.tar.gz .deploy/kantin-nav.tar.gz.sha256 "ubuntu@${ip}:kantin-install/"
ssh.exe -t -i $keyPath "ubuntu@$ip" 'cd ~/kantin-install && sha256sum -c kantin-nav.tar.gz.sha256 && tar -xzf kantin-nav.tar.gz && sudo bash deploy/install.sh'
```

Cocokkan sidik jari SSH dengan VM yang benar. Masukkan IPv4 publik, nomor tujuan WhatsApp berawalan 62, dan email untuk sertifikat. Tinjau ketentuan Let's Encrypt saat diminta. Instalasi memakai repositori PHP Ondřej Surý, NodeSource 22 dan Certbot dari Snap. HTTPS menggunakan [sertifikat IP berumur pendek](https://letsencrypt.org/2026/03/11/shorter-certs-certbot) yang diperpanjang Certbot. IP harus tetap sama. Jika berubah, konfigurasi Nginx, APP_URL dan sertifikat juga harus diperbarui.

## Pindah dari Laragon

Sebelum aktivasi, tentukan waktu untuk menutup kasir lokal sementara. Buat cadangan MySQL, simpan dengan aman dan gunakan SSH untuk transfer. Untuk mempertahankan stok dan riwayat, ekspor hanya data tabel categories, products, transactions, transaction_items dan whatsapp_notifications dari kantin_nav dengan mysqldump --single-transaction --no-create-info --skip-triggers --set-gtid-purged=OFF --no-tablespaces. Gunakan --result-file di Windows agar encoding tetap sesuai. Impor satu kali ke tabel kosong dengan mysql di VM. Salin juga gambar di storage/app/public/products jika ada. Pastikan www-data dapat membaca dan menulis foto.

Jangan menyalin tabel sesi, token, kredensial, file .env lokal atau auth_session. Cocokkan jumlah baris, stok, omzet dan laba. Tinjau antrean gagal atau tertunda sebelum menyalakan scheduler agar notifikasi lama tidak terkirim tanpa sengaja. Jangan gunakan dua kasir produksi yang menulis ke database berbeda.

## Aktivasi

Jalankan di SSH interaktif milik pemilik agar kata sandi dan QR tidak masuk log. Aktivasi membuat akun admin baru ketika tabel users masih kosong. Jika katalog belum dimigrasi, skrip berhenti kecuali pemilik memilih stok contoh secara eksplisit.

```bash
cd /srv/kantin-nav
sudo bash deploy/activate.sh
```

Pindai QR dari menu Perangkat tertaut. Setelah muncul konfirmasi terhubung, tekan Ctrl+C sekali dan ulangi perintah aktivasi. Bot berjalan melalui systemd dan scheduler aktif tiap menit. Retry Laravel dijadwalkan setiap lima menit. Matikan proses bot dan scheduler Laragon saat beralih ke produksi.

```bash
sudo systemctl is-active kantin-wa.service kantin-scheduler.timer nginx php8.4-fpm mysql
curl -fsS http://127.0.0.1:3001/health
sudo /snap/bin/certbot renew --dry-run
```

Periksa halaman pembeli, /admin/login dan /up melalui HTTPS dari luar jaringan laptop. Uji transaksi nyata hanya jika pemilik mengizinkannya. Jadwalkan cadangan di luar VM. Pertahankan instalasi lokal sebagai cadangan hingga hasil verifikasi sesuai.
