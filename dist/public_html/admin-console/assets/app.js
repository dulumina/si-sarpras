(() => {
  'use strict';

  const cfg = window.ACP || {};
  const app = document.getElementById('app');
  let state = null;
  let csrf = '';
  let active = 'dashboard';
  const cache = { commands: null, diagnostics: null, devices: null, audit: null, tables: null };
  let history = [];
  try { history = JSON.parse(localStorage.getItem('acp_history') || '[]'); } catch { history = []; }

  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const b64uToBuf = (s) => {
    const pad = '='.repeat((4 - s.length % 4) % 4);
    const bin = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(bin, (ch) => ch.charCodeAt(0)).buffer;
  };
  const bufToB64u = (b) => {
    if (!b) return null;
    const bytes = new Uint8Array(b);
    let str = '';
    for (const byte of bytes) str += String.fromCharCode(byte);
    return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  };
  const credToJSON = (cred) => {
    const r = cred.response;
    const out = {
      type: cred.type,
      id: bufToB64u(cred.rawId),
      rawId: bufToB64u(cred.rawId),
      response: {
        clientDataJSON: bufToB64u(r.clientDataJSON),
      },
    };
    if (r.attestationObject) out.response.attestationObject = bufToB64u(r.attestationObject);
    if (r.authenticatorData) out.response.authenticatorData = bufToB64u(r.authenticatorData);
    if (r.signature) out.response.signature = bufToB64u(r.signature);
    if (r.userHandle) out.response.userHandle = bufToB64u(r.userHandle);
    return JSON.stringify(out);
  };

  async function api(action, data) {
    const init = data === undefined
      ? { method: 'GET' }
      : { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ ...data, csrf }) };
    const res = await fetch('?a=' + encodeURIComponent(action), init);
    let body;
    try { body = await res.json(); } catch { throw new Error('Respons server tidak valid (' + res.status + ')'); }
    if (!res.ok) throw new Error(body.error || 'Permintaan gagal (' + res.status + ')');
    return body;
  }
  const post = (action, data = {}) => api(action, data);
  const get = (action) => api(action);

  function toast(message, bad) {
    document.querySelectorAll('.toast').forEach((el) => el.remove());
    const el = document.createElement('div');
    el.className = 'toast';
    el.style.borderColor = bad ? 'var(--danger)' : 'var(--ok)';
    el.textContent = message;
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 6000);
  }

  async function assertion(options) {
    if (!navigator.credentials) throw new Error('Browser tidak mendukung WebAuthn.');
    const pub = { ...options };
    pub.challenge = b64uToBuf(pub.challenge);
    if (pub.allowCredentials) pub.allowCredentials = pub.allowCredentials.map((c) => ({ ...c, id: b64uToBuf(c.id) }));
    const cred = await navigator.credentials.get({ publicKey: pub });
    if (!cred) throw new Error('Autentikasi dibatalkan.');
    return credToJSON(cred);
  }

  async function creation(options) {
    const pub = { ...options };
    pub.challenge = b64uToBuf(pub.challenge);
    pub.user = { ...pub.user, id: b64uToBuf(pub.user.id) };
    if (pub.excludeCredentials) pub.excludeCredentials = pub.excludeCredentials.map((c) => ({ ...c, id: b64uToBuf(c.id) }));
    const cred = await navigator.credentials.create({ publicKey: pub });
    if (!cred) throw new Error('Registrasi dibatalkan.');
    return credToJSON(cred);
  }

  async function ensureStepUp() {
    if (state.stepup_valid) return true;
    const { publicKey } = await post('stepup-begin');
    const credential = await assertion(publicKey);
    await post('stepup-finish', { credential });
    state.stepup_valid = true;
    toast('Autentikasi ulang berhasil.');
    return true;
  }

  function authView() {
    return `<main class="auth-card">
      <h1>Artisan Control Panel</h1>
      <p class="muted">Akses hanya dengan passkey perangkat terdaftar. RP ID: <code>${esc(state.rp_id)}</code></p>
      <button id="loginBtn">Masuk dengan Passkey</button>
      ${state.needs_enrollment ? `<hr><h3>Enrolment perangkat pertama</h3>
      <p class="muted">Masukkan kode enrolment sekali pakai dari installer, lalu daftarkan passkey perangkat ini.</p>
      <label>Kode enrolment<input id="enrollCode" autocomplete="off"></label>
      <label>Nama perangkat<input id="deviceName" value="Perangkat utama"></label>
      <button id="enrollBtn" class="btn-ghost btn">Daftarkan Passkey</button>` : ''}
      ${cfg.recovery_only ? `<hr><h3>Mode recovery</h3><p class="muted">WebAuthn belum tersedia. Kode recovery membuka diagnostics hanya-baca.</p>
      <label>Kode recovery<input id="recoveryCode" autocomplete="off"></label>
      <button id="recoveryBtn" class="btn-ghost btn">Buka Diagnostics</button>` : ''}
      <p class="hint">Semua percobaan dicatat. Tidak ada login dengan password atau token URL.</p>
    </main>`;
  }

  function recoveryView() {
    return `<main class="auth-card">
      <h1>Recovery Diagnostics</h1>
      <p class="muted">Panel standalone aktif, tetapi WebAuthn/Library tidak tersedia. Masukkan kode recovery untuk melihat diagnostics.</p>
      <label>Kode recovery<input id="recoveryCode" autocomplete="off"></label>
      <button id="recoveryBtn">Buka Diagnostics</button>
      <p class="hint">Mode ini bersifat hanya-baca dan tidak dapat menjalankan perintah Artisan.</p>
    </main>`;
  }

  const navItems = [
    ['dashboard', 'Dashboard'], ['console', 'Artisan Console'], ['migration', 'Migration'],
    ['database', 'Database'], ['cache', 'Cache'], ['queue', 'Queue'],
    ['maintenance', 'Maintenance'], ['devices', 'Device Manager'], ['audit', 'Audit Logs'], ['diagnostics', 'Diagnostics'],
  ];

  function shellView() {
    return `<div class="shell">
      <aside class="sidebar"><div class="brand">Artisan Panel<small>standalone console</small></div>
      <nav class="nav">${navItems.map(([key, label]) => `<button data-nav="${key}" class="${key === active ? 'active' : ''}">${label}</button>`).join('')}</nav>
      <button id="logoutBtn" class="btn-ghost btn" style="margin-top:1rem">Keluar</button></aside>
      <main class="main"><div class="topbar"><h1>${navItems.find((n) => n[0] === active)?.[1] || 'Dashboard'}</h1>
      <div class="who">Passkey aktif ${state.stepup_valid ? '· <span class="badge ok">terverifikasi</span>' : '· <span class="badge warn">perlu verifikasi untuk aksi berisiko</span>'}</div></div>
      <div id="view"></div></main></div>`;
  }

  function outputBlock(result) {
    return `<div class="card"><h3>Hasil eksekusi</h3>
      <div class="row"><span class="badge ${result.exit_code === 0 ? 'ok' : 'danger'}">exit ${result.exit_code}</span>
      <span class="badge">${result.duration} detik</span></div>
      <h4 style="margin:.9rem 0 .3rem">Standard output</h4><pre class="output">${esc(result.stdout) || '(kosong)'}</pre>
      <h4 style="margin:.9rem 0 .3rem">Standard error</h4><pre class="output">${esc(result.stderr) || '(kosong)'}</pre></div>`;
  }

  function consoleView() {
    const names = Object.keys(cache.commands || {});
    return `<div class="card"><h2>Jalankan perintah yang diizinkan</h2>
      <p class="hint">Hanya command dalam whitelist yang diterima. Tidak ada shell, Tinker, atau PHP arbitrary.</p>
      <div class="row"><input id="cmdInput" list="cmdList" placeholder="mis. migrate:status" autocomplete="off">
      <select id="catFilter" class="fixed"><option value="">Semua kategori</option>${[...new Set(Object.values(cache.commands || {}).map((c) => c.category))].map((c) => `<option>${esc(c)}</option>`).join('')}</select>
      <button id="runBtn" class="fixed">Jalankan</button></div>
      <datalist id="cmdList">${names.map((n) => `<option value="${esc(n)}">${esc(cache.commands[n].category + ' · ' + cache.commands[n].risk)}</option>`).join('')}</datalist>
      <div id="result"></div></div>
      ${history.length ? `<div class="card"><h3>Riwayat perintah</h3><table><tbody>${history.slice(0, 8).map((h) => `<tr><td><button class="btn-ghost btn" data-history="${esc(h)}">${esc(h)}</button></td></tr>`).join('')}</tbody></table></div>` : ''}`;
  }

  function commandCard(name, meta, label, opts = {}) {
    return `<div class="card ${opts.danger ? 'danger-zone' : ''}"><h3>${esc(label || name)}</h3>
      <span class="badge ${meta.risk === 'destructive' ? 'danger' : meta.risk === 'write' ? 'warn' : 'ok'}">${esc(meta.risk)}</span>
      <p class="hint">${esc(meta.category)}${meta.available === false ? ' · tidak tersedia di kernel' : ''}</p>
      <button class="btn ${opts.danger ? 'btn-danger' : ''}" data-cmd="${esc(name)}" ${meta.available === false ? 'disabled' : ''}>${opts.danger ? 'Jalankan dengan konfirmasi' : 'Jalankan'}</button></div>`;
  }

  function migrationView() {
    const cmds = cache.commands || {};
    return `<div class="card danger-zone"><h2>Perhatian</h2><p>Operasi destruktif mengubah schema dan/atau data. Setiap eksekusi memerlukan verifikasi passkey ulang, konfirmasi tertulis, dan konfirmasi backup. Tidak ada <code>migrate:fresh</code> otomatis.</p></div>
      <div class="grid">${Object.entries(cmds).filter(([n]) => n.startsWith('migrate')).map(([n, m]) => commandCard(n, m, n, { danger: n !== 'migrate:status' || false })).join('')}</div><div id="result"></div>`;
  }

  function categoryView(category, title) {
    return `<div class="grid">${Object.entries(cache.commands || {}).filter(([, m]) => m.category === category).map(([n, m]) => commandCard(n, m)).join('')}</div><div id="result"></div>`;
  }

  function databaseView() {
    const db = cache.diagnostics?.database || cache.tables?.database || {};
    const tables = cache.tables?.tables || [];
    return `<div class="card"><h2>Koneksi database</h2><table><tbody>
      <tr><th>Driver</th><td>${esc(db.connection)}</td></tr><tr><th>Database</th><td>${esc(db.database)}</td></tr>
      <tr><th>Environment</th><td>${esc(db.environment)}</td></tr><tr><th>Status</th><td>${db.connected ? '<span class="badge ok">terhubung</span>' : '<span class="badge danger">gagal</span>'}</td></tr>
      ${db.error ? `<tr><th>Error</th><td>${esc(db.error)}</td></tr>` : ''}
      <tr><th>Tabel migrations</th><td>${db.migrations_table ? 'ada' : 'tidak ada'}</td></tr></tbody></table></div>
      <div class="card"><h3>Tabel terdeteksi (${tables.length})</h3><p class="hint">${tables.slice(0, 200).map((t) => esc(t.name)).join(', ') || 'Tidak ada data.'}</p></div>
      ${categoryView('Database', 'Database')}`;
  }

  function maintenanceView() {
    return `<div class="card"><h2>Maintenance mode</h2><label>Pesan maintenance<input id="downMessage" placeholder="Sedang diperbarui"></label>
      <p class="hint">Perintah console tetap dapat dijalankan saat maintenance aktif.</p></div>${categoryView('Maintenance', 'Maintenance')}`;
  }

  function devicesView() {
    const devices = cache.devices || [];
    return `<div class="card"><h2>Perangkat terdaftar (${devices.length})</h2><table><thead><tr><th>Perangkat</th><th>ID</th><th>Didaftarkan</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead><tbody>
      ${devices.map((d) => `<tr><td>${esc(d.name)}</td><td class="mono">${esc(d.short)}</td><td>${esc(d.registered_at)}</td><td>${esc(d.last_auth_at || '-')}</td><td>${d.revoked ? '<span class="badge danger">dicabut</span>' : '<span class="badge ok">aktif</span>'}</td>
      <td>${d.revoked ? '' : `<button class="btn btn-danger" data-revoke="${esc(d.id)}">Cabut</button>`}</td></tr>`).join('')}</tbody></table>
      <button id="addDeviceBtn" class="btn-ghost btn">Tambah perangkat</button></div>`;
  }

  function auditView() {
    const rows = cache.audit || [];
    return `<div class="card"><h2>Aktivitas terakhir</h2><table><thead><tr><th>Waktu</th><th>Event</th><th>Perangkat</th><th>Command</th><th>Status</th><th>Exit</th><th>Durasi</th></tr></thead><tbody>
      ${rows.map((r) => `<tr><td>${esc(r.timestamp)}</td><td>${esc(r.event)}</td><td class="mono">${esc(String(r.device_id || '').slice(0, 10))}</td><td class="mono">${esc(r.command || '')}</td><td>${esc(r.status)}</td><td>${esc(r.exit_code ?? '')}</td><td>${esc(r.duration ?? '')}</td></tr>`).join('')}</tbody></table></div>`;
  }

  function diagnosticsView() {
    const d = cache.diagnostics || {};
    const e = cache.engine || {};
    const block = (title, obj) => `<div class="card"><h3>${title}</h3><pre class="output">${esc(JSON.stringify(obj, null, 2))}</pre></div>`;
    return `<div class="card ${e.failure ? 'danger-zone' : ''}"><h2>Mode ${e.failure ? 'RECOVERY' : 'NORMAL'}</h2>
      ${e.failure ? `<p><b>Bootstrap gagal pada tahap:</b> ${esc(e.failure.stage)} — ${esc(e.failure.type)}: ${esc(e.failure.message)}</p>
      <p>Perintah Artisan tidak dijalankan sampai Console Kernel berhasil diinisialisasi. Perbaiki masalah lalu muat ulang halaman.</p>` : '<p>Console Kernel berhasil di-bootstrap.</p>'}
      <pre class="output">${esc(JSON.stringify(e.stages || [], null, 2))}</pre></div>
      ${block('PHP & environment', d.php)}${block('File', d.files)}${block('Framework', d.framework)}
      ${block('Permission direktori', d.permissions)}${block('Maintenance', d.maintenance)}
      ${block('Database', d.database)}${block('Log terakhir (tersanitasi)', d.logs)}`;
  }

  function renderView() {
    const view = document.getElementById('view');
    if (!view) return;
    const map = {
      dashboard: () => `<div class="grid">
        <div class="card stat"><div class="label">Mode</div><div class="value">${cache.engine?.failure ? 'Recovery' : 'Normal'}</div></div>
        <div class="card stat"><div class="label">Perangkat aktif</div><div class="value">${state.devices}</div></div>
        <div class="card stat"><div class="label">Command tersedia</div><div class="value">${Object.keys(cache.commands || {}).length}</div></div>
        <div class="card stat"><div class="label">Verifikasi risiko</div><div class="value">${state.stepup_valid ? 'Aktif' : 'Pending'}</div></div></div>
        <div class="card"><h3>Akses cepat</h3><div class="row"><button class="btn-ghost btn" data-nav="console">Artisan Console</button><button class="btn-ghost btn" data-nav="diagnostics">Diagnostics</button><button class="btn-ghost btn" data-nav="devices">Devices</button></div></div>`,
      console: consoleView,
      migration: migrationView,
      database: databaseView,
      cache: () => categoryView('Cache', 'Cache'),
      queue: () => categoryView('Queue', 'Queue'),
      maintenance: maintenanceView,
      devices: devicesView,
      audit: auditView,
      diagnostics: diagnosticsView,
    };
    view.innerHTML = (map[active] || map.dashboard)();
  }

  async function loadView() {
    if (active === 'console' || active === 'migration' || active === 'cache' || active === 'queue' || active === 'maintenance' || active === 'database') {
      if (!cache.commands) cache.commands = (await get('commands')).commands;
    }
    if (active === 'database') {
      if (!cache.diagnostics) cache.diagnostics = (await get('diagnostics')).diagnostics;
      if (!cache.tables) cache.tables = await get('tables');
    }
    if (active === 'devices' && !cache.devices) cache.devices = (await get('devices')).devices;
    if (active === 'audit' && !cache.audit) cache.audit = (await get('audit')).entries;
    if (active === 'diagnostics') {
      const data = await get('diagnostics');
      cache.diagnostics = data.diagnostics;
      cache.engine = data.engine;
    }
    if (active === 'dashboard' && !cache.engine) {
      try {
        const data = await get('diagnostics');
        cache.diagnostics = data.diagnostics;
        cache.engine = data.engine;
      } catch { cache.engine = { failure: { stage: 'diagnostics', message: 'tidak tersedia' }, stages: [] }; }
    }
  }

  function recoveryShell() {
    return `<div class="shell"><aside class="sidebar"><div class="brand">Recovery Mode<small>read-only diagnostics</small></div>
      <nav class="nav"><button data-nav="diagnostics" class="active">Diagnostics</button></nav>
      <button id="logoutBtn" class="btn-ghost btn" style="margin-top:1rem">Keluar</button></aside>
      <main class="main"><div class="topbar"><h1>Diagnostics</h1><div class="who">Akses recovery · tidak ada eksekusi perintah</div></div><div id="view"></div></main></div>`;
  }

  function render() {
    const recovery = cfg.recovery_only && state.recovery_unlocked && !state.authenticated;
    if (cfg.recovery_only && !state.recovery_unlocked) {
      document.body.className = 'auth';
      app.innerHTML = recoveryView();
      return;
    }
    if (!state.authenticated) {
      document.body.className = 'auth';
      app.innerHTML = authView();
      return;
    }
    document.body.className = '';
    app.innerHTML = recovery ? recoveryShell() : shellView();
    renderView();
  }

  async function boot() {
    state = await get('state');
    csrf = state.csrf;
    if (cfg.recovery_only && state.recovery_unlocked && !state.authenticated) active = 'diagnostics';
    render();
    if (state.authenticated) {
      try { await loadView(); renderView(); } catch (error) { toast(error.message, true); }
    }
  }

  function showResult(result, command) {
    history = [command, ...history.filter((h) => h !== command)].slice(0, 20);
    localStorage.setItem('acp_history', JSON.stringify(history));
    const target = document.getElementById('result');
    if (target) {
      target.innerHTML = outputBlock(result);
      target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    toast(result.exit_code === 0 ? 'Perintah berhasil.' : 'Perintah gagal (exit ' + result.exit_code + ').', result.exit_code !== 0);
  }

  function confirmDanger(command, backupRequired) {
    const db = cache.diagnostics?.database || cache.tables?.database || {};
    const tables = cache.tables?.tables || [];
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `<div class="modal-box"><h2>Konfirmasi operasi berisiko</h2>
      <p><b>Command:</b> <code>${esc(command)}</code></p>
      <p><b>Environment:</b> ${esc(db.environment || 'tidak diketahui')} · <b>Database:</b> ${esc(db.database || 'tidak diketahui')}</p>
      <p class="hint">Tabel yang berpotensi terdampak: ${tables.slice(0, 40).map((t) => esc(t.name)).join(', ') || 'daftar tabel tidak tersedia'}.</p>
      ${backupRequired ? '<label class="check"><input type="checkbox" id="backupCheck"> Saya sudah memastikan backup database tersedia</label>' : ''}
      <label>Ketik <b>${esc(command)}</b> untuk mengonfirmasi<input id="confirmText" autocomplete="off"></label>
      <div class="row"><button id="confirmYes" class="btn btn-danger fixed">Lanjutkan</button><button id="confirmNo" class="btn-ghost fixed">Batal</button></div></div>`;
    document.body.appendChild(modal);
    return new Promise((resolve) => {
      const close = (value) => { modal.remove(); resolve(value); };
      modal.querySelector('#confirmNo').onclick = () => close(false);
      modal.querySelector('#confirmYes').onclick = () => {
        if (modal.querySelector('#confirmText').value !== command) { toast('Teks konfirmasi tidak cocok.', true); return; }
        if (backupRequired && !modal.querySelector('#backupCheck').checked) { toast('Konfirmasi backup wajib.', true); return; }
        close(true);
      };
    });
  }

  async function runCommand(command, options = {}) {
    if (options.danger) {
      try { if (!(await ensureStepUp())) return; } catch (e) { toast(e.message, true); return; }
      if (!(await confirmDanger(command, options.backup))) return;
    }
    try {
      const response = await post('execute', {
        command,
        confirm: options.danger ? command : '',
        backup: options.danger && options.backup ? '1' : '0',
      });
      showResult(response.result, command);
    } catch (error) { toast(error.message, true); }
  }

  app.addEventListener('click', async (event) => {
    const nav = event.target.closest('[data-nav]');
    if (nav) {
      active = nav.dataset.nav;
      render();
      try { await loadView(); renderView(); } catch (error) { toast(error.message, true); }
      return;
    }
    const historyButton = event.target.closest('[data-history]');
    if (historyButton) {
      const input = document.getElementById('cmdInput');
      if (input) input.value = historyButton.dataset.history;
      return;
    }
    const run = event.target.closest('[data-cmd]');
    if (run) {
      const name = run.dataset.cmd;
      const meta = cache.commands?.[name] || {};
      const dangerous = meta.risk === 'destructive' || ['db:seed', 'down'].includes(name);
      const backup = ['migrate', 'migrate:rollback', 'migrate:refresh', 'migrate:fresh', 'db:seed'].includes(name);
      await runCommand(name, { danger: dangerous, backup });
      return;
    }
    const revoke = event.target.closest('[data-revoke]');
    if (revoke) {
      try {
        if (!(await ensureStepUp())) return;
        if (!confirm('Cabut perangkat ini? Tindakan tidak dapat dibatalkan.')) return;
        await post('revoke', { id: revoke.dataset.revoke });
        cache.devices = null;
        toast('Perangkat dicabut.');
        await loadView(); renderView();
      } catch (error) { toast(error.message, true); }
    }
  });

  document.addEventListener('click', async (event) => {
    const id = event.target.closest('button')?.id;
    if (!id) return;
    if (id === 'loginBtn') {
      try {
        const { publicKey } = await post('auth-begin');
        await post('auth-finish', { credential: await assertion(publicKey) });
        await boot();
      } catch (error) { toast(error.message, true); }
    }
    if (id === 'enrollBtn' || id === 'addDeviceBtn') {
      try {
        const code = id === 'enrollBtn' ? (document.getElementById('enrollCode')?.value || '') : '';
        const deviceName = id === 'enrollBtn' ? (document.getElementById('deviceName')?.value || 'Perangkat') : 'Perangkat tambahan';
        if (id === 'addDeviceBtn') await ensureStepUp();
        const { publicKey } = await post('enroll-begin', code ? { code } : {});
        await post('enroll-finish', { credential: await creation(publicKey), device_name: deviceName });
        cache.devices = null;
        await boot();
        toast('Passkey berhasil didaftarkan.');
      } catch (error) { toast(error.message, true); }
    }
    if (id === 'recoveryBtn') {
      try {
        await post('recovery-verify', { code: document.getElementById('recoveryCode').value });
        await boot();
      } catch (error) { toast(error.message, true); }
    }
    if (id === 'logoutBtn') {
      try {
        await post(cfg.recovery_only && !state.authenticated ? 'recovery-logout' : 'logout');
        location.reload();
      } catch (error) { toast(error.message, true); }
    }
    if (id === 'runBtn') {
      await runCommand(document.getElementById('cmdInput').value.trim());
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target.id === 'cmdInput') runCommand(event.target.value.trim());
  });

  boot().catch((error) => {
    app.innerHTML = `<body class="auth"><main class="auth-card"><h1>Control Panel</h1><p class="muted">${esc(error.message)}</p><button onclick="location.reload()">Coba lagi</button></main></body>`;
  });
})();
