import { test } from 'node:test';
import assert from 'node:assert/strict';
import { registerHooks } from 'node:module';
import { randomUUID } from 'node:crypto';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { once } from 'node:events';
import { setImmediate } from 'node:timers/promises';

test('Webhook mengunci invoice yang sama dan hanya mengirim ke pemilik', async t => {
  const dir = mkdtempSync(join(tmpdir(), 'kantin-nav-'));
  const token = randomUUID();
  Object.assign(process.env, {
    PORT: '0', AUTH_SESSION_DIR: dir, DELIVERY_STORE_DIR: dir, LOG_LEVEL: 'silent',
    OWNER_WHATSAPP_NUMBER: '628000000001', WEBHOOK_SECRET: token,
  });
  const stub = `
    export const DisconnectReason = {};
    export const fetchLatestWaWebVersion = async () => ({ version:[2,3000,1], isLatest:true });
    export const useMultiFileAuthState = async () => ({});
    export default () => ({
      ev: { on(event, cb) { if(event === 'connection.update') cb({connection:'open'}); } },
      sendMessage: (...args) => globalThis.mockSend(...args)
    });`;
  const hooks = registerHooks({ resolve(id, context, next) {
    return id === '@whiskeysockets/baileys'
      ? { url: 'data:text/javascript,' + encodeURIComponent(stub), shortCircuit: true }
      : next(id, context);
  } });
  const { server } = await import('../src/index.js');
  t.after(() => {
    server.close();
    hooks.deregister();
    delete globalThis.mockSend;
    rmSync(dir, { recursive: true, force: true });
  });
  if (!server.listening) await once(server, 'listening');
  await setImmediate();
  const url = 'http://127.0.0.1:' + server.address().port;
  const send = (password = token, to = process.env.OWNER_WHATSAPP_NUMBER) => fetch(url + '/send-wa', {
    method: 'POST',
    headers: { Authorization: 'Bearer ' + password, 'Content-Type': 'application/json' },
    body: JSON.stringify({ dedupe_key: 'NAV-TEST', message: 'uji', to }),
  });
  assert.equal((await (await fetch(url + '/health')).json()).whatsapp_connected, true);
  assert.equal((await send('invalid')).status, 401);
  assert.equal((await send(token, '111')).status, 422);
  globalThis.mockSend = async () => { throw new Error('offline'); };
  assert.equal((await send()).status, 502);
  const started = Promise.withResolvers();
  const release = Promise.withResolvers();
  let calls = 0;
  globalThis.mockSend = async jid => {
    calls++;
    started.resolve(jid);
    await release.promise;
    return { key: { id: 'mock-id' } };
  };
  const first = send();
  assert.equal(await started.promise, '628000000001@s.whatsapp.net');
  try { assert.equal((await send()).status, 409); } finally { release.resolve(); }
  assert.equal((await (await first).json()).status, 'sent');
  assert.equal((await (await send()).json()).status, 'already_sent');
  assert.equal(calls, 1);
  assert.deepEqual(JSON.parse(readFileSync(join(dir, 'deliveries.json'), 'utf8')), ['NAV-TEST']);
});
