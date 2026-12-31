import 'dotenv/config';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import express from 'express';
import pino from 'pino';
import qrcode from 'qrcode-terminal';
import makeWASocket, { DisconnectReason, fetchLatestWaWebVersion, useMultiFileAuthState } from '@whiskeysockets/baileys';

const root = path.dirname(fileURLToPath(import.meta.url));
const sessionDir = path.resolve(root, '..', process.env.AUTH_SESSION_DIR || './auth_session');
const storeDir = path.resolve(root, '..', process.env.DELIVERY_STORE_DIR || './data');
const deliveryFile = path.join(storeDir, 'deliveries.json');
const host = process.env.HOST || '127.0.0.1';
const port = Number(process.env.PORT || process.env.SERVER_PORT || 3001);
const ownerNumber = (process.env.OWNER_WHATSAPP_NUMBER || '').replace(/\D/g, '');
const secret = process.env.WEBHOOK_SECRET || '';
if (host !== '127.0.0.1' && (!ownerNumber || secret.length < 32 || secret === 'isi-secret-panjang-yang-sama-dengan-laravel')) {
  throw new Error('Isi nomor pemilik dan token webhook pribadi minimal 32 karakter sebelum membuka akses jaringan.');
}
const logger = pino({ level: process.env.LOG_LEVEL || 'warn' });
let socket = null;
let connected = false;
let stopping = false;
let reconnectTimer = null;
let reconnectAttempts = 0;
let webVersion;

function readDeliveries() {
  try { return new Set(JSON.parse(fs.readFileSync(deliveryFile, 'utf8'))); } catch { return new Set(); }
}
const deliveries = readDeliveries();
const inFlight = new Set();
function persistDeliveries() {
  fs.mkdirSync(storeDir, { recursive: true });
  fs.writeFileSync(deliveryFile + '.tmp', JSON.stringify([...deliveries].slice(-5000)));
  fs.renameSync(deliveryFile + '.tmp', deliveryFile);
}
function normalizeJid(number) { return `${number.replace(/\D/g, '')}@s.whatsapp.net`; }
function authorized(request) { return secret.length > 0 && request.get('authorization') === `Bearer ${secret}`; }
function formatPayload(payload) {
  if (typeof payload.message === 'string' && payload.message.trim()) return payload.message.trim();
  if (!payload.invoice_number || !payload.buyer_name || !Array.isArray(payload.items)) return null;
  const lines = payload.items.map((item, index) => `${index + 1}. ${item.product_name}\n   ${item.quantity} x Rp${Number(item.sell_price || 0).toLocaleString('id-ID')} = Rp${Number(item.subtotal || 0).toLocaleString('id-ID')}\n   Sisa stok: ${item.remaining_stock} pcs`).join('\n\n');
  return `🛒 *KANTIN NAV*\n━━━━━━━━━━━━━━━━━━\n\n*TRANSAKSI BARU*\n\nInvoice: ${payload.invoice_number}\nTanggal: ${payload.transaction_date || '-'}\n\n*Informasi Pembeli*\nNama: ${payload.buyer_name}\nKamar: ${payload.room_number || '-'}\n\n*Detail Pesanan*\n\n${lines}\n\n━━━━━━━━━━━━━━━━━━\n\nTotal Belanja : Rp${Number(payload.total_amount || 0).toLocaleString('id-ID')}\nDibayarkan    : Rp${Number(payload.paid_amount || 0).toLocaleString('id-ID')}\nKembalian     : Rp${Number(payload.change_amount || 0).toLocaleString('id-ID')}\n\n━━━━━━━━━━━━━━━━━━`;
}

function retryConnection(code) {
  if (stopping || reconnectTimer) return;
  if (code === 405) webVersion = undefined;
  const delay = Math.min(30, 2 ** Math.min(reconnectAttempts++, 5));
  console.warn(`Koneksi WhatsApp gagal (${code ?? 'tanpa kode'}). Mencoba lagi dalam ${delay} detik.`);
  reconnectTimer = setTimeout(() => {
    reconnectTimer = null;
    connectWhatsApp().catch(handleStartError);
  }, delay * 1000);
}

function handleStartError(error) {
  retryConnection(error.code ?? error.name);
}

