import { spawnSync } from 'node:child_process';
import { copyFileSync, mkdtempSync, mkdirSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { parseEnv } from 'node:util';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const cli = join(root, '.deploy/bot-hosting-cli/node_modules/bot-hosting/dist/index.js');
const bot = join(root, 'whatsapp-bot');
const folder = mkdtempSync(join(tmpdir(), 'kantin-nav-'));

function run(args, input) {
  const result = spawnSync(process.execPath, [cli, ...args], {
    cwd: folder,
    encoding: 'utf8',
    stdio: input === undefined ? ['inherit', 'pipe', 'pipe'] : ['pipe', 'pipe', 'pipe'],
    input,
    env: { ...process.env, NO_COLOR: '1' },
  });
  if (result.status !== 0) {
    if (input !== undefined) throw new Error('Gagal menyimpan ' + args[2] + '. Cek izin Environment pada kunci CLI.');
    throw new Error(result.stderr?.trim() || 'Gagal menjalankan Bot-Hosting CLI.');
  }
  return result.stdout.trim();
}

function setup() {
  const config = parseEnv(readFileSync(join(root, '.env'), 'utf8'));
  const token = config.WHATSAPP_WEBHOOK_TOKEN;
  const number = config.WHATSAPP_OWNER_NUMBER;
  if (!/^62\d{8,13}$/.test(number) || !token || token.length < 32 || /[\r\n]/.test(token)) {
    throw new Error('Cek nomor dan token WhatsApp di .env kasir.');
  }

  // Stage only the deployable code. The local session and .env stay on this PC.
  mkdirSync(join(folder, 'src'));
  for (const file of ['package.json', 'package-lock.json', 'index.js', 'src/index.js']) {
    copyFileSync(join(bot, file), join(folder, file));
  }

  const list = run(['ls']);
  if (!list || list === 'No deployments.') {
    throw new Error('Buat deployment Node.js Free bernama kantin-nav-wa di dashboard dulu.');
  }
  const matches = list.split(/\r?\n/).filter(line => /^kantin-nav-wa\s/i.test(line));
  if (matches.length === 1) {
    const id = matches[0].trim().split(/\s+/).at(-1);
    if (!/^[a-z0-9_-]+$/i.test(id)) throw new Error('ID deployment tidak valid.');
    console.log(run(['link', id]));
  } else {
    console.log('Pilih nomor deployment khusus Kantin Nav. Kode bot akan dikirim ke sana.');
    const link = spawnSync(process.execPath, [cli, 'link'], { cwd: folder, stdio: 'inherit' });
    if (link.status !== 0) throw new Error('Deployment belum dipilih.');
  }

  console.log('Menyinkronkan kode bot di hosting...');
  console.log(run(['deploy', '--no-restart']));
  // Pass private values through stdin so they stay out of the command line.
  run(['env', 'add', 'OWNER_WHATSAPP_NUMBER', '--secret'], number + '\n');
  run(['env', 'add', 'WEBHOOK_SECRET', '--secret'], token + '\n');
  run(['env', 'add', 'HOST'], '0.0.0.0\n');
  console.log('Pengaturan tersimpan. Menjalankan bot...');
  console.log(run(['restart']));
  console.log('Buka Console untuk memindai QR WhatsApp. Jika diminta Entry file, isi src/index.js.');
  console.log('Di Domains, pilih Activate domains lalu Copy canonical URL.');
  console.log(run(['open']));
}

try {
  setup();
} catch (error) {
  console.error(error.message);
  process.exitCode = 1;
}
