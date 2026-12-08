import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, realpathSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import net from 'node:net';
import { randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { setTimeout as delay } from 'node:timers/promises';

const php = process.env.LAPAKBAE_PHP || 'php';
const fixtureRoot = realpathSync(tmpdir());
const fixture = mkdtempSync(path.join(fixtureRoot, 'lapakbae-http-'));
const password = randomBytes(16).toString('hex');
const env = { ...process.env, LAPAKBAE_DATABASE: path.join(fixture, 'flow.sqlite'), LAPAKBAE_SEED_PASSWORD: password };
let server;
let stderr = '';

async function loopbackPort() {
  const reservation = net.createServer();
  await new Promise((resolve, reject) => {
    reservation.once('error', reject);
    reservation.listen(0, '127.0.0.1', resolve);
  });
  const { port } = reservation.address();
  await new Promise(resolve => reservation.close(resolve));
  return port;
}

function client(origin) {
  let cookie = '';
  let csrf = '';
  return {
    async get(route) {
      const response = await fetch(origin + route, { redirect: 'manual', headers: { Cookie: cookie } });
      for (const value of response.headers.getSetCookie()) {
        if (value.startsWith('lapakbae_session=')) cookie = value.split(';')[0];
      }
      const body = await response.text();
      csrf = body.match(/name="csrf-token" content="([a-f0-9]{64})"/)?.[1] || csrf;
      assert.doesNotMatch(body, /Fatal error|Warning:|Uncaught .*Exception/);
      return { status: response.status, body, next: response.headers.get('location') };
    },
    async post(route, data, withToken = true) {
      const params = new URLSearchParams({ ...data, ...(withToken ? { csrf_token: csrf } : {}) });
      const response = await fetch(origin + route, {
        method: 'POST', headers: { Cookie: cookie, Accept: 'application/json' }, body: params,
      });
      for (const value of response.headers.getSetCookie()) {
        if (value.startsWith('lapakbae_session=')) cookie = value.split(';')[0];
      }
      assert.equal(response.status, 200);
      const result = await response.json();
      assert.match(result.location, /^\/app\/views\//);
      return result.location;
    },
  };
}

try {
  execFileSync(php, ['bin/lapakbae.php', 'seed-local'], { env, stdio: 'pipe' });
  const port = await loopbackPort();
  const origin = 'http://127.0.0.1:' + port;
  server = spawn(php, ['-S', '127.0.0.1:' + port, '-t', 'public', 'public/router.php'], { env, windowsHide: true, stdio: ['ignore', 'ignore', 'pipe'] });
  server.stderr.on('data', data => { stderr += data; });
  server.on('error', error => { stderr += String(error); });

  const guest = client(origin);
  let home;
  for (let i = 0; i < 50; i++) {
    try { home = await guest.get('/'); break; } catch (error) {
      if (!(error instanceof TypeError)) throw error;
      await delay(100);
    }
  }
  assert.equal(home?.status, 200);
  assert.match(home.body, /Jasa dekat\./);
  const catalog = await guest.get('/app/views/layanan/index.php?q=bersih');
  assert.equal(catalog.status, 200);
  assert.match(catalog.body, /Bersih rumah menyeluruh/);
  assert.equal((await guest.get('/storage/lapakbae.sqlite')).status, 404);
  assert.equal((await guest.get('/app/views/admin/booking.php')).status, 303);

  const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta', dateStyle: 'short' }).format(new Date());
  const nextDay = new Date(today + 'T00:00:00Z');
  nextDay.setUTCDate(nextDay.getUTCDate() + 1);
  if (nextDay.getUTCDay() === 0) nextDay.setUTCDate(nextDay.getUTCDate() + 1);
  const date = nextDay.toISOString().slice(0, 10);
  const quote = '/api/slots?service_id=1&date=' + date;
  const available = JSON.parse((await guest.get(quote)).body).slots.find(slot => slot.available);
  assert.ok(available);
  const time = available.time;
  const base = '/app/views';
  const login = base + '/auth/login.php';
  const resume = '?redirect=booking&service_id=1&tanggal_booking=' + date + '&jam_mulai=' + encodeURIComponent(time);
  const buyer = client(origin);
  const guestDetail = await buyer.get(base + '/layanan/detail.php?id=1&tanggal_booking=' + date);
  assert.match(guestDetail.body, /Masuk untuk lanjut/);
  await buyer.get(login + resume);
  const checkout = await buyer.post(login + resume, { email: 'pembeli@lapakbae.test', password, role: 'admin' });
  assert.match(checkout, /\/pembeli\/booking\.php\?service_id=1/);
  const form = await buyer.get(checkout);
  assert.match(form.body, /Siapa yang bisa dihubungi/);
  assert.match(form.body, /Bayar tunai langsung ke penyedia setelah jasa selesai/);
  assert.equal((await buyer.get(base + '/admin/booking.php')).status, 403);

  const input = {
    service_id: '1', tanggal_booking: date, jam_mulai: time,
    nama_pemesan: 'Pelanggan HTTP', no_telepon: '081234567890',
    alamat_layanan: 'Purwokerto Utara', catatan: 'Pemeriksaan integrasi.',
    request_key: randomBytes(16).toString('hex'), harga_booking: '1',
  };
  const order = await buyer.post(checkout, input);
  assert.match(order, /detail_booking\.php\?id=\d+$/);
  assert.equal(await buyer.post(checkout, input), order);
  const initial = await buyer.get(order);
  assert.match(initial.body, /Menunggu konfirmasi/);
  assert.match(initial.body, /Rp150\.000/);
  const busy = JSON.parse((await guest.get(quote)).body).slots.find(slot => slot.time === time);
  assert.equal(busy.available, false);
  assert.equal(await buyer.post(checkout, { ...input, request_key: randomBytes(16).toString('hex') }), checkout);

  const id = new URL(origin + order).searchParams.get('id');
  const outsider = client(origin);
  const register = base + '/auth/register.php';
  await outsider.get(register);
  const outsiderDashboard = await outsider.post(register, {
    nama: 'Pelanggan Kedua', email: 'kedua@lapakbae.test', password,
    no_telepon: '081234567899', alamat: 'Purwokerto Selatan', role: 'pembeli',
  });
  assert.match((await outsider.get(outsiderDashboard)).body, /Pelanggan Kedua/);
  assert.equal((await outsider.get(order)).status, 404);

  const owner = client(origin);
  await owner.get(login);
  const ownerHome = await owner.post(login, { email: 'resik@lapakbae.test', password });
  assert.match((await owner.get(ownerHome)).body, /Resik Apik/);
  const ownerDetail = base + '/pemilik_toko/detail_booking.php?id=' + id;
  assert.match((await owner.get(ownerDetail)).body, /Pelanggan HTTP/);
  assert.equal(await owner.post('/actions/booking-status', { id, status: 'selesai', return_to: ownerDetail }, false), ownerDetail);
  assert.match((await owner.get(ownerDetail)).body, /Sesi formulir berubah/);
  for (const status of ['dikonfirmasi', 'sedang_dikerjakan', 'selesai']) {
    assert.equal(await owner.post('/actions/booking-status', { id, status, return_to: ownerDetail }), ownerDetail);
    const current = await owner.get(ownerDetail);
    assert.ok(current.body.includes('data-status="' + status + '"'), 'Status tersimpan: ' + status);
  }
  assert.equal(await buyer.post(order, { booking_id: id, rating: '5', komentar: 'Pekerjaan rapi.' }), order);
  assert.match((await buyer.get(order)).body, /Ulasan sudah dikirim/);
  assert.match((await guest.get(base + '/layanan/detail.php?id=1')).body, /Pekerjaan rapi\./);
  await buyer.post(order, { booking_id: id, rating: '2', komentar: 'Ulasan kedua.' });
  assert.doesNotMatch((await guest.get(base + '/layanan/detail.php?id=1')).body, /Ulasan kedua/);

  const admin = client(origin);
  await admin.get(login);
  await admin.post(login, { email: 'admin@lapakbae.test', password });
  const adminOrders = await admin.get(base + '/admin/booking.php');
  assert.equal(adminOrders.status, 200);
  assert.match(adminOrders.body, /Pemesanan jasa/);
  assert.match(adminOrders.body, /Pelanggan HTTP/);
  assert.match(adminOrders.body, /Selesai/);
  for (const page of ['dashboard', 'profil_toko', 'layanan', 'jadwal', 'ulasan', 'riwayat', 'tambah_layanan', 'edit_layanan?id=1']) {
    const route = base + '/pemilik_toko/' + page.replace(/([^?]+)/, '$1.php');
    assert.equal((await owner.get(route)).status, 200, route);
  }
  for (const page of ['dashboard', 'pengguna', 'toko', 'kategori', 'layanan', 'ulasan', 'laporan', 'edit?type=layanan&id=1']) {
    const route = base + '/admin/' + page.replace(/([^?]+)/, '$1.php');
    assert.equal((await admin.get(route)).status, 200, route);
  }
  console.log('PASS HTTP: katalog, daftar, login, akses per peran, CSRF, benturan slot, alur penyedia, ulasan tunggal, panel admin');
} catch (error) {
  console.error(error);
  console.error(stderr.split('\n').slice(-24).join('\n'));
  process.exitCode = 1;
} finally {
  if (server && server.exitCode === null) {
    server.kill();
    await Promise.race([once(server, 'exit'), delay(2000)]);
  }
  const resolvedFixture = realpathSync(fixture);
  if (path.dirname(resolvedFixture) === fixtureRoot && path.basename(resolvedFixture).startsWith('lapakbae-http-')) {
    rmSync(resolvedFixture, { recursive: true, force: true });
  }
}