async function connectWhatsApp() {
  if (stopping) return;
  if (!webVersion) {
    console.log('Memeriksa versi WhatsApp Web…');
    const { version, isLatest } = await fetchLatestWaWebVersion({ signal: AbortSignal.timeout(8000) });
    if (isLatest) webVersion = version;
    else console.warn('Versi WhatsApp Web belum tersedia. Mencoba versi bawaan.');
  }
  const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
  if (stopping) return;
  console.log('Menghubungkan ke WhatsApp…');
  socket = makeWASocket({
    auth: state,
    markOnlineOnConnect: false,
    syncFullHistory: false,
    ...(webVersion ? { version: webVersion } : {}),
    logger: pino({ level: 'silent' }),
    browser: ['Kantin Nav', 'Chrome', '1.0.0'],
  });
  socket.ev.on('creds.update', saveCreds);
  socket.ev.on('connection.update', ({ connection, lastDisconnect, qr }) => {
    if (qr) { console.log('\nScan QR WhatsApp ini dari perangkat pemilik:\n'); qrcode.generate(qr, { small: true }); }
    if (connection === 'open') { connected = true; reconnectAttempts = 0; console.log('WhatsApp bot terhubung.'); }
    if (connection === 'close') {
      connected = false; socket = null;
      const code = lastDisconnect?.error?.output?.statusCode;
      if (code === DisconnectReason.loggedOut) { console.error('Session logout. Hapus auth_session lalu pairing ulang.'); return; }
      retryConnection(code);
    }
  });
}

const app = express();
app.disable('x-powered-by');
app.use(express.json({ limit: '32kb' }));
app.get('/health', (_request, response) => response.json({ status: 'ok', whatsapp_connected: connected }));
app.post('/send-wa', async (request, response) => {
  if (!authorized(request)) return response.status(401).json({ error: 'Unauthorized' });
  if (!ownerNumber) return response.status(503).json({ error: 'OWNER_WHATSAPP_NUMBER belum dikonfigurasi.' });
  const payload = request.body || {};
  if (payload.to && String(payload.to) !== ownerNumber) return response.status(422).json({ error: 'Nomor tujuan berbeda dari konfigurasi bot.' });
  const deliveryKey = String(payload.delivery_key || payload.dedupe_key || '').trim();
  const message = formatPayload(payload);
  if (!deliveryKey || !message || message.length > 12000) return response.status(422).json({ error: 'Payload notifikasi tidak valid.' });
  if (deliveries.has(deliveryKey)) return response.json({ status: 'already_sent', delivery_key: deliveryKey });
  if (!connected || !socket) return response.status(503).json({ error: 'WhatsApp belum terhubung.' });
  if (inFlight.has(deliveryKey)) return response.status(409).json({ error: 'Pesan sedang dikirim.' });
  inFlight.add(deliveryKey);
  try {
    const result = await socket.sendMessage(normalizeJid(ownerNumber), { text: message });
    if (!result?.key?.id) throw new Error('Missing message ID');
    deliveries.add(deliveryKey);
    try { persistDeliveries(); } catch { logger.error('Gagal menyimpan riwayat pengiriman ke disk.'); }
    return response.json({ status: 'sent', delivery_key: deliveryKey });
  } catch (error) {
    const reason = String(error.message || 'Unknown').split('\n')[0]
      .replace(/[\w.+:/=-]+@[\w.]+|\d{6,}|[\w+/=-]{20,}/g, '[disamarkan]').slice(0, 120);
    logger.error({ reason, code: error.output?.statusCode }, 'Pengiriman WhatsApp gagal');
    return response.status(502).json({ error: 'Pengiriman ke WhatsApp gagal. Periksa terminal bot.' });
  } finally {
    inFlight.delete(deliveryKey);
  }
});
export const server = app.listen(port, host, () => {
  console.log(`WhatsApp webhook aktif di http://${host}:${port}`);
  connectWhatsApp().catch(handleStartError);
});
server.on('error', error => {
  console.error(error.code === 'EADDRINUSE'
    ? `Port ${port} masih dipakai. Hentikan bot lama dengan Ctrl+C di terminalnya lalu jalankan lagi.`
    : `Webhook gagal dimulai (${error.code}).`);
  process.exitCode = 1;
});
async function shutdown(signal) { stopping = true; if (reconnectTimer) clearTimeout(reconnectTimer); try { socket?.end(undefined); } finally { server.close(() => { console.log(`Bot berhenti (${signal}).`); process.exit(0); }); } }
process.once('SIGINT', () => shutdown('SIGINT')); process.once('SIGTERM', () => shutdown('SIGTERM'));
