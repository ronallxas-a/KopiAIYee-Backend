<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#F6E9D9">
  <title>Struk {{ $order->order_number }} — Kopi A/I</title>
  <link rel="stylesheet" href="/css/tokens.css?v=20261218">
  <style>
    :root {
      --bg: var(--kopi-cream-300);
      --paper: #FFFFFF;
      --ink: var(--kopi-ink-900);
      --muted: var(--kopi-muted-700);
      --brown: var(--kopi-brown-700);
      --border: var(--kopi-border-warm);
      --green: var(--status-ok-fg);
      --green-bg: var(--status-ok-bg);
      --orange: #9A3F06;
      --orange-bg: #FFF1E3;
      --red: var(--status-danger-fg);
      --red-bg: var(--status-danger-bg);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: var(--font-sans);
      background: var(--bg);
      color: var(--ink);
      padding: 18px 12px 32px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 14px;
      font-variant-numeric: tabular-nums;
    }
    button:focus-visible, a:focus-visible {
      outline: 2.5px solid var(--kopi-caramel-600);
      outline-offset: 2px;
    }
    .actions {
      width: 100%;
      max-width: 380px;
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .btn {
      flex: 1;
      min-width: 135px;
      min-height: 44px;
      border: none;
      border-radius: 999px;
      padding: 12px 16px;
      font-size: 13px;
      font-weight: 800;
      cursor: pointer;
      text-align: center;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .btn-primary { background: var(--brown); color: #fff; }
    .btn-secondary { background: #fff; color: var(--brown); border: 1.5px solid var(--brown); }
    .btn-ghost { background: transparent; color: var(--muted); border: 1px solid var(--border); flex: 0 0 auto; min-width: auto; }
    .receipt {
      width: 100%;
      max-width: 380px;
      background: var(--paper);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 20px 18px;
      box-shadow: 0 10px 28px rgba(33, 24, 18, 0.1);
      font-family: ui-monospace, "Cascadia Mono", "Consolas", "Courier New", monospace;
    }
    .center { text-align: center; }
    .brand { font-size: 20px; font-weight: 900; letter-spacing: 0.06em; }
    .sub { font-size: 11px; color: var(--muted); margin-top: 3px; }
    .badge {
      display: inline-block;
      margin-top: 10px;
      padding: 5px 12px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.04em;
    }
    .badge-paid { background: var(--green-bg); color: var(--green); }
    .badge-pending { background: var(--orange-bg); color: var(--orange); }
    .badge-cancel { background: var(--red-bg); color: var(--red); }
    .rule { border: none; border-top: 1px dashed #B9A896; margin: 12px 0; }
    .meta-row, .item-row, .tot-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 10px;
      font-size: 12px;
      line-height: 1.45;
      margin-bottom: 4px;
    }
    .meta-label { color: var(--muted); }
    .meta-val { font-weight: 700; text-align: right; }
    .item-name { font-weight: 700; }
    .item-sub { font-size: 11px; color: var(--muted); }
    .tot-row.grand { font-size: 16px; font-weight: 900; margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--ink); }
    .note-box {
      margin-top: 10px;
      padding: 9px 10px;
      border-radius: 10px;
      font-size: 11px;
      line-height: 1.45;
      background: #FAF5EE;
      border: 1px solid var(--border);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .footer { text-align: center; font-size: 11px; color: var(--muted); margin-top: 12px; line-height: 1.5; }
    @media print {
      @page { size: 80mm auto; margin: 4mm; }
      body { background: #fff; padding: 0; }
      .actions { display: none !important; }
      .receipt {
        max-width: 72mm;
        border: none;
        border-radius: 0;
        box-shadow: none;
        padding: 0;
      }
      .badge { border: 1px solid #000; background: #fff !important; color: #000 !important; }
      .note-box { background: #fff !important; border: 1px dashed #000; }
    }
  </style>
</head>
<body>
  @php
    $isPaid = ($order->payment_status ?? '') === 'paid';
    $isCancelled = ($order->order_status ?? '') === 'cancelled' || ($order->payment_status ?? '') === 'cancelled';
    $isCompleted = ($order->order_status ?? '') === 'completed';
    $isTransfer = ($order->payment_method ?? '') === 'bank_transfer';
    $createdWib = $order->created_at ? \Carbon\Carbon::parse($order->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-';
    $paidWib = $order->paid_at ? \Carbon\Carbon::parse($order->paid_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : null;
    $statusLabel = $isCancelled
        ? 'PESANAN DIBATALKAN'
        : ($isCompleted
            ? 'STRUK LUNAS · SELESAI'
            : ($isPaid
                ? 'STRUK BELANJA · LUNAS'
                : ($isTransfer
                    ? ($order->transfer_confirmed ? 'BUKTI PESANAN · SUDAH TRANSFER' : 'BUKTI PESANAN · BELUM TRANSFER')
                    : 'BUKTI PESANAN · BAYAR DI KASIR')));
    $badgeClass = $isCancelled ? 'badge-cancel' : ($isPaid ? 'badge-paid' : 'badge-pending');
    $serviceLabel = ($order->service_type ?? '') === 'dine_in'
        ? ('Makan di Tempat' . (!empty($order->table_number) ? ' · Meja ' . $order->table_number : ''))
        : 'Takeaway';
    $payMethodLabel = $isTransfer
        ? ('Transfer' . (!empty($order->transfer_destination->provider) ? ' (' . strtoupper(str_replace('_', ' ', $order->transfer_destination->provider)) . ')' : ''))
        : 'Bayar di Kasir (Tunai)';
    $rupiah = static fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
  @endphp

  <div class="actions">
    @if(!empty($autoPrint))
      <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Struk</button>
    @endif
    @if($isPaid)
      <button type="button" class="btn {{ !empty($autoPrint) ? 'btn-secondary' : 'btn-primary' }}" id="downloadPngBtn">Unduh Struk (PNG)</button>
    @endif
    <a href="/order" class="btn btn-ghost">Kembali</a>
  </div>

  <main class="receipt" id="receiptSheet">
    <div class="center">
      <div class="brand">KOPI A/I YEE</div>
      <div class="sub">{{ $isPaid ? 'Struk Pembayaran Resmi' : 'Bukti Antrean Pesanan' }}</div>
      <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
    </div>

    <hr class="rule">

    <div class="meta-row"><span class="meta-label">No. Pesanan</span><span class="meta-val">{{ $order->order_number }}</span></div>
    <div class="meta-row"><span class="meta-label">Waktu Pesan</span><span class="meta-val">{{ $createdWib }}</span></div>
    @if($paidWib)
      <div class="meta-row"><span class="meta-label">Waktu Lunas</span><span class="meta-val">{{ $paidWib }}</span></div>
    @endif
    <div class="meta-row"><span class="meta-label">Layanan</span><span class="meta-val">{{ $serviceLabel }}</span></div>
    <div class="meta-row"><span class="meta-label">Pelanggan</span><span class="meta-val">{{ $order->customer_name ?: '-' }}</span></div>
    @if(!empty($order->cashier_name))
      <div class="meta-row"><span class="meta-label">Kasir</span><span class="meta-val">{{ $order->cashier_name }}</span></div>
    @endif
    <div class="meta-row"><span class="meta-label">Pembayaran</span><span class="meta-val">{{ $payMethodLabel }}</span></div>
    @if($isTransfer && !empty($order->transfer_destination))
      <div class="meta-row"><span class="meta-label">Tujuan</span><span class="meta-val">{{ $order->transfer_destination->account_number }} ({{ $order->transfer_destination->account_name }})</span></div>
    @endif
    @if($isTransfer)
      <div class="meta-row">
        <span class="meta-label">Status Transfer</span>
        <span class="meta-val">{{ $isPaid ? 'Terverifikasi Kasir' : ($order->transfer_confirmed ? 'Sudah Transfer (Menunggu Kasir)' : 'Belum Selesai Transfer') }}</span>
      </div>
    @endif

    <hr class="rule">

    @foreach($order->items as $item)
      @php
        $extras = [];
        if (!empty($item->temperature)) $extras[] = $item->temperature === 'hot' ? 'Panas' : 'Dingin';
        if (!empty($item->cup_type)) $extras[] = $item->cup_type === 'premium' ? 'Cup Premium' : 'Cup Biasa';
        if (!empty($item->is_free_reward)) $extras[] = 'Gratis Koin';
      @endphp
      <div class="item-row">
        <div>
          <div class="item-name">{{ $item->item_name_snapshot }}</div>
          <div class="item-sub">
            {{ $item->quantity }} &times; {{ $rupiah($item->unit_price) }}
            @if(!empty($extras)) · {{ implode(' · ', $extras) }} @endif
          </div>
          @if(!empty($item->item_notes))
            <div class="item-sub">Catatan: {{ $item->item_notes }}</div>
          @endif
        </div>
        <div class="meta-val">{{ $rupiah($item->line_total) }}</div>
      </div>
    @endforeach

    @if(!empty($order->notes))
      <div class="note-box"><strong>Catatan:</strong> {{ $order->notes }}</div>
    @endif

    <hr class="rule">

    <div class="tot-row"><span class="meta-label">Subtotal</span><span>{{ $rupiah($order->subtotal) }}</span></div>
    @if((float) ($order->discount_amount ?? 0) > 0)
      <div class="tot-row"><span class="meta-label">Diskon</span><span>-{{ $rupiah($order->discount_amount) }}</span></div>
    @endif
    <div class="tot-row grand"><span>TOTAL</span><span>{{ $rupiah($order->total_amount) }}</span></div>

    @if(!$isPaid && !$isCancelled)
      <div class="note-box">
        @if($isTransfer)
          {{ $order->transfer_confirmed
            ? 'Anda sudah menandai transfer selesai. Tunjukkan bukti ini ke kasir; struk resmi dapat diunduh setelah kasir mengonfirmasi.'
            : 'Transfer belum ditandai selesai. Selesaikan transfer terlebih dahulu lalu konfirmasi pada halaman pesanan.' }}
        @else
          Tunjukkan bukti pesanan ini ke kasir untuk melakukan pembayaran tunai. Struk resmi dapat diunduh setelah lunas.
        @endif
      </div>
    @endif

    <div class="footer">
      Terima kasih telah memesan di Kopi A/I Yee.<br>
      Simpan struk ini sebagai bukti transaksi Anda.
    </div>
  </main>

  <script>
    (function () {
      const ORDER = @json($order);
      const AUTO_PRINT = @json((bool) $autoPrint);

      function rupiah(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
      }

      function wrapText(ctx, text, maxWidth) {
        const words = String(text || '').split(/\s+/);
        const lines = [];
        let current = '';
        for (const w of words) {
          const next = current ? current + ' ' + w : w;
          if (ctx.measureText(next).width > maxWidth && current) {
            lines.push(current);
            current = w;
          } else {
            current = next;
          }
        }
        if (current) lines.push(current);
        return lines.length ? lines : [''];
      }

      function downloadReceiptPng() {
        const width = 640;
        const pad = 36;
        const inner = width - pad * 2;
        const probe = document.createElement('canvas').getContext('2d');
        const rows = [];
        const addCenter = (text, size, bold, color) => rows.push({ kind: 'center', text, size, bold, color: color || '#1C1612', gap: size + 10 });
        const addPair = (left, right, size, bold) => rows.push({ kind: 'pair', left, right, size: size || 20, bold: !!bold, gap: (size || 20) + 12 });
        const addRule = () => rows.push({ kind: 'rule', gap: 22 });

        addCenter('KOPI A/I YEE', 30, true, '#1C1612');
        addCenter('STRUK BELANJA RESMI · LUNAS', 18, true, '#1E6E33');
        addRule();
        addPair('No. Pesanan', ORDER.order_number || '-', 19, true);
        addPair('Layanan', ORDER.service_type === 'dine_in' ? ('Makan di Tempat' + (ORDER.table_number ? ' · Meja ' + ORDER.table_number : '')) : 'Takeaway', 18);
        addPair('Pelanggan', ORDER.customer_name || '-', 18);
        if (ORDER.cashier_name) {
          addPair('Kasir', ORDER.cashier_name, 18);
        }
        addPair('Pembayaran', ORDER.payment_method === 'bank_transfer' ? 'Transfer (Lunas)' : 'Bayar di Kasir (Lunas)', 18);
        addRule();

        probe.font = 'bold 19px monospace';
        for (const it of (ORDER.items || [])) {
          const extras = [];
          if (it.temperature) extras.push(it.temperature === 'hot' ? 'Panas' : 'Dingin');
          if (it.cup_type) extras.push(it.cup_type === 'premium' ? 'Cup Premium' : 'Cup Biasa');
          const titleLines = wrapText(probe, it.item_name_snapshot || 'Menu', inner - 170);
          titleLines.forEach((line, idx) => {
            addPair(line, idx === 0 ? rupiah(it.line_total) : '', 19, true);
          });
          const sub = `${it.quantity} x ${rupiah(it.unit_price)}` + (extras.length ? ' · ' + extras.join(' · ') : '');
          rows.push({ kind: 'left', text: sub, size: 16, color: '#6C5A4E', gap: 24 });
        }

        addRule();
        addPair('Subtotal', rupiah(ORDER.subtotal), 19);
        if (Number(ORDER.discount_amount || 0) > 0) {
          addPair('Diskon', '-' + rupiah(ORDER.discount_amount), 19);
        }
        addPair('TOTAL BAYAR', rupiah(ORDER.total_amount), 24, true);
        addRule();
        addCenter('Terima kasih telah memesan di Kopi A/I Yee', 16, false, '#6C5A4E');

        const height = pad * 2 + rows.reduce((sum, r) => sum + r.gap, 0) + 12;
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, width, height);

        let y = pad + 24;
        for (const r of rows) {
          if (r.kind === 'rule') {
            ctx.strokeStyle = '#B9A896';
            ctx.setLineDash([6, 6]);
            ctx.beginPath();
            ctx.moveTo(pad, y - 6);
            ctx.lineTo(width - pad, y - 6);
            ctx.stroke();
            ctx.setLineDash([]);
          } else if (r.kind === 'center') {
            ctx.font = `${r.bold ? 'bold ' : ''}${r.size}px monospace`;
            ctx.fillStyle = r.color;
            ctx.textAlign = 'center';
            ctx.fillText(r.text, width / 2, y);
          } else if (r.kind === 'left') {
            ctx.font = `${r.size}px monospace`;
            ctx.fillStyle = r.color;
            ctx.textAlign = 'left';
            ctx.fillText(r.text, pad, y);
          } else if (r.kind === 'pair') {
            ctx.font = `${r.bold ? 'bold ' : ''}${r.size}px monospace`;
            ctx.fillStyle = '#1C1612';
            ctx.textAlign = 'left';
            ctx.fillText(r.left, pad, y);
            ctx.textAlign = 'right';
            ctx.fillText(r.right, width - pad, y);
          }
          y += r.gap;
        }

        const link = document.createElement('a');
        link.download = `Struk-${ORDER.order_number || 'KopiAI'}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
      }

      const dlBtn = document.getElementById('downloadPngBtn');
      if (dlBtn) dlBtn.addEventListener('click', downloadReceiptPng);

      const params = new URLSearchParams(window.location.search);
      if (params.get('download') === '1' && dlBtn) {
        window.addEventListener('load', () => setTimeout(downloadReceiptPng, 200));
      } else if (AUTO_PRINT) {
        window.addEventListener('load', () => setTimeout(() => window.print(), 250));
      }
    })();
  </script>
</body>
</html>
