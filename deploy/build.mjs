import fs from 'node:fs';
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { fileURLToPath } from 'node:url';
import assert from 'node:assert/strict';

process.chdir(fileURLToPath(new URL('..', import.meta.url)));
const files = [
  'artisan', 'composer.json', 'composer.lock', 'bootstrap/app.php', 'bootstrap/providers.php',
  'public/index.php', 'public/favicon.ico', 'public/robots.txt',
  'whatsapp-bot/package.json', 'whatsapp-bot/package-lock.json',
  'deploy/install.sh', 'deploy/activate.sh', 'deploy/nginx.conf', 'deploy/wa.service',
  'deploy/scheduler.service', 'deploy/scheduler.timer', 'deploy/create-admin.php',
];
function includeFolder(dir, extensions) {
  assert(fs.lstatSync(dir).isDirectory());
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const name = dir + '/' + entry.name;
    if (entry.isDirectory()) includeFolder(name, extensions);
    else {
      assert(entry.isFile() && extensions.test(name), 'Berkas di luar daftar izin ' + name);
      files.push(name);
    }
  }
}
for (const dir of ['app', 'config', 'database/migrations', 'database/seeders', 'database/factories', 'resources/views', 'routes']) {
  includeFolder(dir, /\.php$/);
}
includeFolder('public/images', /\.(webp|png|jpe?g|svg)$/i);
includeFolder('public/build', /\.(css|js|woff2?|json)$/);
includeFolder('whatsapp-bot/src', /\.js$/);
assert(files.includes('public/build/manifest.json'));
for (const file of files) {
  assert(fs.lstatSync(file).isFile() && !/[\r\n]/.test(file));
  if (file.endsWith('.sh')) assert(!fs.readFileSync(file, 'utf8').includes('\r'), 'Gunakan LF untuk ' + file);
}
fs.mkdirSync('.deploy', { recursive: true, mode: 0o700 });
const archive = '.deploy/kantin-nav.tar.gz';
execFileSync('tar', ['-czf', archive, '-T', '-'], { input: files.join('\n') + '\n' });
const actual = execFileSync('tar', ['-tzf', archive], { encoding: 'utf8' }).trim().split(/\r?\n/);
assert.deepEqual(actual.sort(), files.sort());
const digest = createHash('sha256').update(fs.readFileSync(archive)).digest('hex');
fs.writeFileSync(archive + '.sha256', digest + '  kantin-nav.tar.gz\n');
console.log(archive, files.length, 'berkas, SHA256', digest);
