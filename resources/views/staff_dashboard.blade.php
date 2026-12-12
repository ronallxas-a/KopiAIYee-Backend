<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title>Ruang kerja — Kopi A/I</title>
  <style>
    :root {
      color-scheme: light;
      --ink: #302a24;
      --muted: #756e65;
      --line: #ddd8ce;
      --glass: rgba(255, 255, 255, .78);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: #f2f0ea;
      color: var(--ink);
      font: 15px/1.6 system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
    button, input { font: inherit; }
    button {
      cursor: pointer;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 10px 16px;
      background: var(--glass);
      color: inherit;
      transition: background .2s, transform .2s;
    }
    button:hover { background: #fff; transform: translateY(-1px); }
    button:active { transform: scale(.98); }
    button:disabled { opacity: .5; cursor: wait; }
    button:focus-visible, input:focus-visible { outline: 3px solid #668673; outline-offset: 3px; }
    header {
      padding: calc(18px + env(safe-area-inset-top, 0px)) 5vw 18px;
      border-bottom: 1px solid var(--line);
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      background: var(--glass);
      -webkit-backdrop-filter: blur(16px);
      backdrop-filter: blur(16px);
    }
    .brand { font: bold 24px Georgia, serif; }
    small, .muted { color: var(--muted); }
    .layout {
      max-width: 1320px;
      margin: 32px auto;
      padding: 0 5vw 32px;
      display: grid;
      grid-template-columns: 190px minmax(0, 1fr);
      gap: 36px;
    }
    main { min-width: 0; }
    nav { display: flex; flex-direction: column; gap: 8px; }
    nav button { text-align: left; }
    nav button[aria-current="true"] {
      background: #334d40;
      color: #fff;
      border-color: #334d40;
    }
    h1 { font: 34px/1.2 Georgia, serif; margin: 4px 0 0; overflow-wrap: anywhere; }
    h2 { font-size: 18px; margin: 0 0 12px; }
    .heading {
      display: flex;
      justify-content: space-between;
      gap: 16px;
      align-items: center;
      flex-wrap: wrap;
      margin-bottom: 22px;
    }
    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
      gap: 14px;
      margin-bottom: 22px;
    }
    .card, .panel {
      padding: 20px;
      background: var(--glass);
      border: 1px solid rgba(255, 255, 255, .92);
      border-radius: 16px;
      box-shadow: 0 4px 18px rgba(51, 39, 25, .04);
      -webkit-backdrop-filter: blur(14px);
      backdrop-filter: blur(14px);
    }
    .card strong {
      display: block;
      font-size: clamp(19px, 2.2vw, 25px);
      line-height: 1.25;
      margin-top: 8px;
      overflow-wrap: anywhere;
    }
    .panel { animation: arrive .25s ease-out; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .panel + .panel { margin-top: 16px; }
    .panel p { margin: 6px 0; }
    table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
    td, th { padding: 12px 10px; border-bottom: 1px solid var(--line); }
    th { font-size: 12px; color: var(--muted); font-weight: 600; }
    input {
      padding: 10px 14px;
      border: 1px solid var(--line);
      border-radius: 10px;
      width: 100%;
      margin-bottom: 14px;
      background: #fff;
      color: var(--ink);
    }
    #message { color: #9c3825; margin: 0 0 16px; min-height: 0; }
    #message:empty { display: none; }
    footer { margin-top: 20px; color: var(--muted); font-size: 12px; line-height: 1.5; }
    .tag {
      display: inline-block;
      padding: 3px 9px;
      background: #e7eee8;
      color: #264836;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
    }
    .tag.warn { background: #fbe9dc; color: #8c3d15; }
    .tag.danger { background: #fde8e8; color: #9c2525; }
    @keyframes arrive {
      from { opacity: 0; transform: translateY(7px); }
      to { opacity: 1; transform: none; }
    }
    @media (max-width: 720px) {
      .layout { grid-template-columns: minmax(0, 1fr); gap: 18px; margin-top: 18px; }
      nav { flex-direction: row; overflow-x: auto; padding-bottom: 4px; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
      nav::-webkit-scrollbar { display: none; }
      nav button { flex: 0 0 auto; white-space: nowrap; padding: 9px 14px; }
      .heading { align-items: flex-start; }
      h1 { font-size: 27px; }
      header { padding: calc(14px + env(safe-area-inset-top, 0px)) 5vw 14px; }
      .card, .panel { padding: 16px; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        animation: none !important;
        transition: none !important;
        scroll-behavior: auto !important;
      }
    }
    :root{--canvas:#f2f0ea;--field:#fff;--sales:#087db5;--hpp:#b86b13;--expense:#bd388b}
    :root[data-theme="dark"]{color-scheme:dark;--canvas:#181e1b;--ink:#edf2ec;--muted:#afbbb1;--line:#3b4840;--glass:rgba(35,45,39,.92);--field:#25342b;--sales:#60ccff;--hpp:#ffbf66;--expense:#ed8cce}
    body{background:var(--canvas)}input,select{background:var(--field);color:var(--ink)}button:hover{background:var(--field)}.card,.panel{border-color:var(--line)}
    select{font:inherit;padding:10px;border:1px solid var(--line);border-radius:9px}.toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:12px 0 20px}.toolbar input{width:auto;margin:0}.chart{width:100%;min-width:520px;height:auto}.chart text{fill:var(--muted);font:12px system-ui}.chart .grid{stroke:var(--line);stroke-dasharray:3 5}.chart circle:focus{outline:none;stroke:var(--ink);stroke-width:3}.legend{display:flex;gap:20px;flex-wrap:wrap;font-size:13px;margin:14px 0}.legend span:before{content:'';display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:7px;background:var(--series)}
    dialog{background:var(--field);color:var(--ink);border:1px solid var(--line);border-radius:18px;max-width:460px;width:calc(100% - 30px);padding:26px}dialog::backdrop{background:#10181188;backdrop-filter:blur(4px)}dialog label{display:block;margin:10px 0}dialog select{width:100%}dialog .error{color:#d6604f} .actions{display:flex;gap:8px}
  </style>
  <script>document.documentElement.dataset.theme=localStorage.getItem('kopiai_theme')||'light';</script>
</head>
<body>
  <header>
    <div>
      <div class="brand">Kopi A/I</div>
      <small>Ruang kerja</small>
    </div>
    <div class="actions"><button type="button" id="theme">Tema gelap / terang</button><button type="button" id="logout">Keluar</button></div>
  </header>
  <div class="layout">
    <nav id="nav" aria-label="Menu dashboard"></nav>
    <main>
      <div class="heading">
        <div>
          <small id="identity">Memeriksa sesi…</small>
          <h1 id="title">Dashboard</h1>
        </div>
        <button type="button" id="reload">Muat ulang</button>
      </div>
      <p id="message" role="status"></p>
      <div id="content" aria-live="polite"></div>
      <footer>Data diperbarui dari server saat halaman dimuat atau tombol Muat ulang dipilih. Pengelolaan stok dan opname dilakukan melalui aplikasi Android.</footer>
    </main>
  </div>
  <script>
    (() => {
      'use strict';
      const token = localStorage.getItem('kopiai_web_token');
      let role = '', active = '', requestId = 0, currentUser = null;
      const $ = id => document.getElementById(id);
      const money = v => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(v) || 0);
      const escape = v => String(v ?? '—').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const payLabel = s => ({ paid: '<span class="tag">Lunas</span>', cash_due: '<span class="tag warn">Bayar di kasir</span>', pending: '<span class="tag warn">Menunggu</span>', failed: '<span class="tag danger">Gagal</span>', cancelled: '<span class="tag danger">Dibatalkan</span>' }[String(s || '').toLowerCase()] || escape(s));
      const orderLabel = s => ({ completed: '<span class="tag">Selesai</span>', accepted: '<span class="tag">Diproses</span>', pending: '<span class="tag warn">Menunggu</span>', cancelled: '<span class="tag danger">Dibatalkan</span>' }[String(s || '').toLowerCase()] || escape(s));

      function clearAndRedirect() {
        localStorage.removeItem('kopiai_web_token');
        localStorage.removeItem('kopiai_web_user');
        location.replace('/order');
      }

      async function api(path, options = {}) {
        const res = await fetch('/api' + path, {
          ...options,
          headers: {
            Accept: 'application/json',
            Authorization: 'Bearer ' + token,
            'Content-Type': 'application/json',
            ...(options.headers || {}),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
          clearAndRedirect();
          throw Error('Sesi berakhir');
        }
        if (!res.ok || data.success === false) {
          throw Error(data.message || 'Tidak dapat memuat data');
        }
        return data;
      }

      function table(headers, rows) {
        const bodyRows = rows.length
          ? rows.map(r => '<tr data-row="1">' + r.map(c => '<td>' + c + '</td>').join('') + '</tr>').join('') +
            '<tr data-no-match="1" hidden><td colspan="' + headers.length + '" class="muted">Tidak ada data yang cocok dengan pencarian.</td></tr>'
          : '<tr data-empty="1"><td colspan="' + headers.length + '" class="muted">Belum ada data.</td></tr>';
        return '<div class="panel"><input id="search" type="search" aria-label="Cari pada daftar" placeholder="Cari pada daftar…"><table><thead><tr>' +
          headers.map(h => '<th>' + escape(h) + '</th>').join('') +
          '</tr></thead><tbody>' + bodyRows + '</tbody></table></div>';
      }

      @include('dashboard_features')

      async function load() {
        if (!active) return;
        const seq = ++requestId;
        const tab = active;
        $('message').textContent = '';
        $('reload').disabled = true;
        $('content').setAttribute('aria-busy', 'true');
        try {
          let html = '';
          if (tab === 'Ringkasan') {
            const d = (await api('/admin/dashboard')).data || {};
            html = '<div class="cards">' + [
              ['Penjualan hari ini', money(d.today_sales)],
              ['Pesanan hari ini', d.today_orders ?? 0],
              ['Belum dibayar', d.pending_orders ?? 0],
              ['Bahan menipis', d.low_stock_count ?? 0],
            ].map(([k, v]) => '<div class="card"><small>' + escape(k) + '</small><strong>' + escape(v) + '</strong></div>').join('') +
            '</div><div class="panel"><h2>Tim bertugas</h2>' +
            ((d.on_duty_staff || []).map(p => '<p>' + escape(p.name) + ' · ' + escape(p.role) + '</p>').join('') || '<p class="muted">Belum ada staf dijadwalkan hari ini.</p>') +
            '</div>';
            html += await salesPanel();
          }
          if (tab === 'Staf') html = await staffPanel();
          if (tab === 'Profil') html = '<div class="panel"><h2>Profil akun</h2><p>Nama: '+escape(currentUser.name)+'</p><p>Email: '+escape(currentUser.email)+'</p><p>Telepon: '+escape(currentUser.phone)+'</p><p>Peran: '+escape(currentUser.role)+'</p></div>';
          if (tab === 'Gudang') {
            const rows = (await api('/admin/warehouse-items')).data || [];
            html = table(['Barang', 'Stok', 'Minimum', 'Harga / satuan dasar'], rows.map(r => [
              escape(r.name),
              escape(r.current_stock) + (r.base_unit ? ' ' + escape(r.base_unit) : ''),
              escape(r.minimum_stock),
              money(r.unit_cost),
            ]));
          }
          if (tab === 'Bahan') {
            const rows = (await api('/admin/ingredients')).data || [];
            html = table(['Bahan', 'Siap pakai', 'Minimum', 'Status'], rows.map(r => [
              escape(r.name),
              escape(r.current_stock) + (r.unit ? ' ' + escape(r.unit) : ''),
              escape(r.minimum_stock),
              Number(r.current_stock) <= Number(r.minimum_stock) ? '<span class="tag warn">Perlu restok</span>' : '<span class="tag">Cukup</span>',
            ]));
          }
          if (tab === 'Pesanan') {
            const rows = (await api('/cashier/orders')).data || [];
            html = table(['Nomor', 'Pelanggan', 'Total', 'Pembayaran', 'Proses'], rows.map(r => [
              escape(r.order_number),
              escape(r.customer_name),
              money(r.total_amount),
              payLabel(r.payment_status),
              orderLabel(r.order_status),
            ]));
          }
          if (tab === 'Opname') {
            const d = (await api('/stock-opname/active')).data;
            html = d
              ? '<div class="panel"><h2>' + escape(d.opname_number) + '</h2><p>Status: ' + escape(d.status) + '</p><p>Petugas: ' + escape(d.performed_by_name) + '</p></div>' +
                table(['Bahan', 'Stok sistem', 'Hitung fisik', 'Selisih'], (d.details || []).map(r => [
                  escape(r.ingredient_name_snapshot || r.ingredient_name),
                  escape(r.system_stock),
                  escape(r.physical_stock),
                  escape(r.difference),
                ]))
              : '<div class="panel"><h2>Tidak ada opname aktif</h2><p class="muted">Sesi baru dapat dimulai melalui aplikasi Android.</p></div>';
          }
          if (seq !== requestId) return;
          $('content').innerHTML = html;
          bindFeatures();
          const search = $('search');
          if (search) {
            search.oninput = () => {
              const q = search.value.trim().toLowerCase();
              const dataRows = document.querySelectorAll('tbody tr[data-row="1"]');
              let shown = 0;
              dataRows.forEach(row => {
                const match = !q || row.textContent.toLowerCase().includes(q);
                row.hidden = !match;
                if (match) shown++;
              });
              const noMatch = document.querySelector('tbody tr[data-no-match="1"]');
              if (noMatch) noMatch.hidden = !(dataRows.length > 0 && shown === 0);
            };
          }
        } catch (e) {
          if (seq === requestId) {
            $('message').textContent = e.message;
            $('content').replaceChildren();
          }
        } finally {
          if (seq === requestId) {
            $('reload').disabled = false;
            $('content').removeAttribute('aria-busy');
          }
        }
      }

      $('reload').onclick = load;
      $('logout').onclick = async () => {
        try { await api('/logout', { method: 'POST' }); } catch (_) {}
        clearAndRedirect();
      };

      (async () => {
        if (!token) {
          location.replace('/order');
          return;
        }
        try {
          const user = (await api('/user')).user;
          currentUser = user;
          role = user ? user.role : '';
          if (!['admin', 'supervisor'].includes(role)) {
            location.replace('/order');
            return;
          }
          $('identity').textContent = (user.name || 'Staf') + ' / ' + (role === 'admin' ? 'Admin' : 'Supervisor');
          const tabs = role === 'admin'
            ? ['Ringkasan', 'Staf', 'Pesanan', 'Gudang', 'Bahan', 'Opname', 'Profil']
            : ['Bahan', 'Gudang', 'Opname', 'Profil'];
          tabs.forEach(label => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = label;
            b.onclick = () => {
              active = label;
              $('title').textContent = label;
              document.querySelectorAll('nav button').forEach(el => el.setAttribute('aria-current', String(el === b)));
              load();
            };
            $('nav').append(b);
          });
          $('nav').firstChild.click();
        } catch (e) {
          $('message').textContent = e.message;
        }
      })();
    })();
  </script>
</body>
</html>
