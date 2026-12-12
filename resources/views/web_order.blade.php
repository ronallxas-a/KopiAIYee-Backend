<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#211812">
  <title>Kopi A/I — Pesan Lewat Web</title>
  <style>
    :root {
      --canvas: #F7F4F0;
      --paper: #FFF9F2;
      --card: #FFFFFF;
      --sand: #EFE3D3;
      --cream: #F1E4D2;
      --border: #E4D5C5;
      --ink: #211812;
      --brown: #59351F;
      --caramel: #A8794E;
      --gold: #C4925E;
      --peach: #E7C99F;
      --muted: #806B5E;
      --green: #2E7D32;
      --green-soft: #E8F5E9;
      --orange: #E65100;
      --orange-soft: #FFF3E0;
      --blue: #1565C0;
      --blue-soft: #E3F2FD;
      --red: #C62828;
      --red-soft: #FFEBEE;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      background: var(--canvas);
      color: var(--ink);
      min-height: 100vh;
      padding-bottom: calc(92px + env(safe-area-inset-bottom, 0px));
    }
    .topbar {
      position: sticky; top: 0; z-index: 30;
      background: var(--ink); color: var(--paper);
      padding: calc(12px + env(safe-area-inset-top, 0px)) 16px 12px;
      border-bottom: 1px solid rgba(196, 146, 94, 0.25);
    }
    .topbar-inner {
      max-width: 960px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    }
    .brand-title {
      font-family: Georgia, "Times New Roman", serif;
      font-size: 19px; font-weight: 700; letter-spacing: -0.02em; color: var(--paper);
    }
    .brand-sub { font-size: 11px; color: #D6C2AF; display: flex; align-items: center; gap: 6px; margin-top: 2px; flex-wrap: wrap; }
    .table-tag {
      background: rgba(196, 146, 94, 0.25); color: var(--peach); border: 1px solid rgba(196, 146, 94, 0.5);
      padding: 1px 8px; border-radius: 999px; font-weight: 700; font-size: 10px;
    }
    .top-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
    .pill-btn {
      border: 1px solid rgba(231, 201, 159, 0.35); background: rgba(255, 255, 255, 0.08);
      color: var(--paper); padding: 7px 12px; border-radius: 999px;
      font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;
    }
    .pill-btn.user-pill { max-width: 118px; overflow: hidden; text-overflow: ellipsis; cursor: default; }
    .pill-btn.gold { background: var(--gold); color: var(--ink); border-color: var(--gold); }
    .container { max-width: 960px; margin: 0 auto; padding: 14px 14px 20px; }
    .app-banner {
      background: linear-gradient(135deg, #2B1C13 0%, #4A2C19 100%);
      color: var(--paper); border-radius: 18px; padding: 14px 16px;
      border: 1px solid rgba(196, 146, 94, 0.45); margin-bottom: 14px;
      display: flex; align-items: flex-start; gap: 12px;
    }
    .app-banner-icon {
      width: 38px; height: 38px; border-radius: 12px; flex-shrink: 0;
      background: rgba(196, 146, 94, 0.22); border: 1px solid rgba(196, 146, 94, 0.5);
      display: flex; align-items: center; justify-content: center; font-size: 18px;
    }
    .app-banner h2 { font-family: Georgia, serif; font-size: 15px; color: var(--peach); margin-bottom: 3px; }
    .app-banner p { font-size: 12px; line-height: 1.45; color: #EFE3D3; }
    .tabs {
      display: grid; grid-template-columns: 1fr 1fr; gap: 6px;
      background: var(--cream); padding: 4px; border-radius: 14px; margin-bottom: 14px;
      border: 1px solid var(--border);
    }
    .tab-btn {
      border: none; background: transparent; color: var(--muted);
      padding: 10px; border-radius: 11px; font-size: 13px; font-weight: 700; cursor: pointer;
    }
    .tab-btn.active { background: var(--card); color: var(--brown); box-shadow: 0 2px 6px rgba(33, 24, 18, 0.08); }
    .alert {
      border-radius: 14px; padding: 11px 14px; margin-bottom: 12px; font-size: 13px;
      font-weight: 600; display: none; align-items: center; justify-content: space-between; gap: 10px;
    }
    .alert.show { display: flex; }
    .alert.ok { background: var(--green-soft); color: var(--green); border: 1px solid rgba(46, 125, 50, 0.25); }
    .alert.err { background: var(--red-soft); color: var(--red); border: 1px solid rgba(198, 40, 40, 0.25); }
    .alert button { border: none; background: transparent; color: inherit; font-weight: 800; cursor: pointer; font-size: 12px; }
    .search-box {
      width: 100%; padding: 12px 14px; border-radius: 14px; border: 1px solid var(--border);
      background: var(--paper); color: var(--ink); font-size: 14px; outline: none; margin-bottom: 10px;
    }
    .search-box:focus { border-color: var(--brown); }
    .cat-row {
      display: flex; gap: 8px; overflow-x: auto; padding-bottom: 8px; margin-bottom: 10px;
      scrollbar-width: none;
    }
    .cat-row::-webkit-scrollbar { display: none; }
    .chip {
      border: 1px solid var(--border); background: var(--paper); color: var(--ink);
      padding: 8px 13px; border-radius: 12px; font-size: 12px; font-weight: 700;
      white-space: nowrap; cursor: pointer;
    }
    .chip.active { background: var(--brown); color: #fff; border-color: var(--brown); }
    .menu-grid {
      display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px;
    }
    @media (min-width: 720px) { .menu-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .menu-card {
      background: var(--card); border: 1px solid var(--border); border-radius: 18px;
      overflow: hidden; display: flex; flex-direction: column;
    }
    .menu-thumb {
      aspect-ratio: 1 / 1; background: var(--sand); position: relative; overflow: hidden;
      display: flex; align-items: center; justify-content: center;
    }
    .menu-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .menu-placeholder { font-size: 36px; opacity: 0.7; }
    .sold-badge {
      position: absolute; top: 8px; right: 8px; background: var(--red); color: #fff;
      font-size: 10px; font-weight: 800; padding: 4px 8px; border-radius: 999px;
    }
    .menu-body { padding: 11px; display: flex; flex-direction: column; flex: 1; }
    .menu-cat { font-size: 10px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .menu-name { font-size: 14px; font-weight: 800; color: var(--ink); margin-top: 3px; line-height: 1.25; }
    .menu-desc {
      font-size: 11px; color: var(--muted); margin-top: 4px; line-height: 1.35;
      display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .menu-price { font-size: 15px; font-weight: 900; color: var(--brown); margin-top: 8px; }
    .menu-foot {
      margin-top: auto; padding-top: 9px; display: flex; align-items: center; justify-content: space-between; gap: 6px;
    }
    .stock-txt { font-size: 11px; color: var(--muted); font-weight: 600; }
    .stock-txt.low { color: var(--red); }
    .add-btn {
      border: none; background: var(--brown); color: #fff; border-radius: 11px;
      padding: 8px 12px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .add-btn:disabled { background: var(--red-soft); color: var(--red); cursor: not-allowed; }
    .cart-bar {
      position: fixed; left: 12px; right: 12px; bottom: calc(12px + env(safe-area-inset-bottom, 0px));
      max-width: 936px; margin: 0 auto; z-index: 25;
      background: var(--brown); color: #fff; border-radius: 16px; padding: 14px 16px;
      display: none; align-items: center; justify-content: space-between; gap: 10px;
      box-shadow: 0 10px 26px rgba(33, 24, 18, 0.28); cursor: pointer; border: none; width: calc(100% - 24px);
    }
    .cart-bar.show { display: flex; }
    .card {
      background: var(--card); border: 1px solid var(--border); border-radius: 18px;
      padding: 15px; margin-bottom: 12px;
    }
    .order-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .order-no { font-size: 16px; font-weight: 900; color: var(--brown); }
    .status-pill {
      font-size: 10px; font-weight: 800; padding: 4px 9px; border-radius: 999px; white-space: nowrap;
    }
    .st-pending { background: var(--orange-soft); color: var(--orange); }
    .st-blue { background: var(--blue-soft); color: var(--blue); }
    .st-paid { background: var(--green-soft); color: var(--green); }
    .st-cancel { background: var(--red-soft); color: var(--red); }
    .divider { height: 1px; background: var(--border); margin: 10px 0; }
    .line-row { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; padding: 3px 0; }
    .empty-state {
      text-align: center; background: var(--card); border: 1px solid var(--border);
      border-radius: 18px; padding: 28px 18px; color: var(--muted); font-size: 13px;
    }
    .proof-box {
      margin-top: 10px; border-radius: 14px; padding: 12px; font-size: 12px; line-height: 1.5;
      border: 1px solid var(--border); background: var(--paper);
    }
    .proof-box.warn { background: var(--orange-soft); border-color: rgba(230, 81, 0, 0.25); color: #7C2D00; }
    .proof-box.info { background: var(--blue-soft); border-color: rgba(21, 101, 192, 0.25); color: #0D47A1; }
    .proof-box.ok { background: var(--green-soft); border-color: rgba(46, 125, 50, 0.25); color: #1B5E20; }
    .btn-row { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
    .sec-btn {
      flex: 1; min-width: 130px; border: 1.5px solid var(--brown); background: #fff; color: var(--brown);
      border-radius: 12px; padding: 10px 12px; font-size: 12px; font-weight: 800; cursor: pointer;
      text-align: center; text-decoration: none; display: inline-block;
    }
    .sec-btn.fill { background: var(--brown); color: #fff; }
    .sec-btn.green { background: var(--green); border-color: var(--green); color: #fff; }
    .sec-btn.small { flex: 0 0 auto; min-width: auto; padding: 7px 10px; font-size: 11px; }
    /* Modals / Bottom Sheets */
    .overlay {
      position: fixed; inset: 0; z-index: 50; background: rgba(22, 14, 9, 0.58);
      display: none; align-items: flex-end; justify-content: center; padding: 0;
    }
    @media (min-width: 640px) { .overlay { align-items: center; padding: 16px; } }
    .overlay.open { display: flex; }
    .sheet {
      background: var(--card); width: 100%; max-width: 500px; max-height: 90vh;
      overflow-y: auto; border-radius: 22px 22px 0 0; padding: 18px 18px calc(22px + env(safe-area-inset-bottom, 0px));
    }
    @media (min-width: 640px) { .sheet { border-radius: 22px; } }
    .sheet-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
    .sheet-head h3 { font-family: Georgia, serif; font-size: 19px; color: var(--ink); }
    .close-x {
      width: 34px; height: 34px; border-radius: 999px; border: 1px solid var(--border);
      background: var(--paper); color: var(--ink); font-size: 18px; cursor: pointer;
    }
    .field { margin-bottom: 11px; }
    .field label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 5px; }
    .field input, .field textarea {
      width: 100%; padding: 11px 12px; border-radius: 12px; border: 1px solid var(--border);
      background: var(--paper); color: var(--ink); font-size: 14px; outline: none; font-family: inherit;
    }
    .field input:focus, .field textarea:focus { border-color: var(--brown); }
    .opt-group { display: flex; flex-wrap: wrap; gap: 8px; }
    .primary-btn {
      width: 100%; border: none; border-radius: 14px; background: var(--brown); color: #fff;
      padding: 13px 16px; font-size: 14px; font-weight: 800; cursor: pointer;
    }
    .primary-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .qty-row { display: flex; align-items: center; gap: 12px; }
    .qty-btn {
      width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--border);
      background: var(--paper); font-size: 18px; font-weight: 800; cursor: pointer; color: var(--ink);
    }
    .dest-card {
      border: 1px solid var(--border); border-radius: 12px; padding: 10px 12px; margin-top: 7px;
      cursor: pointer; background: var(--paper);
    }
    .dest-card.active { border: 2px solid var(--brown); background: var(--sand); }
    .cart-item {
      border: 1px solid var(--border); border-radius: 14px; padding: 11px; margin-bottom: 8px; background: var(--paper);
    }
    .web-price-note {
      background: var(--orange-soft); color: var(--orange); border-radius: 12px;
      padding: 10px 12px; font-size: 12px; font-weight: 600; line-height: 1.45; margin: 10px 0;
    }
    .summary-box {
      background: var(--sand); border: 1px solid var(--gold); border-radius: 14px; padding: 13px; margin: 10px 0 12px;
    }
    .summary-total { font-size: 22px; font-weight: 900; color: var(--brown); margin-top: 2px; }
    .menu-card,.sheet{background:rgba(255,255,255,.88);border:1px solid rgba(255,255,255,.9);-webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);box-shadow:0 8px 24px #35251408}
    .menu-card{transition:transform .22s ease,box-shadow .22s ease}
    .menu-card:hover{transform:translateY(-3px);box-shadow:0 12px 28px #35251412}
    .tabs{background:rgba(255,255,255,.7);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}
    button{transition:background .18s,transform .18s}button:active{transform:scale(.98)}
    button:focus-visible,input:focus-visible,textarea:focus-visible{outline:2.5px solid var(--brown);outline-offset:2px}
    .overlay.open{animation:veilIn .2s ease}.overlay.open .sheet{animation:sheetIn .28s ease-out}
    @keyframes veilIn{from{opacity:0}to{opacity:1}}@keyframes sheetIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
    #paymentSuccess{border:1px solid #fff;border-radius:24px;background:#fffffff5;color:var(--ink);padding:34px 26px;text-align:center;max-width:360px;width:calc(100% - 32px);margin:auto;box-shadow:0 24px 80px #0002}
    #paymentSuccess::backdrop{background:#21181266;-webkit-backdrop-filter:blur(5px);backdrop-filter:blur(5px)}
    #paymentSuccess[open]{animation:sheetIn .3s ease-out}#paymentSuccess svg{width:76px;height:76px;margin:0 auto 18px;display:block;color:#367251}
    #paymentSuccess[open] path{stroke-dasharray:70;stroke-dashoffset:70;animation:checkIn .55s .15s ease forwards}
    @keyframes checkIn{to{stroke-dashoffset:0}}
    #paymentSuccess h2{font:25px Georgia,serif;margin-bottom:12px}#paymentSuccess p{margin-bottom:20px;line-height:1.6}
    @media(max-width:420px){#paymentSuccess{padding:26px 20px}.brand-title{font-size:17px}.pill-btn{padding:6px 10px;font-size:11px}}
    @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important}#paymentSuccess path{stroke-dashoffset:0!important}}
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div>
        <div class="brand-title">Kopi A/I · Pesan Web</div>
        <div class="brand-sub">
          <span>Pesan Langsung Tanpa Akun</span>
          <span class="table-tag" id="headerTableBadge" style="display:none;"></span>
        </div>
      </div>
      <div class="top-actions">
        <button type="button" class="pill-btn gold" id="quickOrdersBtn">Bukti &amp; Struk</button>
        <div id="authHeaderActions" style="display:flex;align-items:center;gap:6px;">
          <button type="button" class="pill-btn" id="openAuthBtn">Masuk</button>
        </div>
      </div>
    </div>
  </header>

  <main class="container">
    <section class="app-banner">
      <div class="app-banner-icon">★</div>
      <div>
        <h2>Pesan Praktis Tanpa Login · Harga Normal Web</h2>
        <p id="appPromoText">
          Makan di tempat cukup masukkan <strong>nomor meja</strong>, takeaway cukup tulis <strong>nama Anda</strong>. Diskon menu &amp; Koin Reward khusus tersedia di <strong>Aplikasi Kopi A/I</strong>.
        </p>
      </div>
    </section>

    <div class="alert" id="alertBox">
      <span id="alertText"></span>
      <button type="button" onclick="hideAlert()">Tutup</button>
    </div>

    <nav class="tabs">
      <button type="button" class="tab-btn active" id="tabMenuBtn">Katalog Menu</button>
      <button type="button" class="tab-btn" id="tabOrdersBtn">Pesanan &amp; Struk</button>
    </nav>

    <section id="menuSection">
      <input type="search" id="searchInput" class="search-box" placeholder="Cari kopi, non-kopi, makanan...">
      <div class="cat-row" id="categoryRow"></div>
      <div class="menu-grid" id="menuGrid">
        <div class="empty-state" style="grid-column:1/-1;">Memuat katalog menu...</div>
      </div>
    </section>

    <section id="ordersSection" style="display:none;">
      <div id="ordersContainer"></div>
    </section>
  </main>

  <button type="button" class="cart-bar" id="cartBar">
    <span id="cartBarSummary">0 menu · Rp 0</span>
    <span>Checkout &rarr;</span>
  </button>

  <!-- Options Modal -->
  <div class="overlay" id="optionsOverlay">
    <div class="sheet">
      <div class="sheet-head">
        <h3 id="optTitle">Pilih Opsi</h3>
        <button type="button" class="close-x" onclick="closeModal('optionsOverlay')">&times;</button>
      </div>
      <p id="optPrice" style="font-weight:800; color:var(--brown); margin-bottom:12px;"></p>
      <div class="field" id="optTempWrap" style="display:none;">
        <label>Pilih Suhu</label>
        <div class="opt-group" id="optTempChips"></div>
      </div>
      <div class="field" id="optCupWrap" style="display:none;">
        <label>Pilihan Cup (jika Takeaway)</label>
        <div class="opt-group" id="optCupChips">
          <button type="button" class="chip active" data-cup="regular">Cup Biasa (+Rp 0)</button>
          <button type="button" class="chip" data-cup="premium">Cup Premium (+Rp 2.500)</button>
        </div>
      </div>
      <div class="field">
        <label>Jumlah</label>
        <div class="qty-row">
          <button type="button" class="qty-btn" id="optQtyMinus">&minus;</button>
          <strong id="optQtyVal" style="font-size:16px; min-width:26px; text-align:center;">1</strong>
          <button type="button" class="qty-btn" id="optQtyPlus">+</button>
        </div>
      </div>
      <div class="field">
        <label for="optNotes">Catatan Item (Opsional)</label>
        <input id="optNotes" type="text" maxlength="200" placeholder="Misal: sedikit gula / es dipisah">
      </div>
      <button type="button" class="primary-btn" id="confirmAddBtn">Tambah ke Keranjang</button>
    </div>
  </div>

  <!-- Checkout Modal -->
  <div class="overlay" id="checkoutOverlay">
    <div class="sheet">
      <div class="sheet-head">
        <h3>Keranjang &amp; Checkout Web</h3>
        <button type="button" class="close-x" onclick="closeModal('checkoutOverlay')">&times;</button>
      </div>

      <div id="cartItemsList"></div>

      <div class="field">
        <label>Jenis Pesanan</label>
        <div class="opt-group" id="serviceChips">
          <button type="button" class="chip" data-service="dine_in">Makan di Tempat</button>
          <button type="button" class="chip" data-service="takeaway">Takeaway</button>
        </div>
      </div>

      <div class="field" id="coTableWrap">
        <label for="coTable">Nomor Meja <span style="color:var(--red);">*</span></label>
        <input id="coTable" type="text" maxlength="20" placeholder="Contoh: 4">
      </div>

      <div class="field" id="coNameWrap" style="display:none;">
        <label for="coName">Nama Pelanggan <span style="color:var(--red);">*</span></label>
        <input id="coName" type="text" maxlength="120" placeholder="Masukkan nama Anda untuk panggilan takeaway">
      </div>

      <div class="field">
        <label>Metode Pembayaran</label>
        <div class="opt-group" id="paymentChips">
          <button type="button" class="chip active" data-pay="cash">Bayar di Kasir</button>
          <button type="button" class="chip" data-pay="bank_transfer">Transfer</button>
        </div>
        <div id="cashPayHint" style="font-size:12px;color:var(--muted);margin-top:7px;">
          Pesanan langsung masuk antrean kasir. Tunjukkan <strong>Bukti Pesanan</strong> ke kasir saat membayar.
        </div>
        <div id="transferDestWrap" style="display:none; margin-top:8px;"></div>
      </div>

      <div class="field">
        <label for="coNotes">Catatan Pesanan (Opsional)</label>
        <textarea id="coNotes" rows="2" maxlength="500" placeholder="Catatan tambahan untuk kasir/barista"></textarea>
      </div>

      <div class="web-price-note">
        Pesanan lewat website memakai <strong>harga normal (tanpa login, tanpa diskon &amp; tanpa koin)</strong>. Struk belanja resmi dapat dilihat dan diunduh setelah pembayaran dikonfirmasi kasir.
      </div>

      <div class="summary-box">
        <div style="font-size:12px; font-weight:700; color:var(--muted);">Total Pembayaran (Harga Normal Web)</div>
        <div class="summary-total" id="coTotalText">Rp 0</div>
      </div>

      <button type="button" class="primary-btn" id="submitOrderBtn">Kirim ke Antrean Pesanan</button>
    </div>
  </div>

  <!-- Optional Auth Modal -->
  <div class="overlay" id="authOverlay">
    <div class="sheet">
      <div class="sheet-head">
        <h3 id="authModalTitle">Masuk Akun (Opsional)</h3>
        <button type="button" class="close-x" onclick="closeModal('authOverlay')">&times;</button>
      </div>
      <div class="web-price-note" style="margin-top:0;">
        Login bersifat <strong>opsional</strong> — Anda tetap bisa memesan, membayar, dan mengunduh struk tanpa akun. Masuk jika ingin riwayat pesanan tersimpan di akun Anda.
      </div>
      <div class="tabs" style="margin-bottom:12px;">
        <button type="button" class="tab-btn active" id="authLoginModeBtn">Masuk</button>
        <button type="button" class="tab-btn" id="authRegModeBtn">Daftar Baru</button>
      </div>
      <form id="loginForm">
        <div class="field">
          <label for="loginIdentifier">Email atau Nomor HP</label>
          <input id="loginIdentifier" type="text" required placeholder="email@contoh.com atau 08xxx">
        </div>
        <div class="field">
          <label for="loginPassword">Password</label>
          <input id="loginPassword" type="password" required placeholder="Masukkan password akun">
        </div>
        <button type="submit" class="primary-btn" id="loginSubmitBtn">Masuk</button>
      </form>
      <form id="registerForm" style="display:none;">
        <div class="field">
          <label for="regName">Nama Lengkap</label>
          <input id="regName" type="text" required placeholder="Nama Anda">
        </div>
        <div class="field">
          <label for="regEmail">Email</label>
          <input id="regEmail" type="email" placeholder="email@contoh.com">
        </div>
        <div class="field">
          <label for="regPhone">Nomor HP</label>
          <input id="regPhone" type="tel" placeholder="08xxxxxxxxxx">
        </div>
        <div class="field">
          <label for="regPassword">Password (min. 8 karakter)</label>
          <input id="regPassword" type="password" minlength="8" required placeholder="Minimal 8 karakter">
        </div>
        <div class="field">
          <label for="regPasswordConf">Konfirmasi Password</label>
          <input id="regPasswordConf" type="password" minlength="8" required placeholder="Ulangi password">
        </div>
        <button type="submit" class="primary-btn" id="regSubmitBtn">Daftar Akun Customer</button>
      </form>
    </div>
  </div>

  <dialog id="paymentSuccess" aria-labelledby="paymentSuccessTitle"><svg viewBox="0 0 80 80" fill="none" aria-hidden="true"><circle cx="40" cy="40" r="36" fill="#e7f1e9"/><path d="M23 40l12 12 23-25" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg><h2 id="paymentSuccessTitle">Pembayaran berhasil</h2><p id="paymentSuccessText"></p><button type="button" class="primary-btn" onclick="document.getElementById('paymentSuccess').close()">Lanjutkan</button></dialog>
  <script>
    (function () {
      const INITIAL_TABLE = @json($initialTable);
      const TOKEN_KEY = 'kopiai_web_token';
      const USER_KEY = 'kopiai_web_user';
      const CART_KEY = 'kopiai_web_cart';
      const GUEST_ORDERS_KEY = 'kopiai_web_guest_orders';
      const PAYMENT_STATUS_KEY = 'kopiai_web_payment_statuses';
      const savedStatuses = safeParse(localStorage.getItem(PAYMENT_STATUS_KEY), {});
      const observedPayments = new Map(Object.entries(
        savedStatuses && typeof savedStatuses === 'object' && !Array.isArray(savedStatuses) ? savedStatuses : {}
      ));
      const paymentQueue = [];
      let activePaymentNumber = '';
      let isLoadingOrders = false;
      let queuedReloadOrders = false;
      const successDialog = document.getElementById('paymentSuccess');
      function persistObservedPayments() {
        const entries = Array.from(observedPayments.entries()).slice(-40);
        try { localStorage.setItem(PAYMENT_STATUS_KEY, JSON.stringify(Object.fromEntries(entries))); } catch (_) {}
      }
      function showNextPayment() {
        if (successDialog.open || !paymentQueue.length) return;
        const number = paymentQueue.shift();
        activePaymentNumber = number;
        localStorage.setItem('kopiai_paid_seen_' + number, '1');
        observedPayments.set(number, 'paid');
        persistObservedPayments();
        document.getElementById('paymentSuccessText').textContent = 'Pembayaran pesanan ' + number + ' telah dikonfirmasi kasir. Terima kasih!';
        successDialog.showModal();
      }
      successDialog.addEventListener('close', () => {
        activePaymentNumber = '';
        if (paymentQueue.length) setTimeout(showNextPayment, 80);
      });
      function routeStaff(user) {
        if (user && ['admin', 'supervisor'].includes(user.role)) { location.replace('/dashboard'); return true; }
        return false;
      }

      const state = {
        token: localStorage.getItem(TOKEN_KEY) || '',
        user: safeParse(localStorage.getItem(USER_KEY), null),
        categories: [],
        menus: [],
        destinations: [],
        guestRefs: safeParse(localStorage.getItem(GUEST_ORDERS_KEY), []),
        orders: [],
        selectedCategory: 'Semua',
        search: '',
        activeTab: 'menu',
        cart: safeParse(localStorage.getItem(CART_KEY), []),
        serviceType: 'dine_in',
        tableNumber: INITIAL_TABLE || '',
        customerName: '',
        paymentMethod: 'cash',
        transferDestId: null,
        optionMenu: null,
        optionTemp: 'hot',
        optionCup: 'regular',
        optionQty: 1,
        pollTimer: null,
      };

      function safeParse(raw, fallback) {
        try { return raw ? JSON.parse(raw) : fallback; } catch (_) { return fallback; }
      }
      function rupiah(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
      }
      function esc(str) {
        return String(str == null ? '' : str)
          .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
      }
      function isDrink(menu) {
        const c = (menu.category_name || '').toLowerCase();
        return c === 'kopi' || c === 'non-kopi';
      }
      function saveCart() {
        localStorage.setItem(CART_KEY, JSON.stringify(state.cart));
      }
      function saveGuestRefs() {
        localStorage.setItem(GUEST_ORDERS_KEY, JSON.stringify(state.guestRefs.slice(0, 20)));
        updateOrdersBadge();
      }
      function saveAuth(token, user) {
        state.token = token || '';
        state.user = user || null;
        if (state.token) localStorage.setItem(TOKEN_KEY, state.token);
        else localStorage.removeItem(TOKEN_KEY);
        if (state.user) localStorage.setItem(USER_KEY, JSON.stringify(state.user));
        else localStorage.removeItem(USER_KEY);
        if (state.user && state.user.name && !state.customerName.trim()) {
          state.customerName = state.user.name;
        }
        renderAuthHeader();
      }
      function renderAuthHeader() {
        const wrap = document.getElementById('authHeaderActions');
        if (state.token && state.user) {
          wrap.innerHTML =
            `<span class="pill-btn user-pill" title="${esc(state.user.name)}">${esc(state.user.name)}</span>` +
            `<button type="button" class="pill-btn" id="logoutBtn">Keluar</button>`;
          document.getElementById('logoutBtn').addEventListener('click', doLogout);
        } else {
          wrap.innerHTML = `<button type="button" class="pill-btn" id="openAuthBtn">Masuk</button>`;
          document.getElementById('openAuthBtn').addEventListener('click', () => openModal('authOverlay'));
        }
      }
      async function doLogout() {
        const oldToken = state.token;
        saveAuth('', null);
        if (oldToken) {
          try { await api('/logout', { method: 'POST', headers: { Authorization: 'Bearer ' + oldToken } }); } catch (_) {}
        }
        if (state.activeTab === 'orders') loadOrders();
        showAlert('Anda telah keluar dari akun. Pesanan tamu tetap dapat diakses.', false);
      }
      async function verifySession() {
        if (!state.token) return;
        try {
          const res = await api('/user');
          if (res.user) { saveAuth(state.token, res.user); routeStaff(res.user); }
        } catch (_) {
          // 401 auto-logout & alert is handled centrally inside api().
        }
      }
      function updateOrdersBadge() {
        const count = Math.max(state.guestRefs.length, state.orders.length);
        document.getElementById('tabOrdersBtn').textContent = count ? `Pesanan & Struk (${count})` : 'Pesanan & Struk';
        document.getElementById('quickOrdersBtn').textContent = count ? `Struk (${count})` : 'Bukti & Struk';
      }

      window.hideAlert = function () {
        document.getElementById('alertBox').className = 'alert';
      };
      function showAlert(msg, isErr) {
        const box = document.getElementById('alertBox');
        document.getElementById('alertText').textContent = msg;
        box.className = 'alert show ' + (isErr ? 'err' : 'ok');
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
      }
      window.closeModal = function (id) {
        document.getElementById(id).classList.remove('open');
      };
      function openModal(id) {
        document.getElementById(id).classList.add('open');
      }

      async function api(path, opts) {
        const headers = Object.assign({
          'Accept': 'application/json',
          'X-Client-Channel': 'web',
        }, (opts && opts.headers) || {});
        if (opts && opts.body && !headers['Content-Type']) {
          headers['Content-Type'] = 'application/json';
        }
        if (state.token && !headers['Authorization']) {
          headers['Authorization'] = 'Bearer ' + state.token;
        }
        const res = await fetch('/api' + path, Object.assign({}, opts, { headers }));
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          let errMsg = data.message || 'Permintaan gagal (' + res.status + ')';
          if (data.errors) {
            const first = Object.values(data.errors).flat()[0];
            if (first) errMsg = first;
          }
          if (res.status === 401 && headers['Authorization'] && state.token) {
            saveAuth('', null);
            showAlert(errMsg || 'Sesi Anda telah berakhir karena akun masuk di perangkat lain.', true);
            if (state.activeTab === 'orders') loadOrders();
          }
          const err = new Error(errMsg);
          err.status = res.status;
          throw err;
        }
        return data;
      }

      function renderCategories() {
        const row = document.getElementById('categoryRow');
        const names = ['Semua', ...state.categories.map((c) => c.name)];
        row.innerHTML = names.map((name) => {
          const active = state.selectedCategory === name ? ' active' : '';
          return `<button type="button" class="chip${active}" data-cat="${esc(name)}">${esc(name)}</button>`;
        }).join('');
        row.querySelectorAll('.chip').forEach((btn) => {
          btn.addEventListener('click', () => {
            state.selectedCategory = btn.dataset.cat;
            renderCategories();
            renderMenus();
          });
        });
      }

      function renderMenus() {
        const grid = document.getElementById('menuGrid');
        const q = state.search.trim().toLowerCase();
        const filtered = state.menus.filter((m) => {
          const catOk = state.selectedCategory === 'Semua' || m.category_name === state.selectedCategory;
          const qOk = !q || (m.name || '').toLowerCase().includes(q) || (m.description || '').toLowerCase().includes(q);
          return catOk && qOk;
        });
        if (!filtered.length) {
          grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;">Tidak ada menu yang cocok.</div>`;
          return;
        }
        grid.innerHTML = filtered.map((m) => {
          const stock = Number(m.stock || 0);
          const unavailable = Number(m.is_available) === 0 || stock <= 0;
          const img = m.image_url || (m.image_urls && m.image_urls[0]) || '';
          const thumb = img
            ? `<img src="${esc(img)}" alt="${esc(m.name)}" loading="lazy">`
            : `<span class="menu-placeholder">☕</span>`;
          return `
            <article class="menu-card">
              <div class="menu-thumb">
                ${thumb}
                ${unavailable ? '<span class="sold-badge">KOSONG</span>' : ''}
              </div>
              <div class="menu-body">
                <div class="menu-cat">${esc(m.category_name || 'Menu')}</div>
                <div class="menu-name">${esc(m.name)}</div>
                ${m.description ? `<div class="menu-desc">${esc(m.description)}</div>` : ''}
                <div class="menu-price">${rupiah(m.price)}</div>
                <div class="menu-foot">
                  <span class="stock-txt ${unavailable || stock <= 5 ? 'low' : ''}">${unavailable ? 'Kosong' : 'Stok ' + stock}</span>
                  <button type="button" class="add-btn" data-id="${m.id}" ${unavailable ? 'disabled' : ''}>${unavailable ? 'Kosong' : '+ Tambah'}</button>
                </div>
              </div>
            </article>
          `;
        }).join('');
        grid.querySelectorAll('.add-btn:not(:disabled)').forEach((btn) => {
          btn.addEventListener('click', () => {
            const menu = state.menus.find((x) => Number(x.id) === Number(btn.dataset.id));
            if (menu) openOptions(menu);
          });
        });
      }

      function openOptions(menu) {
        state.optionMenu = menu;
        state.optionQty = 1;
        state.optionCup = 'regular';
        document.getElementById('optTitle').textContent = menu.name;
        document.getElementById('optPrice').textContent = rupiah(menu.price) + ' (Harga Normal Web)';
        document.getElementById('optQtyVal').textContent = '1';
        document.getElementById('optNotes').value = '';

        const drink = isDrink(menu);
        const tempWrap = document.getElementById('optTempWrap');
        const cupWrap = document.getElementById('optCupWrap');
        if (drink) {
          const temps = (Array.isArray(menu.temperature_options) && menu.temperature_options.length)
            ? menu.temperature_options : ['hot', 'cold'];
          state.optionTemp = temps[0];
          tempWrap.style.display = 'block';
          cupWrap.style.display = 'block';
          const tempChips = document.getElementById('optTempChips');
          tempChips.innerHTML = temps.map((t) =>
            `<button type="button" class="chip ${t === state.optionTemp ? 'active' : ''}" data-temp="${t}">${t === 'hot' ? 'Panas' : 'Dingin'}</button>`
          ).join('');
          tempChips.querySelectorAll('.chip').forEach((c) => {
            c.addEventListener('click', () => {
              state.optionTemp = c.dataset.temp;
              tempChips.querySelectorAll('.chip').forEach((x) => x.classList.toggle('active', x.dataset.temp === state.optionTemp));
            });
          });
          document.querySelectorAll('#optCupChips .chip').forEach((c) => {
            c.classList.toggle('active', c.dataset.cup === 'regular');
          });
        } else {
          state.optionTemp = null;
          tempWrap.style.display = 'none';
          cupWrap.style.display = 'none';
        }
        openModal('optionsOverlay');
      }

      function cartLineTotal(line) {
        const extra = (state.serviceType === 'takeaway' && line.is_drink && line.cup_type === 'premium') ? 2500 : 0;
        return (Number(line.price) + extra) * Number(line.quantity);
      }

      function renderCartBar() {
        const bar = document.getElementById('cartBar');
        const count = state.cart.reduce((s, l) => s + Number(l.quantity), 0);
        const total = state.cart.reduce((s, l) => s + cartLineTotal(l), 0);
        if (count > 0 && state.activeTab === 'menu') {
          document.getElementById('cartBarSummary').textContent = `${count} menu · ${rupiah(total)}`;
          bar.classList.add('show');
        } else {
          bar.classList.remove('show');
        }
      }

      function renderCheckout() {
        document.querySelectorAll('#serviceChips .chip').forEach((c) => {
          c.classList.toggle('active', c.dataset.service === state.serviceType);
        });
        const isDineIn = state.serviceType === 'dine_in';
        document.getElementById('coTableWrap').style.display = isDineIn ? 'block' : 'none';
        document.getElementById('coNameWrap').style.display = isDineIn ? 'none' : 'block';
        document.getElementById('coTable').value = state.tableNumber;
        document.getElementById('coName').value = state.customerName;

        document.querySelectorAll('#paymentChips .chip').forEach((c) => {
          c.classList.toggle('active', c.dataset.pay === state.paymentMethod);
        });
        document.getElementById('cashPayHint').style.display = state.paymentMethod === 'cash' ? 'block' : 'none';

        const destWrap = document.getElementById('transferDestWrap');
        if (state.paymentMethod === 'bank_transfer') {
          destWrap.style.display = 'block';
          if (!state.destinations.length) {
            destWrap.innerHTML = `<div style="font-size:12px;color:var(--muted);">Belum ada tujuan transfer aktif.</div>`;
          } else {
            if (!state.transferDestId) state.transferDestId = Number(state.destinations[0].id);
            destWrap.innerHTML = state.destinations.map((d) => {
              const active = Number(state.transferDestId) === Number(d.id) ? ' active' : '';
              return `
                <div class="dest-card${active}" data-dest="${d.id}">
                  <div style="font-weight:800;font-size:13px;">${esc((d.provider || '').toUpperCase().replace('_', ' '))}</div>
                  <div style="font-size:12px;color:var(--muted);">a.n. ${esc(d.account_name)}</div>
                  <div style="font-size:13px;font-weight:700;color:var(--brown);">${esc(d.account_number)}</div>
                </div>`;
            }).join('');
            destWrap.querySelectorAll('.dest-card').forEach((el) => {
              el.addEventListener('click', () => {
                state.transferDestId = Number(el.dataset.dest);
                renderCheckout();
              });
            });
          }
        } else {
          destWrap.style.display = 'none';
        }

        const list = document.getElementById('cartItemsList');
        if (!state.cart.length) {
          list.innerHTML = `<div class="empty-state" style="margin-bottom:12px;">Keranjang masih kosong.</div>`;
        } else {
          list.innerHTML = state.cart.map((line, idx) => {
            const extras = [];
            if (line.temperature) extras.push(line.temperature === 'hot' ? 'Panas' : 'Dingin');
            if (state.serviceType === 'takeaway' && line.is_drink) {
              extras.push(line.cup_type === 'premium' ? 'Cup Premium (+Rp 2.500)' : 'Cup Biasa');
            }
            return `
              <div class="cart-item">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start;">
                  <div>
                    <div style="font-weight:800;font-size:13px;">${esc(line.name)}</div>
                    ${extras.length ? `<div style="font-size:11px;color:var(--muted);">${esc(extras.join(' · '))}</div>` : ''}
                    ${line.item_notes ? `<div style="font-size:11px;color:var(--brown);">Catatan: ${esc(line.item_notes)}</div>` : ''}
                  </div>
                  <div style="font-weight:800;color:var(--brown);font-size:13px;">${rupiah(cartLineTotal(line))}</div>
                </div>
                <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:8px;">
                  <button type="button" class="qty-btn" style="width:30px;height:30px;font-size:15px;" data-dec="${idx}">&minus;</button>
                  <strong>${line.quantity}</strong>
                  <button type="button" class="qty-btn" style="width:30px;height:30px;font-size:15px;" data-inc="${idx}">+</button>
                  <button type="button" style="border:none;background:none;color:var(--red);font-weight:700;font-size:12px;cursor:pointer;margin-left:6px;" data-del="${idx}">Hapus</button>
                </div>
              </div>`;
          }).join('');
          list.querySelectorAll('[data-dec]').forEach((b) => b.addEventListener('click', () => {
            const i = Number(b.dataset.dec);
            if (state.cart[i].quantity <= 1) state.cart.splice(i, 1);
            else state.cart[i].quantity--;
            saveCart(); renderCheckout(); renderCartBar();
          }));
          list.querySelectorAll('[data-inc]').forEach((b) => b.addEventListener('click', () => {
            const i = Number(b.dataset.inc);
            if (state.cart[i].quantity < 50) state.cart[i].quantity++;
            saveCart(); renderCheckout(); renderCartBar();
          }));
          list.querySelectorAll('[data-del]').forEach((b) => b.addEventListener('click', () => {
            state.cart.splice(Number(b.dataset.del), 1);
            saveCart(); renderCheckout(); renderCartBar();
          }));
        }

        const total = state.cart.reduce((s, l) => s + cartLineTotal(l), 0);
        document.getElementById('coTotalText').textContent = rupiah(total);
        document.getElementById('submitOrderBtn').disabled = !state.cart.length;
      }

      function renderOrders() {
        const container = document.getElementById('ordersContainer');
        if (!state.orders.length) {
          container.innerHTML = `
            <div class="empty-state">
              <p style="margin-bottom:12px;">Belum ada pesanan di perangkat ini. Pilih menu lalu checkout tanpa perlu login.</p>
              <button type="button" class="primary-btn" style="max-width:220px;" id="goMenuBtn">Lihat Katalog Menu</button>
            </div>`;
          document.getElementById('goMenuBtn').addEventListener('click', () => setTab('menu'));
          return;
        }

        container.innerHTML = state.orders.map((o) => {
          const isCancel = o.order_status === 'cancelled' || o.payment_status === 'failed' || o.payment_status === 'cancelled';
          const isDone = o.order_status === 'completed';
          const isPaid = o.payment_status === 'paid';
          const isTransfer = o.payment_method === 'bank_transfer';
          const transferDone = !!o.transfer_confirmed;

          let pillClass = 'st-pending';
          let pillText = 'MENUNGGU BAYAR DI KASIR';
          if (isCancel) { pillClass = 'st-cancel'; pillText = 'DIBATALKAN'; }
          else if (isDone) { pillClass = 'st-paid'; pillText = 'SELESAI · LUNAS'; }
          else if (isPaid) { pillClass = 'st-paid'; pillText = 'LUNAS · DIPROSES'; }
          else if (isTransfer && transferDone) { pillClass = 'st-blue'; pillText = 'SUDAH TRANSFER · VERIFIKASI'; }
          else if (isTransfer) { pillClass = 'st-pending'; pillText = 'BELUM TRANSFER'; }

          const lines = (o.items || []).map((it) => {
            const temp = it.temperature ? ` (${it.temperature === 'hot' ? 'panas' : 'dingin'})` : '';
            const cup = it.cup_type === 'premium' ? ' · Cup Premium' : '';
            return `<div class="line-row"><span>${esc(it.item_name_snapshot)}${temp}${cup} &times;${it.quantity}</span><strong>${rupiah(it.line_total)}</strong></div>`;
          }).join('');

          const serviceInfo = o.service_type === 'dine_in'
            ? ('Makan di Tempat' + (o.table_number ? ' · Meja ' + esc(o.table_number) : ''))
            : ('Takeaway · ' + esc(o.customer_name || 'Pelanggan'));

          const receiptUrl = o.receipt_url || (`/struk/${encodeURIComponent(o.order_number)}?token=${encodeURIComponent(o.receipt_token || '')}`);
          const downloadUrl = receiptUrl + '&download=1';

          let statusSection = '';
          if (isPaid && !isCancel) {
            statusSection = `
              <div class="proof-box ok">
                <strong>✓ Pembayaran Terpenuhi (LUNAS)</strong><br>
                ${isDone ? 'Pesanan sudah selesai dan siap disajikan.' : 'Pesanan sudah masuk dapur/barista dan sedang diproses.'}
                Struk belanja resmi sudah tersedia di bawah ini.
                <div class="btn-row">
                  <a class="sec-btn fill" href="${esc(receiptUrl)}" target="_blank" rel="noopener">Lihat &amp; Cetak Struk</a>
                  <a class="sec-btn green" href="${esc(downloadUrl)}" target="_blank" rel="noopener">Unduh Struk (PNG)</a>
                </div>
              </div>`;
          } else if (!isCancel && !isTransfer) {
            statusSection = `
              <div class="proof-box warn">
                <strong>Bukti Pesanan — Bayar di Kasir</strong><br>
                Tunjukkan nomor pesanan <strong>${esc(o.order_number)}</strong> (${serviceInfo}) ke kasir untuk pembayaran tunai <strong>${rupiah(o.total_amount)}</strong>.
                Setelah dibayar, struk belanja resmi bisa langsung dilihat &amp; diunduh di sini.
                <div class="btn-row">
                  <a class="sec-btn" href="${esc(receiptUrl)}" target="_blank" rel="noopener">Buka Bukti Pesanan</a>
                </div>
              </div>`;
          } else if (!isCancel && isTransfer) {
            const dest = o.transfer_destination;
            const destHtml = dest
              ? `<div style="margin:6px 0;padding:8px 10px;background:#fff;border-radius:10px;border:1px solid var(--border);color:var(--ink);">
                   <div style="font-weight:800;">${esc((dest.provider || '').toUpperCase().replace('_', ' '))} · a.n. ${esc(dest.account_name)}</div>
                   <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:3px;">
                     <strong style="font-size:14px;color:var(--brown);">${esc(dest.account_number)}</strong>
                     <button type="button" class="sec-btn small copy-acc-btn" data-acc="${esc(dest.account_number)}">Salin</button>
                   </div>
                 </div>`
              : '';
            if (transferDone) {
              statusSection = `
                <div class="proof-box info">
                  <strong>Status Transfer: Sudah Selesai Transfer</strong><br>
                  Menunggu kasir memverifikasi mutasi pembayaran. Tunjukkan bukti transfer &amp; kode <strong>${esc(o.order_number)}</strong> ke kasir.
                  ${o.transfer_proof_note ? `<div style="margin-top:4px;">Catatan transfer: <strong>${esc(o.transfer_proof_note)}</strong></div>` : ''}
                  ${destHtml}
                  <div class="btn-row">
                    <a class="sec-btn fill" href="${esc(receiptUrl)}" target="_blank" rel="noopener">Lihat Bukti Pesanan</a>
                    <button type="button" class="sec-btn transfer-toggle-btn" data-order="${esc(o.order_number)}" data-token="${esc(o.receipt_token || '')}" data-done="0">Belum Transfer</button>
                  </div>
                </div>`;
            } else {
              statusSection = `
                <div class="proof-box warn">
                  <strong>Status Transfer: Belum Selesai Transfer</strong><br>
                  Transfer sebesar <strong>${rupiah(o.total_amount)}</strong> ke tujuan di bawah ini, lalu tekan tombol konfirmasi agar kasir tahu transfer Anda sudah masuk.
                  ${destHtml}
                  <input type="text" class="transfer-note-input" id="note-${esc(o.order_number)}" maxlength="200" placeholder="Nama pengirim / referensi transfer (opsional)" style="width:100%;margin-top:6px;padding:9px 10px;border-radius:10px;border:1px solid var(--border);font-size:12px;">
                  <div class="btn-row">
                    <button type="button" class="sec-btn fill transfer-toggle-btn" data-order="${esc(o.order_number)}" data-token="${esc(o.receipt_token || '')}" data-done="1">✓ Tandai Sudah Transfer</button>
                    <a class="sec-btn" href="${esc(receiptUrl)}" target="_blank" rel="noopener">Bukti Pesanan</a>
                  </div>
                </div>`;
            }
          }

          return `
            <article class="card">
              <div class="order-head">
                <div>
                  <div class="order-no">${esc(o.order_number)}</div>
                  <div style="font-size:12px;color:var(--muted);margin-top:2px;">
                    ${serviceInfo} · ${isTransfer ? 'Transfer' : 'Bayar di Kasir'}
                  </div>
                </div>
                <span class="status-pill ${pillClass}">${pillText}</span>
              </div>
              <div class="divider"></div>
              ${lines}
              <div class="divider"></div>
              <div class="line-row" style="align-items:center;">
                <span style="color:var(--muted);font-size:12px;">Total Pembayaran</span>
                <strong style="font-size:18px;color:var(--brown);">${rupiah(o.total_amount)}</strong>
              </div>
              ${statusSection}
            </article>
          `;
        }).join('');

        container.querySelectorAll('.copy-acc-btn').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (navigator.clipboard) navigator.clipboard.writeText(btn.dataset.acc || '').catch(() => {});
            showAlert('Nomor rekening berhasil disalin: ' + (btn.dataset.acc || ''), false);
          });
        });

        container.querySelectorAll('.transfer-toggle-btn').forEach((btn) => {
          btn.addEventListener('click', async () => {
            const orderNo = btn.dataset.order;
            const token = btn.dataset.token;
            const confirmed = btn.dataset.done === '1';
            const noteInput = document.getElementById('note-' + orderNo);
            const note = noteInput ? noteInput.value.trim() : '';
            btn.disabled = true;
            try {
              const res = await api('/web/orders/' + encodeURIComponent(orderNo) + '/transfer-confirm', {
                method: 'POST',
                body: JSON.stringify({
                  token: token,
                  transfer_confirmed: confirmed,
                  transfer_proof_note: note || null,
                }),
              });
              showAlert(res.message || 'Status transfer diperbarui.', false);
              await loadOrders();
            } catch (err) {
              showAlert(err.message || 'Gagal memperbarui status transfer.', true);
              btn.disabled = false;
            }
          });
        });
      }

      async function loadCatalog() {
        try {
          const [catRes, menuRes, destRes] = await Promise.all([
            api('/categories'),
            api('/menu-items?channel=web'),
            api('/transfer-destinations'),
          ]);
          state.categories = catRes.data || [];
          state.menus = menuRes.data || [];
          state.destinations = destRes.data || [];
          renderCategories();
          renderMenus();
        } catch (err) {
          showAlert(err.message || 'Gagal memuat katalog menu.', true);
        }
      }

      async function loadOrders() {
        if (isLoadingOrders) {
          queuedReloadOrders = true;
          return;
        }
        isLoadingOrders = true;
        try {
          const guestResults = await Promise.all(
            state.guestRefs.map(async (ref) => {
              try {
                const res = await api('/web/orders/' + encodeURIComponent(ref.order_number) + '?token=' + encodeURIComponent(ref.token));
                return res.data || null;
              } catch (_) {
                return null;
              }
            })
          );

          let accountOrders = [];
          if (state.token && state.user && state.user.role === 'customer') {
            try {
              const accRes = await api('/orders');
              accountOrders = accRes.data || [];
            } catch (err) {
              if (err.status === 401) saveAuth('', null);
            }
          }

          const byNumber = new Map();
          guestResults.filter(Boolean).forEach((o) => byNumber.set(o.order_number, o));
          accountOrders.forEach((o) => {
            if (!byNumber.has(o.order_number)) byNumber.set(o.order_number, o);
          });
          state.orders = Array.from(byNumber.values()).sort((a, b) =>
            String(b.created_at || '').localeCompare(String(a.created_at || ''))
          );
          let statusesChanged = false;
          state.orders.forEach(order => {
            const number = order.order_number;
            const status = String(order.payment_status || '').toLowerCase();
            const orderStatus = String(order.order_status || '').toLowerCase();
            const previous = observedPayments.get(number);
            const seenKey = 'kopiai_paid_seen_' + number;
            const isConfirmedPaid = status === 'paid' && orderStatus !== 'cancelled';
            const alreadyTracked = activePaymentNumber === number || paymentQueue.includes(number);
            if (isConfirmedPaid && previous && previous !== 'paid' && !localStorage.getItem(seenKey) && !alreadyTracked) {
              paymentQueue.push(number);
            }
            if (status && previous !== status && !(isConfirmedPaid && paymentQueue.includes(number))) {
              observedPayments.set(number, status);
              statusesChanged = true;
            }
          });
          if (statusesChanged) persistObservedPayments();
          showNextPayment();
          updateOrdersBadge();
          renderOrders();
        } finally {
          isLoadingOrders = false;
          if (queuedReloadOrders) {
            queuedReloadOrders = false;
            loadOrders();
          }
        }
      }

      function setTab(tab) {
        state.activeTab = tab;
        document.getElementById('tabMenuBtn').classList.toggle('active', tab === 'menu');
        document.getElementById('tabOrdersBtn').classList.toggle('active', tab === 'orders');
        document.getElementById('menuSection').style.display = tab === 'menu' ? 'block' : 'none';
        document.getElementById('ordersSection').style.display = tab === 'orders' ? 'block' : 'none';
        renderCartBar();
        if (state.pollTimer) { clearInterval(state.pollTimer); state.pollTimer = null; }
        if (tab === 'orders') {
          loadOrders();
          state.pollTimer = setInterval(loadOrders, 6000);
        }
      }

      // Wire events
      if (state.tableNumber) {
        const badge = document.getElementById('headerTableBadge');
        badge.textContent = 'Meja ' + state.tableNumber;
        badge.style.display = 'inline-block';
      }

      document.getElementById('tabMenuBtn').addEventListener('click', () => setTab('menu'));
      document.getElementById('tabOrdersBtn').addEventListener('click', () => setTab('orders'));
      document.getElementById('quickOrdersBtn').addEventListener('click', () => setTab('orders'));
      document.getElementById('searchInput').addEventListener('input', (e) => {
        state.search = e.target.value;
        renderMenus();
      });

      document.querySelectorAll('#optCupChips .chip').forEach((c) => {
        c.addEventListener('click', () => {
          state.optionCup = c.dataset.cup;
          document.querySelectorAll('#optCupChips .chip').forEach((x) => x.classList.toggle('active', x.dataset.cup === state.optionCup));
        });
      });
      document.getElementById('optQtyMinus').addEventListener('click', () => {
        if (state.optionQty > 1) { state.optionQty--; document.getElementById('optQtyVal').textContent = state.optionQty; }
      });
      document.getElementById('optQtyPlus').addEventListener('click', () => {
        if (state.optionQty < 50) { state.optionQty++; document.getElementById('optQtyVal').textContent = state.optionQty; }
      });
      document.getElementById('confirmAddBtn').addEventListener('click', () => {
        const m = state.optionMenu;
        if (!m) return;
        const notes = document.getElementById('optNotes').value.trim();
        const drink = isDrink(m);
        const existing = state.cart.find((l) =>
          Number(l.menu_item_id) === Number(m.id) &&
          l.temperature === (drink ? state.optionTemp : null) &&
          l.cup_type === (drink ? state.optionCup : null) &&
          (l.item_notes || '') === notes
        );
        if (existing) {
          existing.quantity = Math.min(50, existing.quantity + state.optionQty);
        } else {
          state.cart.push({
            menu_item_id: m.id,
            name: m.name,
            price: Number(m.price || 0),
            is_drink: drink,
            temperature: drink ? state.optionTemp : null,
            cup_type: drink ? state.optionCup : null,
            quantity: state.optionQty,
            item_notes: notes || null,
          });
        }
        saveCart();
        closeModal('optionsOverlay');
        renderCartBar();
        showAlert(`${m.name} ditambahkan ke keranjang.`, false);
      });

      document.getElementById('cartBar').addEventListener('click', () => {
        renderCheckout();
        openModal('checkoutOverlay');
      });

      document.querySelectorAll('#serviceChips .chip').forEach((c) => {
        c.addEventListener('click', () => {
          state.serviceType = c.dataset.service;
          renderCheckout();
          renderCartBar();
        });
      });
      document.getElementById('coTable').addEventListener('input', (e) => {
        state.tableNumber = e.target.value;
      });
      document.getElementById('coName').addEventListener('input', (e) => {
        state.customerName = e.target.value;
      });
      document.querySelectorAll('#paymentChips .chip').forEach((c) => {
        c.addEventListener('click', () => {
          state.paymentMethod = c.dataset.pay;
          renderCheckout();
        });
      });

      document.getElementById('submitOrderBtn').addEventListener('click', async () => {
        if (!state.cart.length) return;
        const isDineIn = state.serviceType === 'dine_in';
        const tableNumber = state.tableNumber.trim();
        const customerName = state.customerName.trim();

        if (isDineIn && !tableNumber) {
          showAlert('Masukkan nomor meja untuk pesanan makan di tempat.', true);
          return;
        }
        if (!isDineIn && !customerName) {
          showAlert('Masukkan nama pelanggan untuk pesanan takeaway.', true);
          return;
        }
        if (state.paymentMethod === 'bank_transfer' && !state.transferDestId) {
          showAlert('Pilih tujuan transfer yang tersedia.', true);
          return;
        }

        const btn = document.getElementById('submitOrderBtn');
        btn.disabled = true;
        btn.textContent = 'Mengirim ke Antrean...';
        try {
          const payload = {
            service_type: state.serviceType,
            table_number: isDineIn ? tableNumber : null,
            customer_name: isDineIn ? null : customerName,
            notes: document.getElementById('coNotes').value.trim() || null,
            payment_method: state.paymentMethod,
            transfer_destination_id: state.paymentMethod === 'bank_transfer' ? state.transferDestId : null,
            items: state.cart.map((l) => ({
              menu_item_id: l.menu_item_id,
              quantity: l.quantity,
              temperature: l.is_drink ? l.temperature : null,
              cup_type: (!isDineIn && l.is_drink) ? (l.cup_type || 'regular') : null,
              item_notes: l.item_notes || null,
            })),
          };
          const res = await api('/web/orders', { method: 'POST', body: JSON.stringify(payload) });
          if (res.data && res.data.order_number) {
            if (res.data.receipt_token) {
              state.guestRefs = [
                { order_number: res.data.order_number, token: res.data.receipt_token },
                ...state.guestRefs.filter((x) => x.order_number !== res.data.order_number),
              ];
              saveGuestRefs();
            }
            // Seed initial non-paid status so a quick cashier confirmation or refresh still shows the success dialog once.
            observedPayments.set(res.data.order_number, String(res.data.payment_status || 'pending').toLowerCase());
            persistObservedPayments();
          }
          state.cart = [];
          saveCart();
          document.getElementById('coNotes').value = '';
          closeModal('checkoutOverlay');
          setTab('orders');
          showAlert(res.message || `Pesanan ${res.data.order_number} berhasil masuk ke antrean.`, false);
        } catch (err) {
          showAlert(err.message || 'Gagal membuat pesanan.', true);
        } finally {
          btn.disabled = !state.cart.length;
          btn.textContent = 'Kirim ke Antrean Pesanan';
        }
      });

      // Optional auth modal switching & submit
      function setAuthMode(mode) {
        const isLogin = mode === 'login';
        document.getElementById('authLoginModeBtn').classList.toggle('active', isLogin);
        document.getElementById('authRegModeBtn').classList.toggle('active', !isLogin);
        document.getElementById('loginForm').style.display = isLogin ? 'block' : 'none';
        document.getElementById('registerForm').style.display = isLogin ? 'none' : 'block';
        document.getElementById('authModalTitle').textContent = isLogin ? 'Masuk Akun (Opsional)' : 'Daftar Akun Customer';
      }
      document.getElementById('authLoginModeBtn').addEventListener('click', () => setAuthMode('login'));
      document.getElementById('authRegModeBtn').addEventListener('click', () => setAuthMode('register'));

      document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('loginSubmitBtn');
        btn.disabled = true;
        try {
          const res = await api('/login', {
            method: 'POST',
            body: JSON.stringify({
              identifier: document.getElementById('loginIdentifier').value.trim(),
              password: document.getElementById('loginPassword').value,
              channel: 'web',
            }),
          });
          saveAuth(res.token, res.user);
          const verified = await api('/user', { headers: { Authorization: 'Bearer ' + res.token } });
          const confirmedUser = verified.user || res.user;
          saveAuth(res.token, confirmedUser);
          if (routeStaff(confirmedUser)) return;
          closeModal('authOverlay');
          document.getElementById('loginPassword').value = '';
          const welcomeMsg = (res.message && res.message !== 'Login berhasil.')
            ? res.message
            : ('Selamat datang, ' + (confirmedUser ? confirmedUser.name : 'Pelanggan') + '!');
          showAlert(welcomeMsg, false);
          loadOrders();
        } catch (err) {
          showAlert(err.message || 'Login gagal.', true);
        } finally {
          btn.disabled = false;
        }
      });

      document.getElementById('registerForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('regSubmitBtn');
        btn.disabled = true;
        try {
          const res = await api('/register', {
            method: 'POST',
            body: JSON.stringify({
              name: document.getElementById('regName').value.trim(),
              email: document.getElementById('regEmail').value.trim() || null,
              phone: document.getElementById('regPhone').value.trim() || null,
              password: document.getElementById('regPassword').value,
              password_confirmation: document.getElementById('regPasswordConf').value,
              channel: 'web',
            }),
          });
          saveAuth(res.token, res.user);
          closeModal('authOverlay');
          showAlert('Akun customer berhasil dibuat. Selamat memesan!', false);
          if (state.activeTab === 'orders') loadOrders();
        } catch (err) {
          showAlert(err.message || 'Registrasi gagal.', true);
        } finally {
          btn.disabled = false;
        }
      });

      // Init
      renderAuthHeader();
      updateOrdersBadge();
      renderCartBar();
      verifySession().then(() => loadOrders());
      setInterval(() => {
        if (state.token && document.visibilityState === 'visible') verifySession();
      }, 8000);
      document.addEventListener('visibilitychange', () => {
        if (state.token && document.visibilityState === 'visible') verifySession();
      });
      loadCatalog();
      // Continue watching pending payments even when the customer browses the menu.
      loadOrders();
      setInterval(() => { if (document.visibilityState === 'visible' && state.activeTab !== 'orders') loadOrders(); }, 6000);
    })();
  </script>
</body>
</html>
