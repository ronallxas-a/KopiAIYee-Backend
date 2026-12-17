<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#131417">
  <title>Ruang kerja — Kopi A/I</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/tokens.css?v=20261218">
  <link rel="stylesheet" href="/css/dashboard.css?v=20261218a">
  <script>document.documentElement.dataset.theme=localStorage.getItem('kopiai_theme')||'light';</script>
</head>
<body>
  <a class="skip-link" href="#mainWorkspace">Lewati ke konten utama</a>
  <header>
    <div class="brand-wrap">
      <div class="brand-logo" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V11"/><path d="M10 19V5"/><path d="M16 19V9"/><path d="M21 19V13"/></svg>
      </div>
      <div>
        <div class="brand">Kopi A/I</div>
        <span class="brand-sub">Ruang kerja</span>
      </div>
    </div>
    <div class="header-right">
      <div class="profile-chip">
        <div class="profile-avatar" id="avatarInitials" aria-hidden="true">K</div>
        <div class="profile-meta">
          <span id="identity">Memeriksa sesi…</span>
          <span class="profile-role" id="roleLabel"></span>
        </div>
      </div>
      <div class="actions">
        <button type="button" id="theme" aria-label="Ganti tema gelap atau terang">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
          <span class="btn-label">Tema</span>
        </button>
        <button type="button" id="logout">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span class="btn-label">Keluar</span>
        </button>
      </div>
    </div>
  </header>
  <div class="layout">
    <nav id="nav" aria-label="Menu dashboard"></nav>
    <main id="mainWorkspace" tabindex="-1">
      <div class="offline-banner" id="offlineBanner" role="status" aria-live="polite">
        <span class="offline-banner-lead">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="2" y1="2" x2="22" y2="22"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M2 8.82a15 15 0 0 1 4.17-2.65"/><path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/></svg>
          <span>Koneksi terputus. Perubahan akan aktif kembali saat jaringan tersambung.</span>
        </span>
      </div>
      <div class="heading">
        <div>
          <h1 id="title">Dashboard</h1>
          <p class="heading-sub" id="subtitle">Pantau performa penjualan, stok bahan, dan operasional Kopi A/I secara real-time.</p>
        </div>
        <button type="button" id="reload">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
          <span>Muat ulang</span>
        </button>
      </div>
      <p id="message" role="status"></p>
      <div id="content" aria-live="polite"></div>
      <footer>Kopi A/I · Data dan aturan operasional tersinkron melalui API yang sama dengan aplikasi Android.</footer>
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
      const orderLabel = s => ({ completed: '<span class="tag">Selesai</span>', accepted: '<span class="tag info">Diproses</span>', pending: '<span class="tag warn">Menunggu</span>', cancelled: '<span class="tag danger">Dibatalkan</span>' }[String(s || '').toLowerCase()] || escape(s));
      const opnameLabel = s => ({ counting: '<span class="tag info">Menghitung</span>', pending_approval: '<span class="tag warn">Menunggu validasi</span>', approved: '<span class="tag">Disetujui</span>', rejected: '<span class="tag danger">Ditolak</span>', cancelled: '<span class="tag danger">Dibatalkan</span>' }[String(s || '').toLowerCase()] || escape(s));
      const subtitles = {
        Ringkasan: 'Pantau performa penjualan, HPP, pengeluaran, dan status operasional hari ini.',
        Pesanan: 'Kelola antrean pembayaran, konfirmasi lunas, dan penyelesaian pesanan pelanggan.',
        'Menu & Harga': 'Atur katalog menu, harga jual, diskon aplikasi, dan ketersediaan item.',
        Resep: 'Kelola komposisi takaran bahan per porsi dan validasi resep menu.',
        Staf: 'Pantau sesi bertugas, laporan jam kerja, pesanan dilayani, dan kelola akun pekerja.',
        Gudang: 'Catat barang masuk gudang, konversi satuan pembelian, dan riwayat mutasi.',
        Bahan: 'Pantau stok bahan siap pakai dan ambil persediaan dari gudang.',
        Opname: 'Cocokkan stok fisik bahan siap pakai dengan stok sistem secara berkala.',
        Pengeluaran: 'Catat dan tinjau biaya operasional usaha harian.',
        Restok: 'Tinjau permintaan restok dari kasir dan konfirmasi penerimaan barang.',
        Profil: 'Informasi akun aktif yang sedang digunakan pada ruang kerja ini.',
      };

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
          throw Error(res.status >= 500
            ? 'Server sedang tidak dapat dijangkau. Coba muat ulang beberapa saat lagi.'
            : (data.message || 'Tidak dapat memuat data'));
        }
        return data;
      }

      function table(headers, rows) {
        const bodyRows = rows.length
          ? rows.map(r => '<tr data-row="1">' + r.map(c => '<td>' + c + '</td>').join('') + '</tr>').join('') +
            '<tr data-no-match="1" hidden><td colspan="' + headers.length + '" class="muted">Tidak ada data yang cocok dengan pencarian. <button type="button" id="clearTableSearch" style="margin-left:8px;">Hapus pencarian</button></td></tr>'
          : '<tr data-empty="1"><td colspan="' + headers.length + '" class="muted">Belum ada data pada tampilan ini.</td></tr>';
        return '<div class="panel"><div class="table-search-bar"><input id="search" type="search" aria-label="Cari pada daftar" placeholder="Cari pada daftar…"></div><table><thead><tr>' +
          headers.map(h => '<th>' + escape(h) + '</th>').join('') +
          '</tr></thead><tbody>' + bodyRows + '</tbody></table></div>';
      }

      function renderSkeleton(tab) {
        if (tab === 'Ringkasan') {
          return '<div class="cards overview" aria-hidden="true">' +
            '<div class="skeleton sk-kpi"></div><div class="skeleton sk-kpi"></div><div class="skeleton sk-kpi"></div><div class="skeleton sk-kpi"></div>' +
            '</div><div class="panel" aria-hidden="true"><div class="skeleton sk-table-row"></div><div class="skeleton sk-table-row"></div><div class="skeleton sk-table-row"></div></div>';
        }
        return '<div class="panel" aria-hidden="true"><div class="skeleton sk-table-row" style="max-width:300px;height:36px;"></div>' +
          '<div class="skeleton sk-table-row"></div><div class="skeleton sk-table-row"></div><div class="skeleton sk-table-row"></div><div class="skeleton sk-table-row"></div></div>';
      }

      function updateOffline() {
        const el = $('offlineBanner');
        if (el) el.classList.toggle('show', navigator.onLine === false);
      }

      @include('dashboard_features')
      @include('dashboard_operations')

      async function load() {
        if (!active) return;
        const seq = ++requestId;
        const tab = active;
        $('message').textContent = '';
        $('reload').disabled = true;
        $('content').setAttribute('aria-busy', 'true');
        $('content').innerHTML = renderSkeleton(tab);
        try {
          let html = '', pendingOperations = {};
          if (tab === 'Ringkasan') {
            const d = (await api('/admin/dashboard')).data || {};
            const kpis = [
              ['Penjualan hari ini', money(d.today_sales), '', 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'],
              ['Pesanan hari ini', d.today_orders ?? 0, 'blue', 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18'],
              ['Belum dibayar', d.pending_orders ?? 0, 'amber', 'M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
              ['Bahan menipis', d.low_stock_count ?? 0, Number(d.low_stock_count || 0) > 0 ? 'danger' : '', 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0ZM12 9v4m0 4h.01'],
            ];
            html = '<div class="cards overview">' + kpis.map(([k, v, tone, path]) =>
              '<div class="card"><div class="card-head"><span class="card-icon ' + tone + '" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="' + path + '"/></svg></span></div><small>' + escape(k) + '</small><strong>' + escape(v) + '</strong></div>'
            ).join('') + '</div>';
            try {
              html += await salesPanel();
            } catch (chartErr) {
              html += '<section class="panel"><h2>Penjualan &amp; biaya</h2><p class="muted">' + escape(chartErr.message || 'Grafik belum dapat dimuat.') + '</p></section>';
            }
            html += '<div class="analytics-split"><div class="panel"><h2>Tim bertugas</h2><div class="compact-list">' +
            ((d.on_duty_staff || []).map(p => '<p><span>' + escape(p.name) + '</span><span class="tag info">' + escape(p.role) + '</span></p>').join('') || '<p class="muted">Belum ada staf dijadwalkan hari ini.</p>') +
            '</div></div><div class="panel"><h2>Perlu perhatian</h2><div class="compact-list"><p><span>Pesanan belum dibayar</span><strong>'+escape(d.pending_orders ?? 0)+'</strong></p><p><span>Bahan di bawah minimum</span><strong>'+escape(d.low_stock_count ?? 0)+'</strong></p><p><span>Menu aktif</span><strong>'+escape(d.menu_count ?? 0)+'</strong></p></div></div></div>';
          }
          if (tab === 'Staf') html = await staffPanel();
          if (tab === 'Profil') html = '<div class="panel"><h2>Profil akun</h2><div class="compact-list"><p><span>Nama</span><strong>'+escape(currentUser.name)+'</strong></p><p><span>Email</span><strong>'+escape(currentUser.email)+'</strong></p><p><span>Telepon</span><strong>'+escape(currentUser.phone)+'</strong></p><p><span>Peran</span><span class="tag info">'+escape(currentUser.role)+'</span></p></div></div>';
          if (['Menu & Harga','Resep','Pengeluaran','Restok','Gudang','Bahan','Pesanan','Opname'].includes(tab)) {
            const result = await operationsPanel(tab);
            html = result.html;
            pendingOperations = result.state;
          }
          if (seq !== requestId) return;
          operations = pendingOperations;
          $('content').innerHTML = html;
          bindFeatures();
          bindOperations();
          const search = $('search');
          if (search) {
            const applyFilter = () => {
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
            search.oninput = applyFilter;
            const clearBtn = $('clearTableSearch');
            if (clearBtn) {
              clearBtn.onclick = () => {
                search.value = '';
                applyFilter();
                search.focus();
              };
            }
          }
        } catch (e) {
          if (seq === requestId) {
            $('message').textContent = e.message;
            $('content').innerHTML = '<section class="panel state-panel"><h2>Data belum dapat dimuat</h2><p>' + escape(e.message || 'Periksa koneksi internet Anda lalu coba lagi.') + '</p><button type="button" class="primary" id="retryTabBtn">Coba Muat Ulang</button></section>';
            const retryBtn = $('retryTabBtn');
            if (retryBtn) retryBtn.onclick = load;
          }
        } finally {
          if (seq === requestId) {
            $('reload').disabled = false;
            $('content').removeAttribute('aria-busy');
          }
        }
      }

      $('reload').onclick = load;
      updateOffline();
      window.addEventListener('offline', updateOffline);
      window.addEventListener('online', () => { updateOffline(); if (active) load(); });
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
          const roleText = role === 'admin' ? 'Admin' : 'Supervisor';
          $('identity').textContent = user.name || 'Staf';
          if ($('roleLabel')) $('roleLabel').textContent = roleText;
          if ($('avatarInitials')) {
            const initials = String(user.name || 'S').trim().split(/\s+/).slice(0, 2).map(s => s[0]).join('').toUpperCase() || 'S';
            $('avatarInitials').textContent = initials;
          }
          const tabs = role === 'admin'
            ? ['Ringkasan', 'Pesanan', 'Menu & Harga', 'Resep', 'Staf', 'Gudang', 'Bahan', 'Opname', 'Pengeluaran', 'Restok', 'Profil']
            : ['Bahan', 'Gudang', 'Resep', 'Opname', 'Profil'];
          const iconPaths = {
            Ringkasan: 'M3 13h6v8H3zM10 3h5v18h-5zM16 8h5v13h-5z',
            Pesanan: 'M5 3h14v18H5zM8 8h8M8 12h8M8 16h5',
            'Menu & Harga': 'M17 8h1a4 4 0 0 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z',
            Resep: 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z',
            Staf: 'M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8',
            Gudang: 'M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16ZM3.3 7l8.7 5 8.7-5M12 22V12',
            Bahan: 'M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0Z',
            Opname: 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
            Pengeluaran: 'M2 7h20v12H2zM2 11h20M16 15h2',
            Restok: 'M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8M3 3v5h5M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16M16 16h5v5',
            Profil: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21a8 8 0 0 1 16 0',
          };
          tabs.forEach(label => {
            const b = document.createElement('button');
            b.type = 'button';
            b.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="' + (iconPaths[label] || 'M4 4h16v16H4z') + '"/></svg><span>' + escape(label) + '</span>';
            b.onclick = () => {
              active = label;
              $('title').textContent = label;
              if ($('subtitle')) $('subtitle').textContent = subtitles[label] || '';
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
