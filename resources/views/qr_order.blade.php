<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>QR Code Pesan Web — Kopi A/I</title>
  <style>
    :root {
      --canvas: #F7F4F0;
      --paper: #FFF9F2;
      --card: #FFFFFF;
      --border: #E4D5C5;
      --ink: #211812;
      --brown: #59351F;
      --gold: #C4925E;
      --muted: #806B5E;
      --cream: #F1E4D2;
      --green: #2E7D32;
      --green-soft: #E8F5E9;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--canvas);
      color: var(--ink);
      min-height: 100vh;
      padding: 20px 16px 40px;
    }
    .wrap { max-width: 780px; margin: 0 auto; display: grid; gap: 18px; }
    .topbar {
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      background: var(--ink); color: var(--paper); padding: 16px 20px; border-radius: 18px;
    }
    .brand h1 { font-family: Georgia, "Times New Roman", serif; font-size: 20px; }
    .brand p { font-size: 12px; color: #D6C2AF; margin-top: 2px; }
    .link-btn {
      display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px;
      border-radius: 12px; background: var(--gold); color: var(--ink);
      text-decoration: none; font-weight: 700; font-size: 13px; white-space: nowrap;
    }
    .panel {
      background: var(--card); border: 1px solid var(--border); border-radius: 18px; padding: 18px;
    }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
    label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 6px; }
    input {
      width: 100%; padding: 11px 13px; border-radius: 12px; border: 1px solid var(--border);
      background: var(--paper); color: var(--ink); font-size: 14px; outline: none;
    }
    input:focus { border-color: var(--brown); }
    .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .chip {
      border: 1px solid var(--border); background: var(--paper); color: var(--ink);
      padding: 7px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; cursor: pointer;
    }
    .chip.active { background: var(--brown); color: #fff; border-color: var(--brown); }
    .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
    .btn {
      border: none; border-radius: 12px; padding: 11px 16px; font-size: 13px; font-weight: 700;
      cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
    }
    .btn-primary { background: var(--brown); color: #fff; }
    .btn-secondary { background: var(--cream); color: var(--ink); border: 1px solid var(--border); }
    .status { font-size: 12px; color: var(--green); font-weight: 600; margin-top: 8px; min-height: 18px; }
    .tent-card {
      background: var(--paper); border: 2px solid var(--brown); border-radius: 24px;
      padding: 28px 24px; text-align: center; max-width: 400px; margin: 0 auto;
      box-shadow: 0 10px 28px rgba(33, 24, 18, 0.08);
    }
    .tent-badge {
      display: inline-block; background: var(--ink); color: var(--gold);
      padding: 5px 14px; border-radius: 999px; font-size: 11px; font-weight: 800; letter-spacing: 0.08em;
    }
    .tent-title {
      font-family: Georgia, "Times New Roman", serif; font-size: 26px; margin-top: 12px; color: var(--ink);
    }
    .tent-sub { font-size: 13px; color: var(--muted); margin-top: 4px; }
    .table-pill {
      display: inline-block; margin-top: 12px; padding: 6px 16px; border-radius: 999px;
      background: var(--cream); border: 1px solid var(--gold); color: var(--brown);
      font-weight: 800; font-size: 14px;
    }
    .qr-box {
      width: 240px; height: 240px; margin: 18px auto 14px; padding: 12px;
      background: #fff; border: 1px solid var(--border); border-radius: 18px;
      display: flex; align-items: center; justify-content: center;
    }
    .qr-box svg { width: 100%; height: 100%; display: block; }
    .url-text {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px;
      color: var(--muted); word-break: break-all; background: #fff;
      border: 1px dashed var(--border); padding: 8px 10px; border-radius: 10px;
    }
    .app-note {
      margin-top: 14px; padding: 10px 12px; border-radius: 12px;
      background: var(--green-soft); color: var(--green); font-size: 11px; line-height: 1.5; font-weight: 600;
    }
    @media print {
      body { background: #fff; padding: 0; }
      .no-print { display: none !important; }
      .tent-card { box-shadow: none; margin: 20px auto; page-break-inside: avoid; }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <header class="topbar no-print">
      <div class="brand">
        <h1>QR Code Pesanan Web · Kopi A/I</h1>
        <p>Scan menggunakan kamera HP, Google Lens, Chrome, atau Safari</p>
      </div>
      <a class="link-btn" id="openOrderLink" href="/order">Buka Web Pesan &rarr;</a>
    </header>

    <section class="panel no-print">
      <div class="grid">
        <div>
          <label for="baseUrl">Alamat Server / Link Website</label>
          <input id="baseUrl" type="text" value="{{ $defaultBaseUrl }}" placeholder="http://192.168.100.9:8001">
        </div>
        <div>
          <label for="tableInput">Nomor Meja (Opsional)</label>
          <input id="tableInput" type="text" maxlength="20" value="{{ $initialTable }}" placeholder="Kosongkan untuk QR umum, atau isi misal: 4">
        </div>
      </div>

      <div class="chips" id="quickTables">
        <button type="button" class="chip" data-table="">QR Umum</button>
        <button type="button" class="chip" data-table="1">Meja 1</button>
        <button type="button" class="chip" data-table="2">Meja 2</button>
        <button type="button" class="chip" data-table="3">Meja 3</button>
        <button type="button" class="chip" data-table="4">Meja 4</button>
        <button type="button" class="chip" data-table="5">Meja 5</button>
        <button type="button" class="chip" data-table="6">Meja 6</button>
        <button type="button" class="chip" data-table="VIP-1">VIP-1</button>
      </div>

      <div class="actions">
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Kartu QR</button>
        <button type="button" class="btn btn-secondary" id="copyBtn">Salin Link</button>
        <a class="btn btn-secondary" id="previewBtn" href="/order" target="_blank" rel="noopener">Tes Link di Tab Baru</a>
      </div>
      <div class="status" id="copyStatus"></div>
    </section>

    <article class="tent-card">
      <span class="tent-badge">SCAN &amp; PESAN · KOPI A/I</span>
      <h2 class="tent-title">Pesan Cepat dari Meja</h2>
      <p class="tent-sub">Arahkan kamera HP ke QR Code ini untuk membuka menu di Chrome / Safari dan pesan langsung tanpa login — cukup masukkan nomor meja atau nama.</p>
      <div class="table-pill" id="tableBadge" style="display:none;"></div>
      <div class="qr-box" id="qrBox">Memuat QR...</div>
      <div class="url-text" id="urlPreview"></div>
      <div class="app-note">
        Pesan via website memakai harga normal.<br>
        Ingin <strong>diskon menu</strong> &amp; <strong>Koin Reward</strong> (belanja Rp 100.000+ tukar diskon / menu gratis)? Install Aplikasi <strong>Kopi A/I</strong>!
      </div>
    </article>
  </div>

  <script src="/js/qr.js"></script>
  <script>
    (function () {
      const baseInput = document.getElementById('baseUrl');
      const tableInput = document.getElementById('tableInput');
      const qrBox = document.getElementById('qrBox');
      const urlPreview = document.getElementById('urlPreview');
      const tableBadge = document.getElementById('tableBadge');
      const previewBtn = document.getElementById('previewBtn');
      const openOrderLink = document.getElementById('openOrderLink');
      const copyBtn = document.getElementById('copyBtn');
      const copyStatus = document.getElementById('copyStatus');
      const chips = Array.from(document.querySelectorAll('#quickTables .chip'));

      if (window.location.origin && window.location.origin !== 'null') {
        baseInput.value = window.location.origin.replace(/\/+$/, '');
      }

      function currentUrl() {
        const base = (baseInput.value || window.location.origin).trim().replace(/\/+$/, '');
        const table = tableInput.value.trim();
        return table ? `${base}/order?table=${encodeURIComponent(table)}` : `${base}/order`;
      }

      function render() {
        const target = currentUrl();
        const table = tableInput.value.trim();
        urlPreview.textContent = target;
        previewBtn.href = target;
        openOrderLink.href = target;
        if (table) {
          tableBadge.textContent = `MEJA ${table.toUpperCase()}`;
          tableBadge.style.display = 'inline-block';
        } else {
          tableBadge.style.display = 'none';
        }
        chips.forEach((chip) => {
          chip.classList.toggle('active', chip.dataset.table === table);
        });
        try {
          qrBox.innerHTML = window.KopiQR.toSvg(target, { border: 3, dark: '#211812', light: '#FFFFFF' });
        } catch (err) {
          qrBox.textContent = err.message || 'Gagal membuat QR Code.';
        }
      }

      baseInput.addEventListener('input', render);
      tableInput.addEventListener('input', render);
      chips.forEach((chip) => {
        chip.addEventListener('click', () => {
          tableInput.value = chip.dataset.table;
          render();
        });
      });

      copyBtn.addEventListener('click', async () => {
        const target = currentUrl();
        try {
          await navigator.clipboard.writeText(target);
          copyStatus.textContent = 'Link berhasil disalin ke clipboard.';
        } catch (_) {
          copyStatus.textContent = 'Salin manual: ' + target;
        }
        setTimeout(() => { copyStatus.textContent = ''; }, 3000);
      });

      render();
    })();
  </script>
</body>
</html>
