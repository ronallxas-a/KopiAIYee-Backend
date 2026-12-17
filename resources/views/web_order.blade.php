<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#F5E6D3">
  <title>Kopi A/I — Pesan Lewat Web</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/css/tokens.css?v=20261218">
  <style>
    :root {
      --canvas: var(--kopi-cream-300);
      --shell: rgba(255, 250, 244, 0.90);
      --sidebar: rgba(255, 245, 234, 0.95);
      --paper: var(--kopi-cream-50);
      --card: #FFFFFF;
      --sand: var(--kopi-cream-400);
      --cream: var(--kopi-cream-200);
      --border: var(--kopi-border-warm);
      --ink: var(--kopi-ink-900);
      --brown: var(--kopi-brown-600);
      --brown-deep: var(--kopi-brown-700);
      --caramel: var(--kopi-caramel-600);
      --caramel-hover: var(--kopi-caramel-700);
      --caramel-glow: var(--kopi-caramel-500);
      --caramel-soft: var(--kopi-caramel-100);
      --gold: #D98A42;
      --peach: #F4D2B0;
      --muted: var(--kopi-muted-700);
      --green: var(--status-ok-fg);
      --green-soft: var(--status-ok-bg);
      --orange: #9A3F06;
      --orange-soft: #FFF1E3;
      --blue: var(--status-info-fg);
      --blue-soft: var(--status-info-bg);
      --red: var(--status-danger-fg);
      --red-soft: var(--status-danger-bg);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
    ::selection { background: var(--caramel-soft); color: var(--ink); }
    body {
      font-family: var(--font-sans);
      background:
        linear-gradient(180deg, rgba(250, 241, 230, 0.36), rgba(244, 229, 211, 0.46)),
        url('/images/menu-coffee-bg.jpg') repeat;
      background-size: auto, 380px auto;
      background-attachment: fixed;
      color: var(--ink);
      min-height: 100vh;
      padding-bottom: calc(88px + env(safe-area-inset-bottom, 0px));
      font-variant-numeric: tabular-nums;
      caret-color: var(--caramel);
    }
    /* Mobile & Tablet Topbar */
    .topbar {
      position: sticky; top: 0; z-index: 30;
      background: rgba(255, 249, 242, 0.93);
      -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px);
      color: var(--ink);
      padding: calc(11px + env(safe-area-inset-top, 0px)) 16px 11px;
      border-bottom: 1px solid var(--border);
      box-shadow: 0 4px 16px rgba(74, 43, 19, 0.06);
    }
    .topbar-inner {
      max-width: 1020px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    }
    .brand-row { display: flex; align-items: center; gap: 9px; }
    .brand-mark {
      width: 34px; height: 34px; border-radius: 11px; flex-shrink: 0;
      background: linear-gradient(135deg, #E28743 0%, #B85A1E 100%);
      color: #fff; display: flex; align-items: center; justify-content: center;
      box-shadow: 0 4px 12px rgba(184, 90, 30, 0.28);
    }
    .brand-title {
      font-family: var(--font-display);
      font-size: 19px; font-weight: 700; letter-spacing: -0.02em; color: var(--ink);
      line-height: 1.1;
    }
    .brand-sub { font-size: 11px; color: var(--muted); display: flex; align-items: center; gap: 6px; margin-top: 2px; flex-wrap: wrap; }
    .table-tag {
      background: var(--caramel-soft); color: var(--orange); border: 1px solid rgba(173, 84, 26, 0.35);
      padding: 2px 8px; border-radius: 999px; font-weight: 700; font-size: 10px;
    }
    .top-actions { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; justify-content: flex-end; }
    .pill-btn {
      border: 1px solid var(--border); background: #fff;
      color: var(--ink); padding: 9px 13px; min-height: 38px; border-radius: 999px;
      font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;
      font-family: inherit;
    }
    .pill-btn:hover { background: var(--cream); }
    .pill-btn.user-pill { max-width: 118px; overflow: hidden; text-overflow: ellipsis; cursor: default; background: var(--cream); }
    .pill-btn.gold { background: var(--caramel); color: #fff; border-color: var(--caramel); }
    .pill-btn.gold:hover { background: var(--caramel-hover); }

    /* Workspace Shell — transparent center so coffee doodle background stays visible around cards */
    .page-frame { max-width: 1280px; margin: 0 auto; padding: 14px 12px 24px; }
    .workspace-shell {
      background: transparent;
      border: none;
      border-radius: 0;
      box-shadow: none;
      overflow: visible;
    }
    .side-nav { display: none; }
    .cart-aside { display: none; }
    .container { padding: 4px 2px 20px; min-width: 0; }

    .app-banner {
      background: linear-gradient(135deg, rgba(255, 251, 246, 0.96) 0%, rgba(253, 235, 217, 0.96) 100%);
      color: var(--ink); border-radius: 18px; padding: 12px 14px;
      border: 1px solid rgba(200, 106, 40, 0.28); margin-bottom: 14px;
      box-shadow: 0 10px 26px rgba(74, 44, 21, 0.10);
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .app-banner-main { display: flex; align-items: flex-start; gap: 11px; flex: 1 1 260px; min-width: 0; }
    .app-banner-icon {
      width: 36px; height: 36px; border-radius: 11px; flex-shrink: 0;
      background: linear-gradient(135deg, #E28743 0%, #B85A1E 100%); color: #fff;
      display: flex; align-items: center; justify-content: center;
      box-shadow: 0 4px 12px rgba(184, 90, 30, 0.25);
    }
    .app-banner h2 {
      font-size: 13.5px; font-weight: 800; color: var(--brown-deep); margin-bottom: 3px;
      display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
    }
    .app-ver-pill {
      font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 999px;
      background: #fff; color: var(--caramel); border: 1px solid rgba(200, 106, 40, 0.30);
    }
    .app-banner p { font-size: 12px; line-height: 1.45; color: var(--muted); }
    .app-dl-btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      padding: 10px 16px; border-radius: 999px; text-decoration: none; white-space: nowrap;
      background: var(--brown); color: #fff; font-size: 12.5px; font-weight: 800;
      box-shadow: 0 6px 16px rgba(110, 66, 35, 0.24);
      transition: background 0.18s, transform 0.18s;
      flex-shrink: 0;
    }
    .app-dl-btn:hover { background: var(--brown-deep); transform: translateY(-1px); }
    .app-dl-btn:active { transform: scale(0.98); }
    .app-dl-btn svg { width: 15px; height: 15px; flex-shrink: 0; }
    @media (max-width: 560px) { .app-dl-btn { width: 100%; } }
    .tabs {
      display: grid; grid-template-columns: 1fr 1fr; gap: 6px;
      background: rgba(255, 255, 255, 0.85); padding: 4px; border-radius: 14px; margin-bottom: 14px;
      border: 1px solid var(--border);
    }
    .tab-btn {
      border: none; background: transparent; color: var(--muted);
      padding: 10px; border-radius: 10px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit;
    }
    .tab-btn.active { background: var(--caramel); color: #fff; box-shadow: 0 4px 12px rgba(200, 106, 40, 0.25); }
    .alert {
      border-radius: 14px; padding: 11px 14px; margin-bottom: 12px; font-size: 13px;
      font-weight: 600; display: none; align-items: center; justify-content: space-between; gap: 10px;
    }
    .alert.show { display: flex; }
    .alert.ok { background: var(--green-soft); color: var(--green); border: 1px solid rgba(30, 107, 58, 0.25); }
    .alert.err { background: var(--red-soft); color: var(--red); border: 1px solid rgba(185, 38, 38, 0.25); }
    .alert button { border: none; background: transparent; color: inherit; font-weight: 800; cursor: pointer; font-size: 12px; }

    /* Search + Heading + Category Pills */
    .search-bar-wrap { position: relative; margin-bottom: 14px; }
    .search-bar-wrap svg {
      position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
      width: 17px; height: 17px; color: var(--muted); pointer-events: none;
    }
    .search-box {
      width: 100%; padding: 12px 16px 12px 42px; min-height: 46px; border-radius: 999px; border: 1px solid var(--border);
      background: #fff; color: var(--ink); font-size: 14px; outline: none; font-family: inherit;
      box-shadow: 0 4px 12px rgba(95, 58, 28, 0.05);
    }
    .search-box::placeholder { color: var(--kopi-placeholder-600); }
    .search-box:focus { border-color: var(--caramel); box-shadow: 0 0 0 3px rgba(173, 84, 26, 0.16); }
    .stage-heading {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      margin: 4px 0 12px; flex-wrap: wrap;
    }
    .stage-heading h1 {
      font-family: var(--font-display);
      font-size: 26px; font-weight: 700; letter-spacing: -0.025em; color: var(--ink);
      text-shadow: 0 1px 12px rgba(255, 250, 244, 0.92);
    }
    .stage-count {
      font-size: 12px; font-weight: 700; color: var(--brown-deep);
      background: rgba(255, 255, 255, 0.90); border: 1px solid var(--border);
      padding: 5px 12px; border-radius: 999px;
    }
    .stage-count:empty, .cat-row:empty { display: none; }
    .cat-row {
      display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; margin-bottom: 14px;
      scrollbar-width: none;
    }
    .cat-row::-webkit-scrollbar { display: none; }
    .chip {
      border: 1px solid var(--border); background: #fff; color: var(--ink);
      padding: 9px 16px; min-height: 40px; border-radius: 999px; font-size: 12.5px; font-weight: 700;
      white-space: nowrap; cursor: pointer; font-family: inherit;
    }
    .chip:hover { border-color: var(--caramel); background: var(--paper); }
    .chip.active {
      background: var(--caramel); color: #fff; border-color: var(--caramel);
      box-shadow: 0 4px 12px rgba(173, 84, 26, 0.28);
    }

    /* Purr'Coffee Menu Cards */
    .menu-grid {
      display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;
    }
    @media (min-width: 700px) { .menu-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 15px; } }
    .menu-card {
      background: rgba(255, 255, 255, 0.96); border: 1px solid rgba(255, 255, 255, 0.95); border-radius: 20px;
      overflow: hidden; display: flex; flex-direction: column;
      box-shadow: 0 10px 26px rgba(74, 44, 21, 0.11);
      transition: transform 0.22s ease, box-shadow 0.22s ease;
    }
    .menu-card:hover { transform: translateY(-3px); box-shadow: 0 16px 34px rgba(74, 44, 21, 0.16); }
    .menu-thumb-pad { padding: 9px 9px 0; }
    .menu-thumb {
      aspect-ratio: 4 / 3; background: #ECE5DC; border-radius: 14px; position: relative; overflow: hidden;
      display: flex; align-items: center; justify-content: center;
    }
    .menu-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .menu-placeholder { color: var(--brown); opacity: 0.5; display: flex; align-items: center; justify-content: center; }
    .sold-badge {
      position: absolute; top: 8px; right: 8px; background: var(--red); color: #fff;
      font-size: 10px; font-weight: 800; padding: 4px 8px; border-radius: 999px;
    }
    .menu-body { padding: 11px 12px 12px; display: flex; flex-direction: column; flex: 1; }
    .menu-head-row {
      display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;
    }
    .menu-name { font-size: 13.5px; font-weight: 800; color: var(--ink); line-height: 1.25; }
    .menu-price { font-size: 12.5px; font-weight: 800; color: var(--brown-deep); white-space: nowrap; flex-shrink: 0; }
    .menu-desc {
      font-size: 11px; color: var(--muted); margin-top: 5px; line-height: 1.4;
      display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .menu-meta-pills {
      display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px;
    }
    .meta-pill {
      font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 999px;
      background: var(--cream); color: var(--brown-deep); border: 1px solid var(--border);
    }
    .meta-pill.low { background: var(--red-soft); color: var(--red); border-color: rgba(185, 38, 38, 0.25); }
    .menu-foot {
      margin-top: auto; padding-top: 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px;
    }
    .stock-txt { font-size: 11px; color: var(--muted); font-weight: 600; }
    .stock-txt.low { color: var(--red); }
    .add-btn {
      border: none; background: var(--brown); color: #fff; border-radius: 999px;
      padding: 10px 15px; min-height: 40px; font-size: 12px; font-weight: 700; cursor: pointer; font-family: inherit;
      white-space: nowrap;
    }
    .add-btn:hover { background: var(--brown-deep); }
    .add-btn:disabled { background: var(--red-soft); color: var(--red); cursor: not-allowed; }
    .menu-card.skeleton-card { pointer-events: none; }
    .menu-card.skeleton-card:hover { transform: none; box-shadow: 0 10px 26px rgba(74, 44, 21, 0.11); }
    .sk-thumb { aspect-ratio: 4 / 3; border-radius: 14px; }
    .sk-line { height: 13px; margin-top: 8px; }
    .sk-line.short { width: 58%; height: 11px; }
    .sk-row { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; gap: 8px; }
    .sk-pill { width: 64px; height: 22px; border-radius: 999px; }
    .sk-btn { width: 86px; height: 36px; border-radius: 999px; }
    .modal-error {
      display: none; border-radius: 12px; padding: 10px 12px; margin-bottom: 12px;
      background: var(--red-soft); color: var(--red); border: 1px solid rgba(153, 27, 27, 0.25);
      font-size: 12.5px; font-weight: 700; line-height: 1.45;
    }
    .modal-error.show { display: block; }
    .inline-check { width: 15px; height: 15px; vertical-align: -2px; margin-right: 4px; flex-shrink: 0; }

    /* Desktop 3-column Purr'Coffee Frame */
    @media (min-width: 1080px) {
      body { padding-bottom: 24px; }
      .topbar { display: none; }
      .tabs { display: none; }
      .cart-bar { display: none !important; }
      .page-frame { padding: 24px 22px; }
      .workspace-shell {
        display: grid;
        grid-template-columns: 215px minmax(0, 1fr) 304px;
        gap: 18px;
        min-height: calc(100vh - 48px);
        align-items: start;
      }
      .side-nav {
        display: flex; flex-direction: column; gap: 6px;
        background: rgba(255, 249, 242, 0.92);
        -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 22px;
        box-shadow: 0 14px 36px rgba(74, 44, 21, 0.11);
        padding: 22px 14px 18px;
        position: sticky; top: 24px; min-height: calc(100vh - 48px);
      }
      .side-brand { padding: 0 8px 18px; border-bottom: 1px solid rgba(234, 218, 202, 0.7); margin-bottom: 10px; }
      .side-btn {
        border: 1px solid transparent; background: transparent; color: var(--muted);
        border-radius: 12px; padding: 11px 12px; font-size: 13px; font-weight: 700;
        display: flex; align-items: center; gap: 10px; cursor: pointer; text-align: left;
        font-family: inherit; width: 100%;
      }
      .side-btn svg { width: 18px; height: 18px; flex-shrink: 0; }
      .side-btn:hover { background: rgba(255, 255, 255, 0.75); color: var(--ink); }
      .side-btn.active {
        background: var(--caramel-soft); color: var(--brown-deep);
        border-color: rgba(200, 106, 40, 0.25);
      }
      .side-btn.active svg { color: var(--caramel); }
      .side-badge {
        margin-left: auto; background: var(--caramel); color: #fff;
        font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 999px;
      }
      .side-note {
        margin-top: auto; background: #fff; border: 1px solid var(--border);
        border-radius: 14px; padding: 12px; font-size: 11px; line-height: 1.5; color: var(--muted);
      }
      .side-note strong { color: var(--brown-deep); display: block; margin-bottom: 3px; font-size: 12px; }
      .side-auth {
        margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(234, 218, 202, 0.7);
        display: flex; flex-direction: column; gap: 7px;
      }
      .side-user-chip {
        display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 12px;
        background: #fff; border: 1px solid var(--border); font-size: 12px; font-weight: 700; color: var(--ink);
      }
      .side-user-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .side-avatar {
        width: 26px; height: 26px; border-radius: 999px; background: var(--caramel-soft);
        color: var(--brown-deep); display: flex; align-items: center; justify-content: center;
        font-size: 11px; font-weight: 800; flex-shrink: 0;
      }
      .container { padding: 4px 2px 26px; }
      .menu-grid { grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 15px; }

      /* Right Cart Summary Aside */
      .cart-aside {
        display: flex; flex-direction: column;
        background: rgba(255, 252, 248, 0.94);
        -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 22px;
        box-shadow: 0 14px 36px rgba(74, 44, 21, 0.11);
        padding: 22px 18px 20px;
        position: sticky; top: 24px; min-height: calc(100vh - 48px);
      }
      .cart-aside h2 { font-size: 18px; font-weight: 800; color: var(--ink); margin-bottom: 14px; letter-spacing: -0.02em; }
      .service-seg {
        display: grid; grid-template-columns: 1fr 1fr; gap: 6px;
        background: var(--cream); border: 1px solid var(--border); padding: 4px; border-radius: 14px; margin-bottom: 16px;
      }
      .service-seg button {
        border: none; background: transparent; color: var(--muted); border-radius: 10px;
        padding: 9px 6px; font-size: 11px; font-weight: 700; cursor: pointer; font-family: inherit;
        display: flex; flex-direction: column; align-items: center; gap: 4px;
      }
      .service-seg button svg { width: 16px; height: 16px; pointer-events: none; }
      .service-seg button span { pointer-events: none; }
      .service-seg button:active, .aside-qty button:active { transform: none; }
      .service-seg button.active {
        background: var(--caramel-soft); color: var(--brown-deep);
        box-shadow: 0 2px 6px rgba(139, 87, 51, 0.12);
      }
      .aside-items { display: flex; flex-direction: column; gap: 10px; flex: 1; overflow-y: auto; max-height: 48vh; padding-right: 2px; }
      .aside-item {
        display: flex; align-items: center; gap: 10px;
        background: #fff; border: 1px solid var(--border); border-radius: 14px; padding: 9px;
      }
      .aside-thumb {
        width: 46px; height: 46px; border-radius: 11px; background: #ECE5DC; overflow: hidden;
        flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: var(--brown);
      }
      .aside-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
      .aside-info { min-width: 0; flex: 1; }
      .aside-name { font-size: 12px; font-weight: 800; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
      .aside-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }
      .aside-qty { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
      .aside-qty button {
        width: 32px; height: 32px; border-radius: 9px; border: 1px solid var(--border);
        background: var(--cream); color: var(--ink); font-weight: 800; font-size: 14px; cursor: pointer;
      }
      .aside-qty strong { font-size: 12px; min-width: 14px; text-align: center; }
      .aside-empty {
        text-align: center; padding: 28px 12px; color: var(--muted); font-size: 12px; line-height: 1.5;
        border: 1px dashed var(--border); border-radius: 16px; background: var(--paper);
      }
      .aside-totals {
        margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border);
        display: flex; flex-direction: column; gap: 7px; font-size: 12px;
      }
      .aside-totals .row { display: flex; justify-content: space-between; color: var(--muted); }
      .aside-totals .row.grand {
        margin-top: 6px; padding-top: 10px; border-top: 1px dashed var(--border);
        font-size: 15px; font-weight: 800; color: var(--ink);
      }
      .aside-totals .row.grand strong { color: var(--brown-deep); font-size: 17px; }
      .aside-cta {
        margin-top: 14px; width: 100%; border: none; border-radius: 999px;
        background: var(--brown); color: #fff; padding: 13px 16px; font-size: 13px; font-weight: 800;
        cursor: pointer; font-family: inherit; box-shadow: 0 8px 20px rgba(139, 87, 51, 0.25);
      }
      .aside-cta:hover { background: var(--brown-deep); }
      .aside-cta:disabled { opacity: 0.45; cursor: not-allowed; box-shadow: none; }
    }

    .cart-bar {
      position: fixed; left: 12px; right: 12px; bottom: calc(12px + env(safe-area-inset-bottom, 0px));
      max-width: 936px; margin: 0 auto; z-index: 25;
      background: var(--brown); color: #fff; border-radius: 999px; padding: 14px 20px;
      display: none; align-items: center; justify-content: space-between; gap: 10px;
      box-shadow: 0 12px 28px rgba(74, 43, 19, 0.30); cursor: pointer; border: none; width: calc(100% - 24px);
      font-family: inherit; font-weight: 700;
    }
    .cart-bar.show { display: flex; }
    .card {
      background: #fff; border: 1px solid var(--border); border-radius: 20px;
      padding: 16px; margin-bottom: 12px; box-shadow: 0 6px 18px rgba(95, 58, 28, 0.06);
    }
    .order-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .order-no { font-size: 16px; font-weight: 800; color: var(--brown-deep); }
    .status-pill {
      font-size: 10px; font-weight: 800; padding: 4px 10px; border-radius: 999px; white-space: nowrap;
    }
    .st-pending { background: var(--orange-soft); color: var(--orange); }
    .st-blue { background: var(--blue-soft); color: var(--blue); }
    .st-paid { background: var(--green-soft); color: var(--green); }
    .st-cancel { background: var(--red-soft); color: var(--red); }
    .divider { height: 1px; background: var(--border); margin: 10px 0; }
    .line-row { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; padding: 3px 0; }
    .empty-state {
      text-align: center; background: #fff; border: 1px solid var(--border);
      border-radius: 20px; padding: 28px 18px; color: var(--muted); font-size: 13px;
    }
    .proof-box {
      margin-top: 10px; border-radius: 14px; padding: 12px; font-size: 12px; line-height: 1.5;
      border: 1px solid var(--border); background: var(--paper);
    }
    .proof-box.warn { background: var(--orange-soft); border-color: rgba(200, 106, 40, 0.28); color: #7C2D00; }
    .proof-box.info { background: var(--blue-soft); border-color: rgba(21, 88, 176, 0.25); color: #0D47A1; }
    .proof-box.ok { background: var(--green-soft); border-color: rgba(30, 107, 58, 0.25); color: #1B5E20; }
    .btn-row { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
    .sec-btn {
      flex: 1; min-width: 130px; border: 1.5px solid var(--brown); background: #fff; color: var(--brown-deep);
      border-radius: 999px; padding: 10px 14px; font-size: 12px; font-weight: 800; cursor: pointer;
      text-align: center; text-decoration: none; display: inline-block; font-family: inherit;
    }
    .sec-btn.fill { background: var(--brown); color: #fff; }
    .sec-btn.green { background: var(--green); border-color: var(--green); color: #fff; }
    .sec-btn.small { flex: 0 0 auto; min-width: auto; padding: 7px 12px; font-size: 11px; }

    /* Modals / Bottom Sheets */
    .overlay {
      position: fixed; inset: 0; z-index: 50; background: rgba(28, 17, 9, 0.56);
      display: none; align-items: flex-end; justify-content: center; padding: 0;
    }
    @media (min-width: 640px) { .overlay { align-items: center; padding: 16px; } }
    .overlay.open { display: flex; }
    .sheet {
      background: rgba(255, 252, 248, 0.97); width: 100%; max-width: 500px; max-height: 90vh;
      overflow-y: auto; border-radius: 24px 24px 0 0; padding: 20px 20px calc(22px + env(safe-area-inset-bottom, 0px));
      border: 1px solid rgba(255, 255, 255, 0.9);
      -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px);
      box-shadow: 0 22px 54px rgba(42, 24, 11, 0.24);
    }
    @media (min-width: 640px) { .sheet { border-radius: 24px; } }
    .sheet-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
    .sheet-head h3 { font-size: 18px; font-weight: 800; color: var(--ink); letter-spacing: -0.02em; }
    .close-x {
      width: 40px; height: 40px; border-radius: 999px; border: 1px solid var(--border);
      background: #fff; color: var(--ink); font-size: 20px; cursor: pointer;
      display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .field { margin-bottom: 11px; }
    .field label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 5px; }
    .field input, .field textarea {
      width: 100%; padding: 11px 13px; min-height: 44px; border-radius: 12px; border: 1px solid var(--border);
      background: #fff; color: var(--ink); font-size: 14px; outline: none; font-family: inherit;
    }
    .field input:focus, .field textarea:focus { border-color: var(--caramel); box-shadow: 0 0 0 3px rgba(173, 84, 26, 0.16); }
    .opt-group { display: flex; flex-wrap: wrap; gap: 8px; }
    .primary-btn {
      width: 100%; border: none; border-radius: 999px; background: var(--brown); color: #fff;
      padding: 13px 16px; min-height: 46px; font-size: 14px; font-weight: 800; cursor: pointer; font-family: inherit;
    }
    .primary-btn:hover { background: var(--brown-deep); }
    .primary-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .qty-row { display: flex; align-items: center; gap: 12px; }
    .qty-btn {
      width: 42px; height: 42px; border-radius: 11px; border: 1px solid var(--border);
      background: #fff; font-size: 18px; font-weight: 800; cursor: pointer; color: var(--ink);
    }
    .dest-card {
      border: 1px solid var(--border); border-radius: 14px; padding: 10px 12px; margin-top: 7px;
      cursor: pointer; background: #fff;
    }
    .dest-card.active { border: 2px solid var(--caramel); background: var(--caramel-soft); }
    .cart-item {
      border: 1px solid var(--border); border-radius: 14px; padding: 11px; margin-bottom: 8px; background: #fff;
    }
    .web-price-note {
      background: var(--orange-soft); color: var(--orange); border: 1px solid rgba(200, 106, 40, 0.22);
      border-radius: 14px; padding: 10px 12px; font-size: 12px; font-weight: 600; line-height: 1.45; margin: 10px 0;
    }
    .summary-box {
      background: var(--cream); border: 1px solid var(--border); border-radius: 14px; padding: 13px; margin: 10px 0 12px;
    }
    .summary-total { font-size: 22px; font-weight: 800; color: var(--brown-deep); margin-top: 2px; }

    button { transition: background 0.18s, transform 0.18s, border-color 0.18s; }
    button:active { transform: scale(0.98); }
    button:focus-visible, a:focus-visible, input:focus-visible, textarea:focus-visible { outline: 2.5px solid var(--caramel); outline-offset: 2px; }
    .overlay.open { animation: veilIn 0.2s ease; }
    .overlay.open .sheet { animation: sheetIn 0.26s ease-out; }
    @keyframes veilIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes sheetIn { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }

    #paymentSuccess {
      border: 1px solid #fff; border-radius: 24px; background: #fffffff5; color: var(--ink);
      padding: 34px 26px; text-align: center; max-width: 360px; width: calc(100% - 32px); margin: auto;
      box-shadow: 0 24px 80px rgba(36, 25, 17, 0.22);
    }
    #paymentSuccess::backdrop { background: rgba(33, 24, 18, 0.42); -webkit-backdrop-filter: blur(5px); backdrop-filter: blur(5px); }
    #paymentSuccess[open] { animation: sheetIn 0.3s ease-out; }
    #paymentSuccess svg { width: 76px; height: 76px; margin: 0 auto 18px; display: block; color: #2B7A4B; }
    #paymentSuccess[open] path { stroke-dasharray: 70; stroke-dashoffset: 70; animation: checkIn 0.55s 0.15s ease forwards; }
    @keyframes checkIn { to { stroke-dashoffset: 0; } }
    #paymentSuccess h2 { font-size: 23px; font-weight: 800; margin-bottom: 10px; letter-spacing: -0.02em; }
    #paymentSuccess p { margin-bottom: 20px; line-height: 1.6; color: var(--muted); font-size: 14px; }

    @media (max-width: 420px) {
      #paymentSuccess { padding: 26px 20px; }
      .brand-title { font-size: 16px; }
      .pill-btn { padding: 6px 10px; font-size: 11px; }
      .menu-head-row { flex-direction: column; gap: 2px; }
      .page-frame { padding: 10px 8px 20px; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
      #paymentSuccess path { stroke-dashoffset: 0 !important; }
    }
  </style>
</head>
<body>
  <a class="skip-link" href="#mainContent">Lewati ke katalog menu</a>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-row">
        <div class="brand-mark" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg>
        </div>
        <div>
          <div class="brand-title">Kopi A/I</div>
          <div class="brand-sub">
            <span>Pesan Langsung Tanpa Akun</span>
            <span class="table-tag" id="headerTableBadge" style="display:none;"></span>
          </div>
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

  <div class="page-frame">
    <div class="workspace-shell">
      <aside class="side-nav" aria-label="Navigasi pemesanan">
        <div class="side-brand">
          <div class="brand-row">
            <div class="brand-mark" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg>
            </div>
            <div>
              <div class="brand-title">Kopi A/I</div>
              <div class="brand-sub">
                <span>Pesan Web</span>
                <span class="table-tag" id="sideTableBadge" style="display:none;"></span>
              </div>
            </div>
          </div>
        </div>
        <button type="button" class="side-btn active" id="sideTabMenuBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/></svg>
          <span>Katalog Menu</span>
        </button>
        <button type="button" class="side-btn" id="sideTabOrdersBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          <span>Pesanan &amp; Struk</span>
          <span class="side-badge" id="sideOrdersBadge" style="display:none;">0</span>
        </button>
        <div class="side-note">
          <strong>Harga Normal Web</strong>
          Pesan langsung tanpa login. Diskon menu &amp; Koin Reward tersedia di Aplikasi Kopi A/I.
        </div>
        <div class="side-auth" id="sideAuthActions"></div>
      </aside>

      <main class="container" id="mainContent" tabindex="-1">
        <div class="offline-banner" id="offlineBanner" role="status" aria-live="polite">
          <span class="offline-banner-lead">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="2" y1="2" x2="22" y2="22"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M2 8.82a15 15 0 0 1 4.17-2.65"/><path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/></svg>
            <span>Koneksi internet terputus. Menu yang sudah termuat tetap dapat dilihat.</span>
          </span>
          <button type="button" class="pill-btn" id="offlineRetryBtn">Coba Lagi</button>
        </div>
        <section class="app-banner" aria-label="Unduh Aplikasi Android Kopi A/I">
          <div class="app-banner-main">
            <div class="app-banner-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
            </div>
            <div>
              <h2>Unduh Aplikasi Kopi A/I <span class="app-ver-pill">Android · v1.0.1</span></h2>
              <p id="appPromoText">
                Nikmati <strong>diskon menu</strong> &amp; <strong>Koin Reward</strong> (transaksi di atas Rp 100.000) khusus di aplikasi. Pesan lewat web tetap praktis tanpa login (<strong>Harga Normal Web</strong>).
              </p>
            </div>
          </div>
          <a
            class="app-dl-btn"
            id="downloadAppBtn"
            href="https://github.com/ronallxas-a/Cafee/releases/latest/download/CafeeApplication.apk"
            download="CafeeApplication.apk"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>Unduh APK</span>
          </a>
        </section>

        <div class="alert" id="alertBox" role="status" aria-live="polite">
          <span id="alertText"></span>
          <button type="button" onclick="hideAlert()" aria-label="Tutup notifikasi">Tutup</button>
        </div>

        <nav class="tabs" aria-label="Navigasi tampilan">
          <button type="button" class="tab-btn active" id="tabMenuBtn" aria-pressed="true">Katalog Menu</button>
          <button type="button" class="tab-btn" id="tabOrdersBtn" aria-pressed="false">Pesanan &amp; Struk</button>
        </nav>

        <section id="menuSection">
          <div class="search-bar-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" id="searchInput" class="search-box" aria-label="Cari menu Kopi A/I" placeholder="Cari kopi, non-kopi, makanan...">
          </div>
          <div class="stage-heading">
            <h1>Menu Kopi A/I</h1>
            <span class="stage-count" id="menuCountLabel" aria-live="polite"></span>
          </div>
          <div class="cat-row" id="categoryRow" role="group" aria-label="Filter kategori menu"></div>
          <div class="menu-grid" id="menuGrid" aria-busy="true"></div>
        </section>

        <section id="ordersSection" style="display:none;">
          <div class="stage-heading">
            <h1>Pesanan &amp; Struk</h1>
          </div>
          <div class="proof-box warn" style="margin:0 0 14px;">
            <strong>Ingin melihat estimasi pesanan Anda?</strong><br>
            Jika Anda ingin melihat estimasi pesanan Anda, coba install aplikasi cafe kami ya dan daftar akun sekarang untuk mendapatkan bonus koin untuk diskon harga setiap makanan.
          </div>
          <div id="ordersContainer"></div>
        </section>
      </main>

      <aside class="cart-aside" aria-label="Ringkasan keranjang">
        <h2>Ringkasan Keranjang</h2>
        <div class="service-seg" id="asideServiceSeg">
          <button type="button" class="active" data-aside-service="dine_in">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
            <span>Makan di Tempat</span>
          </button>
          <button type="button" data-aside-service="takeaway">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <span>Takeaway</span>
          </button>
        </div>
        <div class="aside-items" id="asideCartList"></div>
        <div class="aside-totals">
          <div class="row"><span>Subtotal</span><span id="asideSubtotalText">Rp 0</span></div>
          <div class="row"><span>Diskon Web</span><span>Rp 0</span></div>
          <div class="row grand"><span>Total</span><strong id="asideTotalText">Rp 0</strong></div>
        </div>
        <button type="button" class="aside-cta" id="asideCheckoutBtn" disabled>Lanjut Checkout</button>
      </aside>
    </div>
  </div>

  <button type="button" class="cart-bar" id="cartBar">
    <span id="cartBarSummary">0 menu · Rp 0</span>
    <span>Checkout &rarr;</span>
  </button>

  <!-- Options Modal -->
  <div class="overlay" id="optionsOverlay" role="dialog" aria-modal="true" aria-labelledby="optTitle">
    <div class="sheet">
      <div class="sheet-head">
        <h3 id="optTitle">Pilih Opsi</h3>
        <button type="button" class="close-x" aria-label="Tutup dialog opsi menu" onclick="closeModal('optionsOverlay')">&times;</button>
      </div>
      <p id="optPrice" style="font-weight:800; color:var(--brown); margin-bottom:12px;"></p>
      <div class="field" id="optTempWrap" style="display:none;">
        <label>Pilih Suhu</label>
        <div class="opt-group" id="optTempChips"></div>
      </div>
      <div class="field" id="optCupWrap" style="display:none;">
        <label>Pilihan Cup (jika Takeaway)</label>
        <div class="opt-group" id="optCupChips">
          <button type="button" class="chip active" data-cup="regular" aria-pressed="true">Cup Biasa (+Rp 0)</button>
          <button type="button" class="chip" data-cup="premium" aria-pressed="false">Cup Premium (+Rp 2.500)</button>
        </div>
      </div>
      <div class="field">
        <label>Jumlah</label>
        <div class="qty-row">
          <button type="button" class="qty-btn" id="optQtyMinus" aria-label="Kurangi jumlah">&minus;</button>
          <strong id="optQtyVal" style="font-size:16px; min-width:26px; text-align:center;" aria-live="polite">1</strong>
          <button type="button" class="qty-btn" id="optQtyPlus" aria-label="Tambah jumlah">+</button>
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
  <div class="overlay" id="checkoutOverlay" role="dialog" aria-modal="true" aria-labelledby="checkoutModalTitle">
    <div class="sheet">
      <div class="sheet-head">
        <h3 id="checkoutModalTitle">Keranjang &amp; Checkout Web</h3>
        <button type="button" class="close-x" aria-label="Tutup keranjang dan checkout" onclick="closeModal('checkoutOverlay')">&times;</button>
      </div>
      <div class="modal-error" id="checkoutError" role="alert"></div>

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
  <div class="overlay" id="authOverlay" role="dialog" aria-modal="true" aria-labelledby="authModalTitle">
    <div class="sheet">
      <div class="sheet-head">
        <h3 id="authModalTitle">Masuk Akun (Opsional)</h3>
        <button type="button" class="close-x" aria-label="Tutup dialog akun" onclick="closeModal('authOverlay')">&times;</button>
      </div>
      <div class="modal-error" id="authError" role="alert"></div>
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
        const sideWrap = document.getElementById('sideAuthActions');
        if (state.token && state.user) {
          const initials = String(state.user.name || 'P').trim().split(/\s+/).slice(0, 2).map(s => s[0]).join('').toUpperCase() || 'P';
          wrap.innerHTML =
            `<span class="pill-btn user-pill" title="${esc(state.user.name)}">${esc(state.user.name)}</span>` +
            `<button type="button" class="pill-btn" id="logoutBtn">Keluar</button>`;
          document.getElementById('logoutBtn').addEventListener('click', doLogout);
          if (sideWrap) {
            sideWrap.innerHTML =
              `<div class="side-user-chip" title="${esc(state.user.name)}"><div class="side-avatar">${esc(initials)}</div><span>${esc(state.user.name)}</span></div>` +
              `<button type="button" class="side-btn" data-side-logout><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg><span>Keluar</span></button>`;
            sideWrap.querySelector('[data-side-logout]').addEventListener('click', doLogout);
          }
        } else {
          wrap.innerHTML = `<button type="button" class="pill-btn" id="openAuthBtn">Masuk</button>`;
          document.getElementById('openAuthBtn').addEventListener('click', () => openModal('authOverlay'));
          if (sideWrap) {
            sideWrap.innerHTML =
              `<button type="button" class="side-btn" data-side-login><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg><span>Masuk Akun</span></button>`;
            sideWrap.querySelector('[data-side-login]').addEventListener('click', () => openModal('authOverlay'));
          }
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
        const sb = document.getElementById('sideOrdersBadge');
        if (sb) {
          sb.textContent = String(count);
          sb.style.display = count > 0 ? 'inline-block' : 'none';
        }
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
      const modalTriggers = new Map();
      function showModalError(elId, msg) {
        const el = document.getElementById(elId);
        if (!el) return;
        el.textContent = msg || '';
        el.classList.toggle('show', !!msg);
      }
      function updateOfflineBanner() {
        const banner = document.getElementById('offlineBanner');
        if (banner) banner.classList.toggle('show', navigator.onLine === false);
      }
      window.closeModal = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('open');
        const trigger = modalTriggers.get(id);
        modalTriggers.delete(id);
        if (trigger && typeof trigger.focus === 'function') trigger.focus();
      };
      function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        modalTriggers.set(id, document.activeElement);
        if (id === 'checkoutOverlay') showModalError('checkoutError', '');
        if (id === 'authOverlay') showModalError('authError', '');
        el.classList.add('open');
        const firstFocusable = el.querySelector('input:not([type="hidden"]):not(:disabled), button:not(.close-x):not(:disabled), textarea:not(:disabled)');
        if (firstFocusable) setTimeout(() => firstFocusable.focus(), 40);
      }
      document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const openModals = Array.from(document.querySelectorAll('.overlay.open'));
        if (openModals.length) closeModal(openModals[openModals.length - 1].id);
      });
      document.querySelectorAll('.overlay').forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
          if (e.target === overlay) closeModal(overlay.id);
        });
      });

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
          let errMsg = res.status >= 500
            ? 'Server sedang tidak dapat dijangkau. Coba muat ulang beberapa saat lagi.'
            : (data.message || 'Permintaan gagal (' + res.status + ')');
          if (res.status < 500 && data.errors) {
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
          const isActive = state.selectedCategory === name;
          return `<button type="button" class="chip${isActive ? ' active' : ''}" data-cat="${esc(name)}" aria-pressed="${isActive}">${esc(name)}</button>`;
        }).join('');
        row.querySelectorAll('.chip').forEach((btn) => {
          btn.addEventListener('click', () => {
            state.selectedCategory = btn.dataset.cat;
            renderCategories();
            renderMenus();
          });
        });
      }

      const CHECK_SVG = '<svg class="inline-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
      const CUP_SVG = '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/></svg>';

      function renderMenuSkeleton() {
        const grid = document.getElementById('menuGrid');
        if (!grid) return;
        grid.setAttribute('aria-busy', 'true');
        grid.innerHTML = Array.from({ length: 6 }, () => `
          <div class="menu-card skeleton-card" aria-hidden="true">
            <div class="menu-thumb-pad"><div class="skeleton sk-thumb"></div></div>
            <div class="menu-body">
              <div class="skeleton sk-line"></div>
              <div class="skeleton sk-line short"></div>
              <div class="sk-row">
                <div class="skeleton sk-pill"></div>
                <div class="skeleton sk-btn"></div>
              </div>
            </div>
          </div>`).join('');
      }

      function renderCatalogError(msg) {
        const grid = document.getElementById('menuGrid');
        if (!grid) return;
        grid.removeAttribute('aria-busy');
        grid.innerHTML = `
          <div class="empty-state" style="grid-column:1/-1;">
            <p style="font-weight:800;color:var(--ink);margin-bottom:6px;">Katalog menu gagal dimuat</p>
            <p style="margin-bottom:14px;">${esc(msg || 'Periksa koneksi internet Anda lalu coba muat ulang.')}</p>
            <button type="button" class="primary-btn" style="max-width:220px;" id="retryCatalogBtn">Coba Muat Ulang</button>
          </div>`;
        const retryBtn = document.getElementById('retryCatalogBtn');
        if (retryBtn) retryBtn.addEventListener('click', loadCatalog);
      }

      function renderMenus() {
        const grid = document.getElementById('menuGrid');
        grid.removeAttribute('aria-busy');
        const q = state.search.trim().toLowerCase();
        const filtered = state.menus.filter((m) => {
          const catOk = state.selectedCategory === 'Semua' || m.category_name === state.selectedCategory;
          const qOk = !q || (m.name || '').toLowerCase().includes(q) || (m.description || '').toLowerCase().includes(q);
          return catOk && qOk;
        });
        const countLbl = document.getElementById('menuCountLabel');
        if (countLbl) countLbl.textContent = filtered.length + ' menu tersedia';
        if (!filtered.length) {
          const hasFilter = !!q || state.selectedCategory !== 'Semua';
          grid.innerHTML = hasFilter
            ? `<div class="empty-state" style="grid-column:1/-1;">
                 <p style="font-weight:800;color:var(--ink);margin-bottom:6px;">Tidak ada menu yang cocok</p>
                 <p style="margin-bottom:14px;">Coba kata kunci lain atau hapus filter kategori yang aktif.</p>
                 <button type="button" class="primary-btn" style="max-width:230px;" id="resetMenuFilterBtn">Reset Pencarian &amp; Filter</button>
               </div>`
            : `<div class="empty-state" style="grid-column:1/-1;">Belum ada menu yang tersedia saat ini.</div>`;
          const resetBtn = document.getElementById('resetMenuFilterBtn');
          if (resetBtn) {
            resetBtn.addEventListener('click', () => {
              state.search = '';
              state.selectedCategory = 'Semua';
              document.getElementById('searchInput').value = '';
              renderCategories();
              renderMenus();
            });
          }
          return;
        }
        grid.innerHTML = filtered.map((m) => {
          const stock = Number(m.stock || 0);
          const unavailable = Number(m.is_available) === 0 || stock <= 0;
          const img = m.image_url || (m.image_urls && m.image_urls[0]) || '';
          const thumb = img
            ? `<img src="${esc(img)}" alt="${esc(m.name)}" loading="lazy" data-fallback-cup="1">`
            : `<span class="menu-placeholder">${CUP_SVG}</span>`;
          const drink = isDrink(m);
          const temps = drink ? ((Array.isArray(m.temperature_options) && m.temperature_options.length) ? m.temperature_options : ['hot', 'cold']) : [];
          const pills = [
            ...temps.map(t => `<span class="meta-pill">${t === 'hot' ? 'Panas' : 'Dingin'}</span>`),
            `<span class="meta-pill${unavailable || stock <= 5 ? ' low' : ''}">${unavailable ? 'Kosong' : 'Stok ' + stock}</span>`,
          ].join('');
          return `
            <article class="menu-card">
              <div class="menu-thumb-pad">
                <div class="menu-thumb">
                  ${thumb}
                  ${unavailable ? '<span class="sold-badge">KOSONG</span>' : ''}
                </div>
              </div>
              <div class="menu-body">
                <div class="menu-head-row">
                  <div class="menu-name">${esc(m.name)}</div>
                  <div class="menu-price">${rupiah(m.price)}</div>
                </div>
                ${m.description ? `<div class="menu-desc">${esc(m.description)}</div>` : ''}
                <div class="menu-meta-pills">${pills}</div>
                <div class="menu-foot">
                  <span class="stock-txt">${esc(m.category_name || 'Menu')}</span>
                  <button type="button" class="add-btn" data-id="${m.id}" ${unavailable ? 'disabled' : ''}>${unavailable ? 'Kosong' : '+ Tambah'}</button>
                </div>
              </div>
            </article>
          `;
        }).join('');
        grid.querySelectorAll('img[data-fallback-cup]').forEach((imgEl) => {
          imgEl.addEventListener('error', () => {
            const holder = document.createElement('span');
            holder.className = 'menu-placeholder';
            holder.innerHTML = CUP_SVG;
            imgEl.replaceWith(holder);
          }, { once: true });
        });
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
        renderDesktopCartAside(total);
      }

      function renderDesktopCartAside(total) {
        const list = document.getElementById('asideCartList');
        const subEl = document.getElementById('asideSubtotalText');
        const totEl = document.getElementById('asideTotalText');
        const cta = document.getElementById('asideCheckoutBtn');
        if (!list) return;
        document.querySelectorAll('#asideServiceSeg [data-aside-service]').forEach((b) => {
          b.classList.toggle('active', b.dataset.asideService === state.serviceType);
        });
        if (!state.cart.length) {
          list.innerHTML = `<div class="aside-empty">Keranjang masih kosong.<br>Pilih menu untuk mulai memesan tanpa login.</div>`;
        } else {
          const cupSm = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/></svg>';
          list.innerHTML = state.cart.map((line, idx) => {
            const m = state.menus.find((x) => Number(x.id) === Number(line.menu_item_id));
            const img = line.image_url || (m && (m.image_url || (m.image_urls && m.image_urls[0]))) || '';
            const opts = [];
            if (line.temperature) opts.push(line.temperature === 'hot' ? 'Panas' : 'Dingin');
            if (state.serviceType === 'takeaway' && line.is_drink && line.cup_type === 'premium') opts.push('Cup Premium');
            return `
              <div class="aside-item">
                <div class="aside-thumb">${img ? `<img src="${esc(img)}" alt="${esc(line.name)}">` : cupSm}</div>
                <div class="aside-info">
                  <div class="aside-name" title="${esc(line.name)}">${esc(line.name)}</div>
                  <div class="aside-sub">${rupiah(cartLineTotal(line))}${opts.length ? ' · ' + esc(opts.join(', ')) : ''}</div>
                </div>
                <div class="aside-qty">
                  <button type="button" aria-label="Kurangi jumlah" data-aside-dec="${idx}">&minus;</button>
                  <strong>${line.quantity}</strong>
                  <button type="button" aria-label="Tambah jumlah" data-aside-inc="${idx}">+</button>
                </div>
              </div>`;
          }).join('');
        }
        if (subEl) subEl.textContent = rupiah(total);
        if (totEl) totEl.textContent = rupiah(total);
        if (cta) cta.disabled = !state.cart.length;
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

          let statusSection = '';
          if (isPaid && !isCancel) {
            statusSection = `
                <div class="proof-box ok">
                  <strong>${CHECK_SVG}Pembayaran Terpenuhi (LUNAS)</strong><br>
                ${isDone ? 'Pesanan sudah selesai dan siap disajikan.' : 'Pesanan sudah masuk dapur/barista dan sedang diproses.'}
                Struk belanja resmi sudah tersedia di bawah ini.
                <div class="btn-row">
                  <a class="sec-btn green" href="${esc(receiptUrl)}" target="_blank" rel="noopener">Lihat / Unduh Struk</a>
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
                    <button type="button" class="sec-btn fill transfer-toggle-btn" data-order="${esc(o.order_number)}" data-token="${esc(o.receipt_token || '')}" data-done="1">${CHECK_SVG}Tandai Sudah Transfer</button>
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
        if (!state.menus.length) renderMenuSkeleton();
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
          renderCartBar();
        } catch (err) {
          const msg = err.message || 'Gagal memuat katalog menu.';
          if (!state.menus.length) renderCatalogError(msg);
          else showAlert(msg, true);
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
        const tabMenu = document.getElementById('tabMenuBtn');
        const tabOrders = document.getElementById('tabOrdersBtn');
        tabMenu.classList.toggle('active', tab === 'menu');
        tabOrders.classList.toggle('active', tab === 'orders');
        tabMenu.setAttribute('aria-pressed', String(tab === 'menu'));
        tabOrders.setAttribute('aria-pressed', String(tab === 'orders'));
        const sm = document.getElementById('sideTabMenuBtn');
        const so = document.getElementById('sideTabOrdersBtn');
        if (sm) sm.classList.toggle('active', tab === 'menu');
        if (so) so.classList.toggle('active', tab === 'orders');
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
        const sBadge = document.getElementById('sideTableBadge');
        if (sBadge) { sBadge.textContent = 'Meja ' + state.tableNumber; sBadge.style.display = 'inline-block'; }
      }

      document.getElementById('tabMenuBtn').addEventListener('click', () => setTab('menu'));
      document.getElementById('tabOrdersBtn').addEventListener('click', () => setTab('orders'));
      document.getElementById('quickOrdersBtn').addEventListener('click', () => setTab('orders'));
      if (document.getElementById('sideTabMenuBtn')) document.getElementById('sideTabMenuBtn').addEventListener('click', () => setTab('menu'));
      if (document.getElementById('sideTabOrdersBtn')) document.getElementById('sideTabOrdersBtn').addEventListener('click', () => setTab('orders'));
      const asideSeg = document.getElementById('asideServiceSeg');
      if (asideSeg) {
        asideSeg.addEventListener('click', (e) => {
          const btn = e.target.closest('[data-aside-service]');
          if (!btn) return;
          state.serviceType = btn.dataset.asideService;
          renderCartBar();
          if (document.getElementById('checkoutOverlay').classList.contains('open')) renderCheckout();
        });
      }
      const asideList = document.getElementById('asideCartList');
      if (asideList) {
        asideList.addEventListener('click', (e) => {
          const dec = e.target.closest('[data-aside-dec]');
          if (dec) {
            const i = Number(dec.dataset.asideDec);
            if (state.cart[i]) {
              if (state.cart[i].quantity <= 1) state.cart.splice(i, 1);
              else state.cart[i].quantity--;
              saveCart(); renderCartBar();
              if (document.getElementById('checkoutOverlay').classList.contains('open')) renderCheckout();
            }
            return;
          }
          const inc = e.target.closest('[data-aside-inc]');
          if (inc) {
            const i = Number(inc.dataset.asideInc);
            if (state.cart[i] && state.cart[i].quantity < 50) {
              state.cart[i].quantity++;
              saveCart(); renderCartBar();
              if (document.getElementById('checkoutOverlay').classList.contains('open')) renderCheckout();
            }
          }
        });
      }
      if (document.getElementById('asideCheckoutBtn')) {
        document.getElementById('asideCheckoutBtn').addEventListener('click', () => {
          renderCheckout();
          openModal('checkoutOverlay');
        });
      }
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
            image_url: m.image_url || (m.image_urls && m.image_urls[0]) || null,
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
          showModalError('checkoutError', 'Masukkan nomor meja untuk pesanan makan di tempat.');
          document.getElementById('coTable').focus();
          return;
        }
        if (!isDineIn && !customerName) {
          showModalError('checkoutError', 'Masukkan nama pelanggan untuk pesanan takeaway.');
          document.getElementById('coName').focus();
          return;
        }
        if (state.paymentMethod === 'bank_transfer' && !state.transferDestId) {
          showModalError('checkoutError', 'Pilih tujuan transfer yang tersedia.');
          return;
        }
        showModalError('checkoutError', '');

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
          showModalError('checkoutError', err.message || 'Gagal membuat pesanan.');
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
          showModalError('authError', err.message || 'Login gagal.');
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
          showModalError('authError', err.message || 'Registrasi gagal.');
        } finally {
          btn.disabled = false;
        }
      });

      // Init
      updateOfflineBanner();
      window.addEventListener('offline', updateOfflineBanner);
      window.addEventListener('online', () => {
        updateOfflineBanner();
        if (!state.menus.length) loadCatalog();
        if (state.activeTab === 'orders') loadOrders();
      });
      const offlineRetryBtn = document.getElementById('offlineRetryBtn');
      if (offlineRetryBtn) {
        offlineRetryBtn.addEventListener('click', () => {
          updateOfflineBanner();
          loadCatalog();
          if (state.activeTab === 'orders') loadOrders();
        });
      }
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
