# Kantin Nav WhatsApp Bot

Bot ini hanya menjadi delivery layer. Bot tidak membuka database Laravel; Laravel mengirim webhook lokal setelah transaksi tersimpan.

```powershell
cd whatsapp-bot
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
npm.cmd ci
```

Samakan `WEBHOOK_SECRET` dan `OWNER_WHATSAPP_NUMBER` dengan `WHATSAPP_WEBHOOK_TOKEN` dan `WHATSAPP_OWNER_NUMBER` di Laravel. Gunakan nomor berawalan 62 tanpa spasi atau tanda tambah. Jalankan `npm.cmd start` dan pindai QR pada sambungan pertama. Jika nomor tujuan sama dengan akun bot, cek chat dengan diri sendiri. Baileys adalah integrasi WhatsApp tidak resmi. Bot hanya menerima koneksi di `127.0.0.1`.

- `GET /health`
- `POST /send-wa` dengan `Authorization: Bearer WEBHOOK_SECRET`

Session WhatsApp dan delivery store sengaja di-ignore Git karena dapat berisi kredensial dan data pribadi.
