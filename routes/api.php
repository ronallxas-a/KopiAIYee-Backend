<?php

use App\Models\User;
use App\Support\OrderReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;


$coinMinOrderRupiah = 100000;
$coinsPerThreshold = 10;
$rupiahPerCoin = 1000;

$calculateMenuRewardCoinCost = static function (float $price) use ($rupiahPerCoin): int {
    return max(1, (int) ceil(max(0.0, $price) / $rupiahPerCoin));
};

$calculateOrderCoinsEarned = static function (float $totalAmount, string $channel) use ($coinMinOrderRupiah, $coinsPerThreshold): int {
    if ($channel !== 'app' || $totalAmount < $coinMinOrderRupiah) return 0;
    return ((int) floor($totalAmount / $coinMinOrderRupiah)) * $coinsPerThreshold;
};

$resolveAuthChannel = static function (Request $request): string {
    $explicit = strtolower(trim((string) ($request->input('channel') ?? $request->header('X-Client-Channel', ''))));
    if ($explicit === 'web') return 'web';
    $refererPath = (string) parse_url((string) $request->header('Referer', ''), PHP_URL_PATH);
    if ($explicit !== 'app' && ($refererPath === '/' || str_starts_with($refererPath, '/order') || str_starts_with($refererPath, '/qr'))) {
        return 'web';
    }
    return 'app';
};

$resolveOrderChannel = static function (Request $request): string {
    $token = $request->user()?->currentAccessToken();
    $tokenName = ($token && isset($token->name)) ? (string) $token->name : null;
    if ($tokenName === 'web-order') return 'web';
    $explicit = strtolower(trim((string) ($request->input('order_channel') ?? $request->query('channel') ?? $request->header('X-Client-Channel', ''))));
    if ($explicit === 'web') return 'web';
    return 'app';
};

$denyUnlessRole = function (Request $request, array $roles) {
    if (!$request->user() || !in_array($request->user()->role, $roles, true)) {
        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki izin untuk tindakan ini.',
        ], 403);
    }
    return null;
};

$decodeMenuImageUrls = function ($raw, ?string $fallback = null): array {
    $urls = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
    $urls = array_values(array_filter($urls, 'is_string'));
    if ($urls === [] && $fallback) $urls = [$fallback];
    return array_values(array_slice($urls, 0, 5));
};

$isVercelBlobUrl = static function (?string $url): bool {
    if (blank($url)) return false;
    $host = parse_url($url, PHP_URL_HOST);
    return is_string($host) && str_ends_with($host, '.public.blob.vercel-storage.com');
};

$deleteVercelBlobUrl = static function (string $url): bool {
    $token = (string) config('services.vercel_blob.token', '');
    if ($token === '') return false;
    try {
        return Http::withToken($token)
            ->withHeaders(['x-api-version' => '7'])
            ->timeout(10)
            ->post('https://blob.vercel-storage.com/delete', ['urls' => [$url]])
            ->successful();
    } catch (Throwable) {
        return false;
    }
};

$deleteUnreferencedMenuImage = function (?string $url) use ($decodeMenuImageUrls, $isVercelBlobUrl, $deleteVercelBlobUrl): bool {
    if (blank($url)) return false;

    if ($isVercelBlobUrl($url)) {
        $rows = DB::table('menu_items')->get(['image_url', 'image_urls']);
        foreach ($rows as $row) {
            if (in_array($url, $decodeMenuImageUrls($row->image_urls, $row->image_url), true)) return false;
        }
        return $deleteVercelBlobUrl($url);
    }

    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || !str_starts_with($path, '/storage/menus/')) return false;
    $filename = basename($path);
    if ($filename === '' || $filename === '.' || $filename === '..' || str_contains($filename, '..')) return false;

    $rows = DB::table('menu_items')->get(['image_url', 'image_urls']);
    foreach ($rows as $row) {
        $urls = $decodeMenuImageUrls($row->image_urls, $row->image_url);
        foreach ($urls as $usedUrl) {
            if (basename((string) parse_url($usedUrl, PHP_URL_PATH)) === $filename) return false;
        }
    }

    $relativePath = 'menus/' . $filename;
    if (!Storage::disk('public')->exists($relativePath)) return false;
    return Storage::disk('public')->delete($relativePath);
};

$handleMenuImageUpload = function (Request $request) use ($denyUnlessRole, $decodeMenuImageUrls, $deleteUnreferencedMenuImage, $deleteVercelBlobUrl) {
    if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;

    $data = $request->validate([
        'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        'menu_id' => ['sometimes', 'integer', 'min:1'],
        'position' => ['sometimes', 'integer', 'min:0', 'max:4'],
    ]);

    if (isset($data['menu_id']) && !DB::table('menu_items')->where('id', $data['menu_id'])->whereNull('deleted_at')->exists()) {
        return response()->json(['success' => false, 'message' => 'Menu aktif tidak ditemukan.'], 404);
    }

    $file = $request->file('image');
    $blobToken = (string) config('services.vercel_blob.token', '');
    $path = null;
    $uploadedBlobUrl = null;

    if ($blobToken !== '') {
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false) {
            return response()->json(['success' => false, 'message' => 'Foto menu gagal dibaca.'], 500);
        }
        $blobPath = 'menus/' . Str::random(32) . '.' . $ext;
        try {
            $upload = Http::withToken($blobToken)
                ->withHeaders([
                    'x-api-version' => '7',
                    'x-add-random-suffix' => '1',
                    'x-content-type' => $mime,
                ])
                ->timeout(20)
                ->withBody($bytes, $mime)
                ->put('https://blob.vercel-storage.com/' . $blobPath);
            $uploadedBlobUrl = $upload->successful() ? $upload->json('url') : null;
        } catch (Throwable) {
            $uploadedBlobUrl = null;
        }
        if (!is_string($uploadedBlobUrl) || $uploadedBlobUrl === '') {
            return response()->json(['success' => false, 'message' => 'Foto menu gagal disimpan.'], 500);
        }
        $imageUrl = $uploadedBlobUrl;
    } else {
        $path = $file->store('menus', 'public');
        if (!$path) return response()->json(['success' => false, 'message' => 'Foto menu gagal disimpan.'], 500);
        $imageUrl = rtrim($request->getSchemeAndHttpHost(), '/') . '/storage/' . ltrim($path, '/');
    }

    if (!isset($data['menu_id'])) {
        return response()->json([
            'success' => true,
            'message' => 'Foto menu berhasil diunggah.',
            'data' => ['image_url' => $imageUrl],
        ], 201);
    }

    try {
        $replacement = DB::transaction(function () use ($data, $imageUrl, $decodeMenuImageUrls) {
            $menu = DB::table('menu_items')->where('id', $data['menu_id'])->whereNull('deleted_at')->lockForUpdate()->first(['id', 'image_url', 'image_urls']);
            if (!$menu) throw ValidationException::withMessages(['menu_id' => ['Menu aktif tidak ditemukan.']]);

            $oldUrls = $decodeMenuImageUrls($menu->image_urls, $menu->image_url);
            $urls = $oldUrls;
            $position = (int) ($data['position'] ?? 0);
            if ($position > count($urls) || ($position === count($urls) && count($urls) >= 5)) {
                throw ValidationException::withMessages(['position' => ['Posisi foto tidak valid. Galeri maksimal berisi lima foto.']]);
            }
            if ($position === count($urls)) $urls[] = $imageUrl;
            else $urls[$position] = $imageUrl;
            $urls = array_values($urls);

            DB::table('menu_items')->where('id', $menu->id)->update([
                'image_url' => $urls[0] ?? null,
                'image_urls' => json_encode($urls),
                'updated_at' => now(),
            ]);
            return ['old_urls' => $oldUrls, 'image_urls' => $urls];
        });
    } catch (Throwable $error) {
        if ($uploadedBlobUrl !== null) $deleteVercelBlobUrl($uploadedBlobUrl);
        elseif ($path !== null) Storage::disk('public')->delete($path);
        throw $error;
    }

    foreach ($replacement['old_urls'] as $oldUrl) {
        if (!in_array($oldUrl, $replacement['image_urls'], true)) $deleteUnreferencedMenuImage($oldUrl);
    }

    return response()->json([
        'success' => true,
        'message' => 'Foto menu berhasil diganti.',
        'data' => ['image_url' => $replacement['image_urls'][0] ?? null, 'image_urls' => $replacement['image_urls']],
    ], 200);
};

$createAdminMenuItem = function (Request $request) use ($denyUnlessRole) {
    if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
    $data = $request->validate([
        'category_id' => ['required', 'integer', 'exists:categories,id'],
        'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string'],
        'price' => ['required', 'numeric', 'min:0'], 'stock' => ['required', 'integer', 'min:0'],
        'image_url' => ['nullable', 'url', 'max:500'],
        'image_urls' => ['nullable', 'array', 'max:5'], 'image_urls.*' => ['url', 'max:500'],
        'discount_percent' => ['sometimes', 'integer', 'min:0', 'max:100'],
        'is_available' => ['sometimes', 'boolean'], 'is_featured' => ['sometimes', 'boolean'],
        'temperature_options' => ['nullable', 'array'], 'temperature_options.*' => ['in:hot,cold'],
    ]);
    $data['name'] = trim($data['name']);
    if (!DB::table('categories')->where('id', $data['category_id'])->where('is_active', 1)->exists()) {
        return response()->json(['success' => false, 'message' => 'Kategori tidak aktif atau tidak ditemukan.'], 422);
    }
    $imageUrls = array_values(array_slice($data['image_urls'] ?? [], 0, 5));
    $primaryImage = $data['image_url'] ?? ($imageUrls[0] ?? null);
    if ($imageUrls === [] && $primaryImage) $imageUrls = [$primaryImage];

    $id = DB::transaction(function () use ($request, $data, $imageUrls, $primaryImage) {
        $id = DB::table('menu_items')->insertGetId([
            'category_id' => $data['category_id'], 'name' => $data['name'], 'description' => $data['description'] ?? null,
            'price' => $data['price'], 'discount_percent' => $data['discount_percent'] ?? 0,
            'stock' => $data['stock'], 'image_url' => $primaryImage, 'image_urls' => json_encode($imageUrls),
            'is_available' => $data['is_available'] ?? true, 'is_featured' => $data['is_featured'] ?? false,
            'temperature_options' => json_encode($data['temperature_options'] ?? []), 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ((int) $data['stock'] > 0) {
            DB::table('stock_movements')->insert([
                'menu_item_id' => $id, 'user_id' => $request->user()->id, 'order_id' => null,
                'movement_type' => 'adjustment', 'quantity_change' => (int) $data['stock'],
                'stock_before' => 0, 'stock_after' => (int) $data['stock'],
                'note' => 'Stok awal menu baru', 'created_at' => now(),
            ]);
        }
        return $id;
    });
    return response()->json(['success' => true, 'message' => 'Menu berhasil ditambahkan.', 'id' => $id], 201);
};

$updateAdminMenuItem = function (Request $request, int $menuId) use ($denyUnlessRole, $decodeMenuImageUrls, $deleteUnreferencedMenuImage) {
    if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
    $data = $request->validate([
        'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
        'name' => ['sometimes', 'required', 'string', 'max:150'], 'description' => ['sometimes', 'nullable', 'string'],
        'price' => ['sometimes', 'required', 'numeric', 'min:0'], 'stock' => ['sometimes', 'required', 'integer', 'min:0'],
        'image_url' => ['sometimes', 'nullable', 'url', 'max:500'],
        'image_urls' => ['sometimes', 'array', 'max:5'], 'image_urls.*' => ['url', 'max:500'],
        'discount_percent' => ['sometimes', 'integer', 'min:0', 'max:100'],
        'is_available' => ['sometimes', 'boolean'], 'is_featured' => ['sometimes', 'boolean'],
        'temperature_options' => ['sometimes', 'nullable', 'array'], 'temperature_options.*' => ['in:hot,cold'],
    ]);
    if (array_key_exists('name', $data)) $data['name'] = trim($data['name']);
    if (array_key_exists('temperature_options', $data)) $data['temperature_options'] = json_encode($data['temperature_options'] ?? []);
    if (array_key_exists('image_urls', $data)) {
        $data['image_urls'] = array_values(array_slice($data['image_urls'] ?? [], 0, 5));
        $data['image_url'] = $data['image_urls'][0] ?? ($data['image_url'] ?? null);
        $data['image_urls'] = json_encode($data['image_urls']);
    } elseif (array_key_exists('image_url', $data)) {
        $data['image_urls'] = json_encode($data['image_url'] ? [$data['image_url']] : []);
    }
    if (isset($data['category_id']) && !DB::table('categories')->where('id', $data['category_id'])->where('is_active', 1)->exists()) {
        return response()->json(['success' => false, 'message' => 'Kategori tidak aktif atau tidak ditemukan.'], 422);
    }

    $result = DB::transaction(function () use ($request, $menuId, $data, $decodeMenuImageUrls) {
        $menu = DB::table('menu_items')->where('id', $menuId)->whereNull('deleted_at')->lockForUpdate()->first();
        if (!$menu) return null;
        $oldUrls = $decodeMenuImageUrls($menu->image_urls, $menu->image_url);
        $oldStock = (int) $menu->stock;
        $newStock = array_key_exists('stock', $data) ? (int) $data['stock'] : $oldStock;
        $updates = $data + ['updated_at' => now()];
        DB::table('menu_items')->where('id', $menuId)->whereNull('deleted_at')->update($updates);
        if ($newStock !== $oldStock) {
            DB::table('stock_movements')->insert([
                'menu_item_id' => $menuId, 'user_id' => $request->user()->id, 'order_id' => null,
                'movement_type' => 'adjustment', 'quantity_change' => $newStock - $oldStock,
                'stock_before' => $oldStock, 'stock_after' => $newStock,
                'note' => 'Penyesuaian stok oleh Admin Utama', 'created_at' => now(),
            ]);
        }
        if (array_key_exists('image_url', $data) || array_key_exists('image_urls', $data)) {
            $newImageUrl = array_key_exists('image_url', $data) ? $data['image_url'] : ($data['image_urls'][0] ?? null);
            $newImageUrls = array_key_exists('image_urls', $data)
                ? $decodeMenuImageUrls($data['image_urls'])
                : ($newImageUrl ? [$newImageUrl] : []);
            return ['old_urls' => $oldUrls, 'new_urls' => $newImageUrls];
        }
        return ['old_urls' => [], 'new_urls' => []];
    });
    if ($result === null) return response()->json(['success' => false, 'message' => 'Menu tidak ditemukan.'], 404);
    foreach ($result['old_urls'] as $oldUrl) {
        if (!in_array($oldUrl, $result['new_urls'], true)) $deleteUnreferencedMenuImage($oldUrl);
    }
    return response()->json(['success' => true, 'message' => 'Menu berhasil diperbarui.']);
};

// Harus dipanggil di dalam DB::transaction(). Row tunggal ini menyelaraskan semua mutasi stok.
$assertInventoryUnlocked = function () {
    $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
    if ($lock && !empty($lock->active_stock_opname_id)) {
        throw ValidationException::withMessages([
            'stock_opname' => ['Mutasi stok manual sedang dikunci sementara (pesanan tetap berjalan) karena Stock Opname aktif. Selesaikan atau tolak opname terlebih dahulu.'],
        ]);
    }
    return $lock;
};

$assertBusinessDayOpen = function (?string $date = null) {
    // Use the same mutex as stock opname and daily closing. This prevents a
    // sale/restock/expense that passed the date check from writing after a
    // closing snapshot commits concurrently.
    DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
    $date = $date ?? now('Asia/Jakarta')->toDateString();
    if (DB::table('daily_closings')->where('business_date', $date)->where('financial_status', 'closed')->exists()) {
        throw ValidationException::withMessages(['business_date' => ['Tanggal operasional tersebut sudah ditutup. Catatan keuangan tidak dapat ditambahkan ke tanggal yang telah ditutup.']]);
    }
};

// Pemakaian stok dicatat satu kali ketika pesanan diproses setelah kasir mengonfirmasi pembayaran.
$deductOrderInventory = function (int $orderId, int $userId, string $orderNumber) use ($assertInventoryUnlocked, $assertBusinessDayOpen) {
    $assertBusinessDayOpen();
    // Business-day guard above holds the inventory mutex; sales remain allowed during opname.
    $items = DB::table('order_items')->where('order_id', $orderId)->orderBy('id')->get();
    $needs = [];
    $recipeSnapshots = [];
    $itemCosts = [];

    foreach ($items as $item) {
        $menu = DB::table('menu_items')->where('id', $item->menu_item_id)->first(['id', 'name', 'recipe_status']);
        $recipe = DB::table('menu_recipe_ingredients as r')->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')
            ->where('r.menu_item_id', $item->menu_item_id)->orderBy('i.id')
            ->get(['i.id as ingredient_id', 'i.name', 'i.unit', 'i.unit_cost', 'i.cost_verified_at', 'i.is_active', 'r.quantity_per_serving']);
        if (!$menu || $recipe->isEmpty() || $recipe->contains(fn ($line) => !(bool) $line->is_active) || ($menu->recipe_status ?? 'pending') !== 'validated') {
            throw ValidationException::withMessages(['inventory' => ['Resep menu ' . ($menu->name ?? $item->item_name_snapshot) . ' belum lengkap atau belum divalidasi cafe. Pesanan belum dapat diproses.']]);
        }
        $snapshotLines = [];
        $itemCost = 0.0;
        $itemCostVerified = true;
        foreach ($recipe as $line) {
            $qty = round((float) $line->quantity_per_serving * (int) $item->quantity, 3);
            $lineCost = round($qty * (float) $line->unit_cost, 2);
            $id = (int) $line->ingredient_id;
            $needs[$id] = ($needs[$id] ?? 0.0) + $qty;
            $snapshotLines[] = ['ingredient_id' => $id, 'name' => $line->name, 'unit' => $line->unit,
                'quantity_per_serving' => (float) $line->quantity_per_serving, 'quantity_used' => $qty,
                'unit_cost' => (float) $line->unit_cost, 'line_cost' => $lineCost,
                'cost_verified' => !empty($line->cost_verified_at)];
            if (empty($line->cost_verified_at)) $itemCostVerified = false;
            $itemCost += $lineCost;
        }
        $recipeSnapshots[$item->id] = json_encode($snapshotLines, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $itemCosts[$item->id] = round($itemCost, 2);
    }

    $ingredients = DB::table('ingredients')->whereIn('id', array_keys($needs))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    foreach ($needs as $ingredientId => $required) {
        $ingredient = $ingredients->get($ingredientId);
        if (!$ingredient || !(bool) $ingredient->is_active || (float) $ingredient->current_stock + 0.000001 < $required) {
            $name = $ingredient->name ?? 'bahan baku';
            throw ValidationException::withMessages(['inventory' => ["Stok {$name} tidak cukup untuk memproses pesanan {$orderNumber}."]]);
        }
    }

    $now = now('Asia/Jakarta');
    foreach ($needs as $ingredientId => $required) {
        $ingredient = $ingredients->get($ingredientId);
        $before = (float) $ingredient->current_stock;
        $after = round($before - $required, 3);
        DB::table('ingredients')->where('id', $ingredientId)->update(['current_stock' => $after, 'stock_verified_at' => null, 'updated_at' => $now]);
        DB::table('ingredient_stock_movements')->insert([
            'ingredient_id' => $ingredientId, 'user_id' => $userId, 'order_id' => $orderId,
            'stock_opname_id' => null, 'movement_type' => 'sale', 'quantity_change' => -$required,
            'stock_before' => $before, 'stock_after' => $after, 'unit_cost' => $ingredient->unit_cost,
            'note' => 'Pemakaian resep pesanan ' . $orderNumber, 'created_at' => $now,
        ]);
    }
    foreach ($items as $item) {
        DB::table('order_items')->where('id', $item->id)->update([
            'unit_hpp_snapshot' => round(($itemCosts[$item->id] ?? 0) / max(1, (int) $item->quantity), 2),
            'total_hpp_snapshot' => $itemCosts[$item->id] ?? 0,
            'recipe_snapshot' => $recipeSnapshots[$item->id] ?? '[]',
        ]);
    }
};

$loadOrders = function (?int $customerUserId = null, bool $staffView = false, string $baseUrl = '') {
    $latestPaymentIds = DB::table('payments')->select('order_id')->selectRaw('MAX(id) as payment_id')->groupBy('order_id');
    $latestPayments = DB::table('payments as payment')
        ->joinSub($latestPaymentIds, 'latest', fn ($join) => $join->on('latest.payment_id', '=', 'payment.id'))
        ->select('payment.order_id', 'payment.method', 'payment.paid_at', 'payment.provider_payload');
    $query = DB::table('orders as o')
        ->leftJoinSub($latestPayments, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
        ->leftJoin('users as creator', 'creator.id', '=', 'o.created_by')
        ->select([
            'o.id', 'o.order_number', 'o.user_id', 'o.created_by',
            'o.customer_name', 'o.customer_phone', 'o.service_type',
            'o.table_number', 'o.notes', 'o.subtotal', 'o.service_fee',
            'o.discount_amount', 'o.total_amount', 'o.order_status',
            'o.payment_status', 'o.order_channel', 'o.coins_earned',
            'o.coins_spent', 'o.coin_discount_amount', 'o.coin_reward_type',
            'o.coin_reward_summary', 'o.created_at', 'p.method as payment_method',
            'p.paid_at', 'p.provider_payload',
            'creator.name as created_by_name',
        ])
        ->orderByDesc('o.created_at');

    if ($customerUserId !== null) {
        $query->where('o.user_id', $customerUserId);
    }
    if ($staffView) {
        $query->where('o.order_status', '<>', 'cancelled');
    }

    $orders = $query->limit(100)->get();
    $orderIds = $orders->pluck('id')->all();
    $itemsByOrder = $orderIds === []
        ? collect()
        : DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->orderBy('id')
            ->get([
                'order_id', 'id', 'menu_item_id', 'item_name_snapshot', 'unit_price',
                'quantity', 'line_total', 'item_notes', 'temperature',
                'cup_type', 'cup_extra', 'discount_percent', 'discount_amount',
                'is_free_reward',
            ])
            ->groupBy('order_id');

    return $orders->map(function ($order) use ($itemsByOrder, $baseUrl) {
        $transferMeta = OrderReceipt::parseTransferPayload($order->provider_payload ?? null);
        $order->transfer_confirmed = $transferMeta['transfer_confirmed'];
        $order->transfer_confirmed_at = $transferMeta['transfer_confirmed_at'];
        $order->transfer_proof_note = $transferMeta['transfer_proof_note'];
        $order->receipt_token = OrderReceipt::token((int) $order->id, (string) $order->order_number);
        $order->receipt_url = OrderReceipt::url($baseUrl, (int) $order->id, (string) $order->order_number);
        unset($order->provider_payload);

        $order->items = ($itemsByOrder->get($order->id) ?? collect())
            ->map(function ($item) {
                unset($item->order_id);
                return $item;
            })
            ->values();
        return $order;
    })->values();
};

$placeOrder = function (Request $request, bool $staffOrder, bool $guestWebOrder = false) use ($assertInventoryUnlocked, $assertBusinessDayOpen, $resolveOrderChannel, $calculateMenuRewardCoinCost, $rupiahPerCoin) {
    $validated = $request->validate([
        'customer_name' => [$guestWebOrder ? 'nullable' : 'required', 'string', 'max:120'],
        'customer_phone' => ['nullable', 'string', 'max:30'],
        'service_type' => ['required', 'in:dine_in,takeaway'],
        'table_number' => ['nullable', 'string', 'max:20'],
        'notes' => ['nullable', 'string', 'max:2000'],
        'payment_method' => ['required', 'in:bank_transfer,cash'],
        'transfer_destination_id' => ['nullable', 'integer', 'exists:transfer_destinations,id'],
        'order_channel' => ['nullable', 'in:app,web'],
        'coin_reward_type' => ['nullable', 'in:discount,free_item'],
        'redeem_coins' => ['nullable', 'integer', 'min:1', 'max:100000'],
        'free_reward_menu_item_id' => ['nullable', 'integer', 'exists:menu_items,id'],
        'free_reward_temperature' => ['nullable', 'in:hot,cold'],
        'free_reward_cup_type' => ['nullable', 'in:regular,premium'],
        'items' => ['nullable', 'array'],
        'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
        'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        'items.*.temperature' => ['nullable', 'in:hot,cold'],
        'items.*.cup_type' => ['nullable', 'in:regular,premium'],
        'items.*.item_notes' => ['nullable', 'string', 'max:500'],
    ]);

    if ($guestWebOrder) {
        $tableNumber = trim((string) ($validated['table_number'] ?? ''));
        $customerName = trim((string) ($validated['customer_name'] ?? ''));
        if ($validated['service_type'] === 'dine_in') {
            if ($tableNumber === '') {
                throw ValidationException::withMessages([
                    'table_number' => ['Masukkan nomor meja untuk pesanan makan di tempat.'],
                ]);
            }
            $validated['table_number'] = $tableNumber;
            $validated['customer_name'] = $customerName !== '' ? $customerName : ('Meja ' . $tableNumber);
        } else {
            if ($customerName === '') {
                throw ValidationException::withMessages([
                    'customer_name' => ['Masukkan nama pelanggan untuk pesanan takeaway.'],
                ]);
            }
            $validated['customer_name'] = $customerName;
            $validated['table_number'] = null;
        }
    }

    $orderChannel = $guestWebOrder ? 'web' : ($staffOrder ? 'staff' : $resolveOrderChannel($request));
    $requestedRewardType = $validated['coin_reward_type'] ?? null;
    $hasAnyCoinParam = $requestedRewardType !== null || !empty($validated['redeem_coins']) || !empty($validated['free_reward_menu_item_id']);
    if (!$staffOrder && $orderChannel === 'web' && $hasAnyCoinParam) {
        throw ValidationException::withMessages([
            'coin_reward_type' => ['Diskon dan penukaran koin hanya tersedia melalui aplikasi Kopi A/I.'],
        ]);
    }
    if ($staffOrder && $hasAnyCoinParam) {
        throw ValidationException::withMessages([
            'coin_reward_type' => ['Penukaran koin hanya tersedia untuk pesanan pelanggan di aplikasi.'],
        ]);
    }

    $regularItems = $validated['items'] ?? [];
    if (empty($regularItems) && $requestedRewardType !== 'free_item') {
        throw ValidationException::withMessages([
            'items' => ['Pilih minimal satu menu sebelum membuat pesanan.'],
        ]);
    }
    if ($requestedRewardType === 'free_item' && empty($validated['free_reward_menu_item_id'])) {
        throw ValidationException::withMessages([
            'free_reward_menu_item_id' => ['Pilih minuman atau makanan gratis yang ingin ditukar dengan koin.'],
        ]);
    }
    if ($requestedRewardType === 'discount' && empty($validated['redeem_coins'])) {
        throw ValidationException::withMessages([
            'redeem_coins' => ['Masukkan jumlah koin yang ingin ditukar menjadi diskon.'],
        ]);
    }

    return DB::transaction(function () use ($validated, $regularItems, $request, $staffOrder, $guestWebOrder, $orderChannel, $requestedRewardType, $assertInventoryUnlocked, $assertBusinessDayOpen, $calculateMenuRewardCoinCost, $rupiahPerCoin) {
        $assertBusinessDayOpen();
        // Orders continue against recorded stock while an opname is in progress.
        $transferDestinationId = null;
        $transferProvider = null;
        if ($validated['payment_method'] === 'bank_transfer') {
            $requestedDestinationId = (int) ($validated['transfer_destination_id'] ?? 0);
            $destination = DB::table('transfer_destinations')
                ->where('id', $requestedDestinationId)
                ->where('is_active', 1)
                ->first(['id', 'provider']);
            if (!$destination) {
                throw ValidationException::withMessages([
                    'transfer_destination_id' => ['Pilih tujuan transfer yang masih aktif.'],
                ]);
            }
            $transferDestinationId = (int) $destination->id;
            $transferProvider = $destination->provider;
        }
        $requestedQuantities = [];
        foreach ($regularItems as $line) {
            $menuId = (int) $line['menu_item_id'];
            $requestedQuantities[$menuId] = ($requestedQuantities[$menuId] ?? 0) + (int) $line['quantity'];
        }
        if ($requestedRewardType === 'free_item') {
            $freeMenuId = (int) $validated['free_reward_menu_item_id'];
            $requestedQuantities[$freeMenuId] = ($requestedQuantities[$freeMenuId] ?? 0) + 1;
        }
        ksort($requestedQuantities);

        $lockedMenus = [];
        foreach ($requestedQuantities as $menuId => $quantity) {
            $menu = DB::table('menu_items')->where('id', $menuId)->lockForUpdate()->first();
            if (!$menu || !empty($menu->deleted_at) || !(bool) $menu->is_available) {
                throw ValidationException::withMessages(['items' => ['Ada menu yang tidak tersedia.']]);
            }
            $lockedMenus[$menuId] = $menu;
        }

        // Semua menu harus memiliki resep yang disahkan cafe; stok menu lama tidak dipakai untuk bahan baku.
        $recipesByMenu = [];
        $ingredientNeeds = [];
        foreach ($requestedQuantities as $menuId => $quantity) {
            if (($lockedMenus[$menuId]->recipe_status ?? 'pending') !== 'validated') {
                throw ValidationException::withMessages(['items' => ['Resep ' . $lockedMenus[$menuId]->name . ' belum divalidasi cafe dan belum dapat dipesan.']]);
            }
            $recipeLines = DB::table('menu_recipe_ingredients as r')
                ->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')
                ->where('r.menu_item_id', $menuId)
                ->orderBy('r.ingredient_id')
                ->get(['r.ingredient_id', 'r.quantity_per_serving', 'i.name', 'i.unit', 'i.is_active']);
            if ($recipeLines->isEmpty()) {
                throw ValidationException::withMessages(['items' => ['Resep ' . $lockedMenus[$menuId]->name . ' belum memiliki bahan baku.']]);
            }
            foreach ($recipeLines as $recipeLine) {
                if (!(bool) $recipeLine->is_active) {
                    throw ValidationException::withMessages(['items' => ['Resep untuk ' . $lockedMenus[$menuId]->name . ' memakai bahan baku nonaktif (' . $recipeLine->name . '). Aktifkan atau perbarui resep terlebih dahulu.']]);
                }
            }
            $recipesByMenu[$menuId] = $recipeLines;
            foreach ($recipeLines as $recipeLine) {
                $ingredientId = (int) $recipeLine->ingredient_id;
                $ingredientNeeds[$ingredientId] = ($ingredientNeeds[$ingredientId] ?? 0.0) + ((float) $recipeLine->quantity_per_serving * $quantity);
            }
        }

        $lockedIngredients = collect();
        if (!empty($ingredientNeeds)) {
            $lockedIngredients = DB::table('ingredients')->whereIn('id', array_keys($ingredientNeeds))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($ingredientNeeds as $ingredientId => $required) {
                $ingredient = $lockedIngredients->get($ingredientId);
                if (!$ingredient || !(bool) $ingredient->is_active) {
                    throw ValidationException::withMessages(['items' => ['Salah satu bahan resep tidak aktif atau tidak ditemukan.']]);
                }
                if ((float) $ingredient->current_stock + 0.000001 < $required) {
                    throw ValidationException::withMessages(['items' => ["Stok bahan {$ingredient->name} tidak cukup. Dibutuhkan " . number_format($required, 3, ',', '.') . " {$ingredient->unit}, tersedia " . number_format((float) $ingredient->current_stock, 3, ',', '.') . " {$ingredient->unit}."]]);
                }
            }
        }

        $preparedItems = [];
        $subtotal = 0.0;
        $discount = 0.0;
        foreach ($regularItems as $index => $line) {
            $menu = $lockedMenus[(int) $line['menu_item_id']];
            $categoryName = DB::table('categories')->where('id', $menu->category_id)->value('name');
            $isDrink = in_array($categoryName, ['Kopi', 'Non-Kopi'], true);
            $temperature = null;
            $cupType = null;
            $cupExtra = 0.0;

            if ($isDrink) {
                $options = [];
                if (!empty($menu->temperature_options)) {
                    $options = is_array($menu->temperature_options)
                        ? $menu->temperature_options
                        : (json_decode($menu->temperature_options, true) ?: []);
                }
                if (empty($options)) $options = ['hot', 'cold'];
                $temperature = $line['temperature'] ?? null;
                if (!$temperature || !in_array($temperature, $options, true)) {
                    throw ValidationException::withMessages(["items.$index.temperature" => ['Pilih suhu yang tersedia untuk minuman ini.']]);
                }
                if ($validated['service_type'] === 'takeaway') {
                    $cupType = $line['cup_type'] ?? null;
                    if (!in_array($cupType, ['regular', 'premium'], true)) {
                        throw ValidationException::withMessages(["items.$index.cup_type" => ['Pilih cup biasa atau cup premium.']]);
                    }
                    $cupExtra = $cupType === 'premium' ? 2500.0 : 0.0;
                }
            }

            $quantity = (int) $line['quantity'];
            $unitPrice = (float) $menu->price; // harga normal dari database
            // Website selalu memakai harga normal; diskon menu hanya aktif di aplikasi.
            $discountPercent = $orderChannel === 'web'
                ? 0
                : max(0, min(100, (int) ($menu->discount_percent ?? 0)));
            $discountPerUnit = round($unitPrice * $discountPercent / 100, 0);
            $discountForLine = $discountPerUnit * $quantity;
            $saleUnitPrice = max(0, $unitPrice - $discountPerUnit);
            $lineTotal = ($saleUnitPrice + $cupExtra) * $quantity;
            // Subtotal menyimpan harga normal termasuk cup; discount_amount mengurangi total secara transparan.
            $subtotal += ($unitPrice + $cupExtra) * $quantity;
            $discount += $discountForLine;
            $preparedItems[] = [
                'menu_item_id' => $menu->id,
                'item_name_snapshot' => $menu->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'item_notes' => $line['item_notes'] ?? null,
                'temperature' => $temperature,
                'cup_type' => $cupType,
                'cup_extra' => $cupExtra,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountForLine,
                'is_free_reward' => 0,
            ];
        }

        // Penukaran koin eksklusif pesanan pelanggan via aplikasi.
        $coinsSpent = 0;
        $coinDiscountAmount = 0.0;
        $coinRewardType = null;
        $coinRewardSummary = null;
        $updatedCoinBalance = null;
        $currentCoinBalance = 0;

        if (!$staffOrder && $orderChannel === 'app' && $requestedRewardType !== null) {
            $customerRow = DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first(['id', 'coin_balance']);
            $currentCoinBalance = (int) ($customerRow->coin_balance ?? 0);

            if ($requestedRewardType === 'free_item') {
                $freeMenu = $lockedMenus[(int) $validated['free_reward_menu_item_id']];
                $freeCategoryName = DB::table('categories')->where('id', $freeMenu->category_id)->value('name');
                $freeIsDrink = in_array($freeCategoryName, ['Kopi', 'Non-Kopi'], true);
                $freeTemp = null;
                $freeCupType = null;
                $freeCupExtra = 0.0;

                if ($freeIsDrink) {
                    $freeOptions = [];
                    if (!empty($freeMenu->temperature_options)) {
                        $freeOptions = is_array($freeMenu->temperature_options)
                            ? $freeMenu->temperature_options
                            : (json_decode($freeMenu->temperature_options, true) ?: []);
                    }
                    if (empty($freeOptions)) $freeOptions = ['hot', 'cold'];
                    $freeTemp = $validated['free_reward_temperature'] ?? $freeOptions[0];
                    if (!in_array($freeTemp, $freeOptions, true)) {
                        throw ValidationException::withMessages(['free_reward_temperature' => ['Pilih suhu yang tersedia untuk minuman gratis.']]);
                    }
                    if ($validated['service_type'] === 'takeaway') {
                        $freeCupType = $validated['free_reward_cup_type'] ?? 'regular';
                        $freeCupExtra = $freeCupType === 'premium' ? 2500.0 : 0.0;
                    }
                }

                $freeUnitPrice = (float) $freeMenu->price;
                $coinCost = $calculateMenuRewardCoinCost($freeUnitPrice);
                if ($currentCoinBalance < $coinCost) {
                    throw ValidationException::withMessages([
                        'coin_reward_type' => ["Koin tidak cukup untuk menukar {$freeMenu->name} gratis. Butuh {$coinCost} koin, saldo Anda {$currentCoinBalance} koin."],
                    ]);
                }

                $subtotal += ($freeUnitPrice + $freeCupExtra);
                $discount += $freeUnitPrice;
                $coinDiscountAmount = $freeUnitPrice;
                $coinsSpent = $coinCost;
                $coinRewardType = 'free_item';
                $coinRewardSummary = "Tukar {$coinCost} koin · Gratis 1× {$freeMenu->name}";

                $preparedItems[] = [
                    'menu_item_id' => $freeMenu->id,
                    'item_name_snapshot' => $freeMenu->name,
                    'unit_price' => $freeUnitPrice,
                    'quantity' => 1,
                    'line_total' => $freeCupExtra,
                    'item_notes' => 'Tukar Koin Gratis',
                    'temperature' => $freeTemp,
                    'cup_type' => $freeCupType,
                    'cup_extra' => $freeCupExtra,
                    'discount_percent' => 100,
                    'discount_amount' => $freeUnitPrice,
                    'is_free_reward' => 1,
                ];
            } elseif ($requestedRewardType === 'discount') {
                $requestedCoins = (int) $validated['redeem_coins'];
                if ($requestedCoins > $currentCoinBalance) {
                    throw ValidationException::withMessages([
                        'redeem_coins' => ["Saldo koin Anda ({$currentCoinBalance} koin) tidak mencukupi."],
                    ]);
                }
                $payableBeforeCoin = max(0.0, $subtotal - $discount);
                $maxUsableCoins = (int) floor($payableBeforeCoin / $rupiahPerCoin);
                if ($maxUsableCoins < 1) {
                    throw ValidationException::withMessages([
                        'redeem_coins' => ['Total pesanan minimal Rp 1.000 untuk menukar koin menjadi diskon.'],
                    ]);
                }
                $coinsSpent = min($requestedCoins, $maxUsableCoins);
                $coinDiscountAmount = (float) ($coinsSpent * $rupiahPerCoin);
                $discount += $coinDiscountAmount;
                $coinRewardType = 'discount';
                $coinRewardSummary = "Tukar {$coinsSpent} koin · Diskon Rp " . number_format($coinDiscountAmount, 0, ',', '.');
            }
        }

        $serviceFee = 0.0;
        $total = max(0, $subtotal + $serviceFee - $discount);
        do {
            $orderNumber = 'KA' . now()->format('ymdHis') . random_int(100, 9999);
        } while (DB::table('orders')->where('order_number', $orderNumber)->exists());

        $now = now();
        $paymentStatus = $validated['payment_method'] === 'cash' ? 'cash_due' : 'pending';
        $optionalWebCustomer = null;
        if ($guestWebOrder) {
            $authUser = auth('sanctum')->user();
            if ($authUser && $authUser->role === 'customer') {
                $optionalWebCustomer = $authUser;
            }
        }
        $orderId = DB::table('orders')->insertGetId([
            'order_number' => $orderNumber,
            'user_id' => $staffOrder ? null : ($guestWebOrder ? $optionalWebCustomer?->id : $request->user()->id),
            'created_by' => $staffOrder ? $request->user()->id : null,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'] ?? ($guestWebOrder ? $optionalWebCustomer?->phone : null),
            'service_type' => $validated['service_type'],
            'table_number' => $validated['service_type'] === 'dine_in' ? ($validated['table_number'] ?? null) : null,
            'notes' => $validated['notes'] ?? null,
            'subtotal' => $subtotal,
            'service_fee' => $serviceFee,
            'discount_amount' => $discount,
            'total_amount' => $total,
            'order_status' => 'pending',
            'payment_status' => $paymentStatus,
            'order_channel' => $orderChannel,
            'coins_earned' => 0,
            'coins_spent' => $coinsSpent,
            'coin_discount_amount' => $coinDiscountAmount,
            'coin_reward_type' => $coinRewardType,
            'coin_reward_summary' => $coinRewardSummary,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($preparedItems as $item) {
            DB::table('order_items')->insert(['order_id' => $orderId] + $item);
        }

        if ($coinsSpent > 0 && !$staffOrder && !$guestWebOrder) {
            $updatedCoinBalance = max(0, $currentCoinBalance - $coinsSpent);
            DB::table('users')->where('id', $request->user()->id)->update([
                'coin_balance' => $updatedCoinBalance,
                'updated_at' => $now,
            ]);
            DB::table('coin_transactions')->insert([
                'user_id' => $request->user()->id,
                'order_id' => $orderId,
                'type' => $coinRewardType === 'free_item' ? 'redeem_free_item' : 'redeem_discount',
                'coins' => -$coinsSpent,
                'balance_after' => $updatedCoinBalance,
                'description' => "{$coinRewardSummary} ({$orderNumber})",
                'created_at' => $now,
            ]);
        }

        DB::table('payments')->insert([
            'order_id' => $orderId,
            'provider' => $transferProvider,
            'method' => $validated['payment_method'],
            'transfer_destination_id' => $transferDestinationId,
            'provider_reference' => null,
            'amount' => $total,
            'status' => 'pending',
            'paid_at' => null,
            'provider_payload' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $receiptToken = OrderReceipt::token((int) $orderId, $orderNumber);
        $receiptUrl = OrderReceipt::url($request->getSchemeAndHttpHost(), (int) $orderId, $orderNumber);

        return response()->json([
            'success' => true,
            'message' => $guestWebOrder
                ? ($validated['payment_method'] === 'bank_transfer'
                    ? 'Pesanan masuk ke antrean. Selesaikan transfer lalu tandai status transfer.'
                    : 'Pesanan masuk ke antrean. Tunjukkan bukti pesanan ke kasir untuk pembayaran.')
                : 'Pesanan berhasil dibuat. Silakan bayar ke kasir agar diproses.',
            'data' => [
                'id' => $orderId,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'order_channel' => $orderChannel,
                'subtotal' => $subtotal,
                'service_fee' => $serviceFee,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'payment_status' => $paymentStatus,
                'order_status' => 'pending',
                'coins_spent' => $coinsSpent,
                'coin_discount_amount' => $coinDiscountAmount,
                'coin_reward_type' => $coinRewardType,
                'coin_reward_summary' => $coinRewardSummary,
                'coin_balance' => $updatedCoinBalance,
                'receipt_token' => $receiptToken,
                'receipt_url' => $receiptUrl,
            ],
        ], 201);
    });
};

// API publik untuk menu
Route::get('/health', fn () => response()->json(['success' => true, 'message' => 'Kopi A/I Yee API aktif']));

Route::get('/categories', function () {
    return response()->json([
        'success' => true,
        'data' => DB::table('categories')->where('is_active', 1)->orderBy('sort_order')->get(['id', 'name', 'sort_order']),
    ]);
})->middleware('throttle:120,1');

Route::get('/menu-items', function (Request $request) use ($resolveOrderChannel, $calculateMenuRewardCoinCost) {
    $channel = $resolveOrderChannel($request);
    $isWeb = $channel === 'web';
    $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');
    $normalizeStorageUrl = static function (?string $url) use ($baseUrl): ?string {
        if (blank($url)) return null;
        $path = parse_url($url, PHP_URL_PATH);
        if (is_string($path) && str_starts_with($path, '/storage/menus/')) {
            return $baseUrl . $path;
        }
        return $url;
    };

    $hasAppDiscounts = false;
    $rawMenus = DB::table('menu_items as m')
        ->join('categories as c', 'c.id', '=', 'm.category_id')
        ->whereNull('m.deleted_at')
        ->where('c.is_active', 1)
        ->orderBy('c.sort_order')->orderBy('m.name')
        ->get(['m.id', 'm.category_id', 'c.name as category_name', 'm.name', 'm.description', 'm.price', 'm.image_url', 'm.image_urls', 'm.discount_percent', 'm.stock', 'm.is_available', 'm.is_featured', 'm.temperature_options', 'm.recipe_status']);

    $menuIds = $rawMenus->pluck('id')->all();
    $recipesByMenu = $menuIds === []
        ? collect()
        : DB::table('menu_recipe_ingredients as r')
            ->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')
            ->whereIn('r.menu_item_id', $menuIds)
            ->get(['r.menu_item_id', 'r.quantity_per_serving', 'i.current_stock', 'i.is_active'])
            ->groupBy('menu_item_id');

    $menus = $rawMenus->map(function ($menu) use ($normalizeStorageUrl, $isWeb, &$hasAppDiscounts, $calculateMenuRewardCoinCost, $recipesByMenu) {
            $menu->temperature_options = $menu->temperature_options
                ? (is_array($menu->temperature_options) ? $menu->temperature_options : (json_decode($menu->temperature_options, true) ?: []))
                : [];
            $menu->image_url = $normalizeStorageUrl($menu->image_url);
            $menu->image_urls = $menu->image_urls
                ? (is_array($menu->image_urls) ? $menu->image_urls : (json_decode($menu->image_urls, true) ?: []))
                : [];
            if (empty($menu->image_urls) && !empty($menu->image_url)) $menu->image_urls = [$menu->image_url];
            $menu->image_urls = array_values(array_slice(array_filter(array_map($normalizeStorageUrl, array_filter($menu->image_urls, 'is_string'))), 0, 5));
            $realDiscount = max(0, min(100, (int) ($menu->discount_percent ?? 0)));
            if ($realDiscount > 0) $hasAppDiscounts = true;
            $menu->discount_percent = $isWeb ? 0 : $realDiscount;
            $menu->reward_coin_cost = $calculateMenuRewardCoinCost((float) $menu->price);
            if (empty($menu->temperature_options) && in_array($menu->category_name, ['Kopi', 'Non-Kopi'], true)) {
                $menu->temperature_options = ['hot', 'cold'];
            }
            $recipeLines = $recipesByMenu->get($menu->id) ?? collect();
            if ($recipeLines->isNotEmpty() && ($menu->recipe_status ?? 'pending') === 'validated') {
                $possibleServings = [];
                foreach ($recipeLines as $recipeLine) {
                    if (!(bool) $recipeLine->is_active) { $possibleServings[] = 0; continue; }
                    $perServing = (float) $recipeLine->quantity_per_serving;
                    if ($perServing > 0) $possibleServings[] = (int) floor(((float) $recipeLine->current_stock + 0.000001) / $perServing);
                }
                if (!empty($possibleServings)) $menu->stock = min($possibleServings);
            } else {
                $menu->stock = 0;
                $menu->is_available = 0;
            }
            return $menu;
        });

    return response()->json([
        'success' => true,
        'channel' => $channel,
        'has_app_discounts' => $hasAppDiscounts,
        'data' => $menus,
        'takeaway_options' => ['cup_types' => [
            ['value' => 'regular', 'label' => 'Cup Biasa', 'extra' => 0],
            ['value' => 'premium', 'label' => 'Cup Premium', 'extra' => 2500],
        ]],
    ]);
})->middleware('throttle:120,1');

// Tujuan transfer aktif dapat dibaca pelanggan; perubahan tetap hanya oleh Admin Utama.
Route::get('/transfer-destinations', function () {
    $rows = DB::table('transfer_destinations')
        ->where('is_active', 1)
        ->orderBy('provider')
        ->orderBy('id')
        ->get(['id', 'provider', 'account_name', 'account_number', 'is_active']);
    return response()->json(['success' => true, 'data' => $rows]);
})->middleware('throttle:120,1');

// Pesanan website tanpa akun: makan di tempat cukup nomor meja, takeaway cukup nama pelanggan.
Route::post('/web/orders', function (Request $request) use ($placeOrder) {
    return $placeOrder($request, false, true);
})->middleware('throttle:20,1');

Route::get('/web/orders/{orderNumber}', function (Request $request, string $orderNumber) {
    $order = OrderReceipt::findByOrderNumber($orderNumber, $request->getSchemeAndHttpHost());
    if (!$order) {
        return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
    }
    if (!OrderReceipt::hasValidToken((int) $order->id, (string) $order->order_number, (string) $request->query('token', ''))) {
        return response()->json(['success' => false, 'message' => 'Akses bukti pesanan tidak valid.'], 403);
    }

    return response()->json(['success' => true, 'data' => $order]);
})->middleware('throttle:60,1');

Route::post('/web/orders/{orderNumber}/transfer-confirm', function (Request $request, string $orderNumber) {
    $data = $request->validate([
        'token' => ['required', 'string', 'max:128'],
        'transfer_confirmed' => ['required', 'boolean'],
        'transfer_proof_note' => ['nullable', 'string', 'max:200'],
    ]);

    $order = DB::table('orders')->where('order_number', $orderNumber)->first(['id', 'order_number', 'payment_status', 'order_status']);
    if (!$order) {
        return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
    }
    if (!OrderReceipt::hasValidToken((int) $order->id, (string) $order->order_number, $data['token'])) {
        return response()->json(['success' => false, 'message' => 'Akses bukti pesanan tidak valid.'], 403);
    }
    if ($order->order_status === 'cancelled' || $order->payment_status === 'cancelled') {
        return response()->json(['success' => false, 'message' => 'Pesanan sudah dibatalkan.'], 422);
    }
    if ($order->payment_status === 'paid') {
        return response()->json(['success' => false, 'message' => 'Pembayaran sudah dikonfirmasi lunas oleh kasir.'], 409);
    }

    $payment = DB::table('payments')->where('order_id', $order->id)->orderByDesc('id')->first();
    if (!$payment || $payment->method !== 'bank_transfer') {
        return response()->json(['success' => false, 'message' => 'Status transfer hanya berlaku untuk pesanan metode transfer.'], 422);
    }

    $existing = is_string($payment->provider_payload) && $payment->provider_payload !== ''
        ? (json_decode($payment->provider_payload, true) ?: [])
        : [];
    if (!is_array($existing)) {
        $existing = [];
    }

    $confirmed = (bool) $data['transfer_confirmed'];
    $note = trim((string) ($data['transfer_proof_note'] ?? ''));
    $existing['transfer_confirmed'] = $confirmed;
    $existing['transfer_confirmed_at'] = $confirmed ? now()->toIso8601String() : null;
    $existing['transfer_proof_note'] = $confirmed && $note !== '' ? $note : null;

    DB::table('payments')->where('id', $payment->id)->update([
        'provider_payload' => json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        'updated_at' => now(),
    ]);

    return response()->json([
        'success' => true,
        'message' => $confirmed
            ? 'Status transfer ditandai selesai. Tunjukkan ke kasir untuk verifikasi.'
            : 'Status transfer dikembalikan menjadi belum selesai.',
        'data' => OrderReceipt::findByOrderNumber($orderNumber, $request->getSchemeAndHttpHost()),
    ]);
})->middleware('throttle:30,1');

$cleanAuthText = static function (?string $value): string {
    return trim((string) preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}]/u', '', (string) $value));
};

$normalizeEmailInput = static function (?string $value) use ($cleanAuthText): ?string {
    $cleaned = mb_strtolower($cleanAuthText($value));
    return $cleaned === '' ? null : $cleaned;
};

$normalizePhoneInput = static function (?string $value) use ($cleanAuthText): ?string {
    $cleaned = preg_replace('/[\s\-().]+/', '', $cleanAuthText($value));
    return $cleaned === '' ? null : $cleaned;
};

$phoneLookupCandidates = static function (string $identifier) use ($normalizePhoneInput): array {
    $candidates = [$identifier];
    $compact = $normalizePhoneInput($identifier);
    if ($compact !== null) {
        $candidates[] = $compact;
        if (str_starts_with($compact, '+62') && strlen($compact) > 3) {
            $local = '0' . substr($compact, 3);
            $candidates[] = $local;
            $candidates[] = '62' . substr($compact, 3);
        } elseif (str_starts_with($compact, '62') && strlen($compact) > 2) {
            $local = '0' . substr($compact, 2);
            $candidates[] = $local;
            $candidates[] = '+' . $compact;
        } elseif (str_starts_with($compact, '0') && strlen($compact) > 1) {
            $candidates[] = '62' . substr($compact, 1);
            $candidates[] = '+62' . substr($compact, 1);
        }
    }
    return array_values(array_unique(array_filter($candidates, static fn ($v) => $v !== '')));
};

// Registrasi hanya bisa membuat akun pelanggan. Akun karyawan dibuat oleh admin.
Route::post('/register', function (Request $request) use ($resolveAuthChannel, $normalizeEmailInput, $normalizePhoneInput) {
    $request->merge([
        'name' => trim((string) $request->input('name', '')),
        'email' => $normalizeEmailInput($request->input('email')),
        'phone' => $normalizePhoneInput($request->input('phone')),
    ]);
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'email' => ['nullable', 'email', 'max:190', 'unique:users,email'],
        'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
        'channel' => ['nullable', 'in:app,web'],
    ]);
    if (blank($validated['email'] ?? null) && blank($validated['phone'] ?? null)) {
        return response()->json(['success' => false, 'message' => 'Email atau nomor HP wajib diisi.'], 422);
    }
    if (!empty($validated['email']) && DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$validated['email']])->exists()) {
        throw ValidationException::withMessages(['email' => ['Email sudah terdaftar.']]);
    }
    $user = User::create([
        'name' => $validated['name'], 'email' => $validated['email'] ?? null,
        'phone' => $validated['phone'] ?? null, 'password_hash' => Hash::make($validated['password']), 'role' => 'customer',
    ]);
    $tokenName = $resolveAuthChannel($request) === 'web' ? 'web-order' : 'android-app';
    return response()->json([
        'success' => true, 'message' => 'Registrasi berhasil.',
        'token' => $user->createToken($tokenName)->plainTextToken,
        'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role, 'coin_balance' => (int) ($user->coin_balance ?? 0)],
    ], 201);
})->middleware('throttle:5,1');

Route::post('/login', function (Request $request) use ($resolveAuthChannel, $cleanAuthText, $phoneLookupCandidates) {
    $validated = $request->validate([
        'identifier' => ['required', 'string', 'max:190'],
        'password' => ['required', 'string'],
        'channel' => ['nullable', 'in:app,web'],
    ]);
    $identifier = $cleanAuthText($validated['identifier']);
    $emailLookup = mb_strtolower($identifier);
    $phoneCandidates = $phoneLookupCandidates($identifier);
    $user = $identifier === ''
        ? null
        : User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$emailLookup])
            ->orWhereIn('phone', $phoneCandidates)
            ->first();
    $passwordMatches = false;
    if ($user && $user->role !== 'terminated' && !empty($user->password_hash)) {
        try {
            $passwordMatches = Hash::check($validated['password'], $user->password_hash);
        } catch (\RuntimeException) {
            // Non-bcrypt legacy/manual hashes must return clean 401 rather than 500.
            $passwordMatches = false;
        }
    }
    if (!$passwordMatches) {
        return response()->json(['success' => false, 'message' => 'Email/nomor HP atau password salah.'], 401);
    }
    $tokenName = $resolveAuthChannel($request) === 'web' ? 'web-order' : 'android-app';
    $hadActiveSession = false;

    $token = DB::transaction(function () use ($user, $tokenName, &$hadActiveSession) {
        // Lock user row so concurrent logins serialize cleanly and only the newest device stays active.
        DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
        $hadActiveSession = $user->tokens()->exists();
        $user->tokens()->delete();

        return $user->createToken($tokenName)->plainTextToken;
    });

    return response()->json([
        'success' => true,
        'message' => $hadActiveSession
            ? 'Login berhasil. Sesi akun di perangkat lain otomatis dikeluarkan.'
            : 'Login berhasil.',
        'token' => $token,
        'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role, 'coin_balance' => (int) ($user->coin_balance ?? 0)],
    ]);
})->middleware('throttle:20,1');

Route::middleware('auth:sanctum')->group(function () use ($denyUnlessRole, $loadOrders, $placeOrder, $assertInventoryUnlocked, $assertBusinessDayOpen, $deductOrderInventory, $handleMenuImageUpload, $createAdminMenuItem, $updateAdminMenuItem, $calculateOrderCoinsEarned, $coinMinOrderRupiah, $coinsPerThreshold, $rupiahPerCoin, $normalizeEmailInput, $normalizePhoneInput) {
    Route::get('/user', function (Request $request) {
        $user = $request->user();
        return response()->json(['success' => true, 'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role, 'coin_balance' => (int) ($user->coin_balance ?? 0)]]);
    });

    Route::get('/coins', function (Request $request) use ($denyUnlessRole, $coinMinOrderRupiah, $coinsPerThreshold, $rupiahPerCoin) {
        if ($deny = $denyUnlessRole($request, ['customer'])) return $deny;
        $userId = (int) $request->user()->id;
        $coinBalance = (int) (DB::table('users')->where('id', $userId)->value('coin_balance') ?? 0);
        $transactions = DB::table('coin_transactions')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(30)
            ->get(['id', 'order_id', 'type', 'coins', 'balance_after', 'description', 'created_at']);
        return response()->json([
            'success' => true,
            'data' => [
                'coin_balance' => $coinBalance,
                'min_order_for_coins' => $coinMinOrderRupiah,
                'coins_per_threshold' => $coinsPerThreshold,
                'rupiah_per_coin' => $rupiahPerCoin,
                'transactions' => $transactions,
            ],
        ]);
    });

    Route::post('/logout', function (Request $request) {
        // Clear all tokens for this user so stale tokens never block the next login.
        $request->user()->tokens()->delete();
        return response()->json(['success' => true, 'message' => 'Logout berhasil.']);
    });

    Route::get('/admin/categories', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $rows = DB::table('categories as c')
            ->leftJoin('menu_items as m', function ($join) {
                $join->on('m.category_id', '=', 'c.id')->whereNull('m.deleted_at');
            })
            ->groupBy('c.id', 'c.name', 'c.sort_order', 'c.is_active')
            ->orderBy('c.sort_order')->orderBy('c.name')
            ->get(['c.id', 'c.name', 'c.sort_order', 'c.is_active', DB::raw('COUNT(m.id) as menu_count')]);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/categories', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:categories,name'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $sortOrder = $data['sort_order'] ?? ((int) DB::table('categories')->max('sort_order') + 1);
        $id = DB::table('categories')->insertGetId([
            'name' => $data['name'], 'sort_order' => $sortOrder,
            'is_active' => array_key_exists('is_active', $data) ? (int) $data['is_active'] : 1,
            'created_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Kategori berhasil dibuat.', 'id' => $id], 201);
    });

    Route::patch('/admin/categories/{categoryId}', function (Request $request, int $categoryId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        if (!DB::table('categories')->where('id', $categoryId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        }
        if ($request->exists('name')) $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80', 'unique:categories,name,' . $categoryId],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($data === []) return response()->json(['success' => false, 'message' => 'Tidak ada perubahan kategori yang dikirim.'], 422);
        if (array_key_exists('is_active', $data) && !(bool) $data['is_active']) {
            $hasActiveMenus = DB::table('menu_items')->where('category_id', $categoryId)->whereNull('deleted_at')->exists();
            if ($hasActiveMenus) return response()->json(['success' => false, 'message' => 'Pindahkan atau arsipkan menu aktif sebelum menonaktifkan kategori.'], 422);
        }
        DB::table('categories')->where('id', $categoryId)->update($data);
        return response()->json(['success' => true, 'message' => 'Kategori berhasil diperbarui.']);
    });

    Route::delete('/admin/categories/{categoryId}', function (Request $request, int $categoryId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $category = DB::table('categories')->where('id', $categoryId)->first(['id', 'name']);
        if (!$category) return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        if (DB::table('menu_items')->where('category_id', $categoryId)->whereNull('deleted_at')->exists()) {
            return response()->json(['success' => false, 'message' => 'Pindahkan atau arsipkan menu aktif sebelum mengarsipkan kategori.'], 422);
        }
        DB::table('categories')->where('id', $categoryId)->update(['is_active' => 0]);
        return response()->json(['success' => true, 'message' => 'Kategori ' . $category->name . ' diarsipkan. Data dan relasi lama tetap dipertahankan.']);
    });

    // Pelanggan hanya melihat pesanan miliknya.
    Route::post('/orders', function (Request $request) use ($denyUnlessRole, $placeOrder) {
        if ($deny = $denyUnlessRole($request, ['customer'])) return $deny;
        return $placeOrder($request, false);
    });
    Route::get('/orders', function (Request $request) use ($denyUnlessRole, $loadOrders) {
        if ($deny = $denyUnlessRole($request, ['customer'])) return $deny;
        return response()->json(['success' => true, 'data' => $loadOrders((int) $request->user()->id, false, $request->getSchemeAndHttpHost())]);
    });

    // Kasir/admin bisa melihat antrean, membuat pesanan pelanggan walk-in, dan mengonfirmasi pembayaran.
    Route::get('/cashier/orders', function (Request $request) use ($denyUnlessRole, $loadOrders) {
        if ($deny = $denyUnlessRole($request, ['cashier', 'waiter', 'barista', 'chef', 'admin'])) return $deny;
        return response()->json(['success' => true, 'data' => $loadOrders(null, true, $request->getSchemeAndHttpHost())]);
    });
    Route::post('/staff/orders', function (Request $request) use ($denyUnlessRole, $placeOrder) {
        if ($deny = $denyUnlessRole($request, ['cashier', 'waiter', 'admin'])) return $deny;
        return $placeOrder($request, true);
    });
    Route::post('/cashier/orders/{orderNumber}/paid', function (Request $request, string $orderNumber) use ($denyUnlessRole, $deductOrderInventory, $calculateOrderCoinsEarned) {
        if ($deny = $denyUnlessRole($request, ['cashier', 'admin'])) return $deny;
        return DB::transaction(function () use ($request, $orderNumber, $deductOrderInventory, $calculateOrderCoinsEarned) {
            $order = DB::table('orders')->where('order_number', $orderNumber)->lockForUpdate()->first();
            if (!$order) return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
            if (!empty($order->stock_deducted_at)) return response()->json(['success' => true, 'message' => 'Pesanan sudah diproses dan stok sudah dicatat sebelumnya.']);
            if ($order->payment_status === 'paid') return response()->json(['success' => false, 'message' => 'Pembayaran lama sudah tercatat. Hubungi Admin untuk rekonsiliasi stok; transaksi lama tidak diubah otomatis.'], 409);
            if ($order->payment_status === 'cancelled' || $order->order_status === 'cancelled') return response()->json(['success' => false, 'message' => 'Pesanan dibatalkan.'], 422);
            $payment = DB::table('payments')->where('order_id', $order->id)->where('status', 'pending')->orderByDesc('id')->lockForUpdate()->first();
            if (!$payment) return response()->json(['success' => false, 'message' => 'Tidak ada pembayaran tertunda untuk pesanan ini. Periksa riwayat pembayaran sebelum memprosesnya.'], 409);
            $now = now();
            $deductOrderInventory((int) $order->id, (int) $request->user()->id, (string) $order->order_number);

            $orderChannel = (string) ($order->order_channel ?? 'app');
            $coinsEarned = 0;
            $orderUpdates = [
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'accepted' : $order->order_status,
                'stock_deducted_at' => $now, 'processed_at' => $now, 'updated_at' => $now,
            ];
            if (!empty($order->user_id) && empty($order->coins_awarded_at)) {
                $coinsEarned = $calculateOrderCoinsEarned((float) $order->total_amount, $orderChannel);
                if ($coinsEarned > 0) {
                    $customerRow = DB::table('users')->where('id', $order->user_id)->lockForUpdate()->first(['id', 'coin_balance']);
                    if ($customerRow) {
                        $newBalance = (int) ($customerRow->coin_balance ?? 0) + $coinsEarned;
                        DB::table('users')->where('id', $order->user_id)->update([
                            'coin_balance' => $newBalance,
                            'updated_at' => $now,
                        ]);
                        DB::table('coin_transactions')->insert([
                            'user_id' => $order->user_id,
                            'order_id' => $order->id,
                            'type' => 'earn',
                            'coins' => $coinsEarned,
                            'balance_after' => $newBalance,
                            'description' => "Bonus +{$coinsEarned} koin dari pesanan aplikasi {$order->order_number}",
                            'created_at' => $now,
                        ]);
                        $orderUpdates['coins_earned'] = $coinsEarned;
                        $orderUpdates['coins_awarded_at'] = $now;
                    }
                }
            }

            DB::table('orders')->where('id', $order->id)->update($orderUpdates);
            DB::table('payments')->where('id', $payment->id)->update(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now]);
            DB::table('staff_order_events')->insertOrIgnore(['user_id' => $request->user()->id, 'order_id' => $order->id, 'action' => 'paid', 'occurred_at' => $now]);
            $msg = $coinsEarned > 0
                ? "Pembayaran dikonfirmasi. Pesanan dapat diproses dan pelanggan menerima +{$coinsEarned} koin."
                : 'Pembayaran dikonfirmasi. Pesanan dapat diproses.';
            return response()->json(['success' => true, 'message' => $msg]);
        });
    });
    Route::post('/cashier/orders/{orderNumber}/cancel', function (Request $request, string $orderNumber) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['cashier', 'admin'])) return $deny;
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:1000']]);
        return DB::transaction(function () use ($request, $orderNumber, $data) {
            $order = DB::table('orders')->where('order_number', $orderNumber)->lockForUpdate()->first();
            if (!$order) return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
            if ($order->order_status === 'cancelled' || $order->payment_status === 'cancelled') return response()->json(['success' => true, 'message' => 'Pesanan sudah dibatalkan sebelumnya.']);
            if ($order->payment_status === 'paid' || !empty($order->stock_deducted_at) || !empty($order->processed_at)) {
                return response()->json(['success' => false, 'message' => 'Pesanan sudah diproses. Pembatalan dan pengembalian stok harus ditinjau Admin secara terpisah agar tidak mengubah riwayat pemakaian.'], 409);
            }
            $now = now('Asia/Jakarta');
            $orderUpdates = ['order_status' => 'cancelled', 'payment_status' => 'failed', 'updated_at' => $now];
            $coinsSpent = (int) ($order->coins_spent ?? 0);
            if ($coinsSpent > 0 && !empty($order->user_id) && empty($order->coins_refunded_at)) {
                $customerRow = DB::table('users')->where('id', $order->user_id)->lockForUpdate()->first(['id', 'coin_balance']);
                if ($customerRow) {
                    $restoredBalance = (int) ($customerRow->coin_balance ?? 0) + $coinsSpent;
                    DB::table('users')->where('id', $order->user_id)->update([
                        'coin_balance' => $restoredBalance,
                        'updated_at' => $now,
                    ]);
                    DB::table('coin_transactions')->insert([
                        'user_id' => $order->user_id,
                        'order_id' => $order->id,
                        'type' => 'refund',
                        'coins' => $coinsSpent,
                        'balance_after' => $restoredBalance,
                        'description' => "Pengembalian {$coinsSpent} koin dari pesanan dibatalkan {$order->order_number}",
                        'created_at' => $now,
                    ]);
                    $orderUpdates['coins_refunded_at'] = $now;
                }
            }
            DB::table('orders')->where('id', $order->id)->update($orderUpdates);
            DB::table('payments')->where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'failed', 'updated_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'order_cancelled_before_processing', 'entity_type' => 'order', 'entity_id' => $order->id, 'note' => trim($data['note']), 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Pesanan dibatalkan sebelum diproses. Tidak ada stok yang dikembalikan karena belum ada pemotongan.']);
        });
    });
    Route::post('/staff/orders/{orderNumber}/complete', function (Request $request, string $orderNumber) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['cashier', 'barista', 'chef', 'admin'])) return $deny;
        return DB::transaction(function () use ($orderNumber, $request) {
            $order = DB::table('orders')->where('order_number', $orderNumber)->lockForUpdate()->first();
            if (!$order) return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
            if ($order->order_status === 'cancelled' || $order->payment_status === 'cancelled') {
                return response()->json(['success' => false, 'message' => 'Pesanan dibatalkan.'], 422);
            }
            if ($order->payment_status !== 'paid') {
                return response()->json(['success' => false, 'message' => 'Pesanan belum dibayar. Konfirmasi pembayaran di kasir terlebih dahulu sebelum menyelesaikan pesanan.'], 422);
            }
            if ($order->order_status === 'completed') {
                return response()->json(['success' => true, 'message' => 'Pesanan sudah ditandai selesai sebelumnya.']);
            }
            DB::table('orders')->where('id', $order->id)->update([
                'order_status' => 'completed',
                'updated_at' => now('Asia/Jakarta'),
            ]);
            DB::table('staff_order_events')->insertOrIgnore(['user_id' => $request->user()->id, 'order_id' => $order->id, 'action' => 'completed', 'occurred_at' => now('Asia/Jakarta')]);
            $message = in_array($request->user()->role, ['cashier', 'admin'], true)
                ? 'Pesanan divalidasi siap disajikan dan akan segera diantar ke pelanggan.'
                : 'Pesanan selesai diracik dan siap diantar ke pelanggan.';
            return response()->json(['success' => true, 'message' => $message]);
        });
    });

    // Stok hanya dapat ditambah melalui persetujuan admin atas permintaan restok.
    Route::post('/cashier/restock-requests', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['cashier', 'admin'])) return $deny;
        $data = $request->validate([
            'menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'quantity_requested' => ['required', 'integer', 'min:1', 'max:10000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $id = DB::table('restock_requests')->insertGetId([
            'requested_by' => $request->user()->id, 'menu_item_id' => $data['menu_item_id'],
            'quantity_requested' => $data['quantity_requested'], 'status' => 'pending', 'note' => $data['note'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Permintaan restok dikirim ke admin.', 'id' => $id], 201);
    });

    Route::get('/admin/dashboard', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $jakartaNow = now('Asia/Jakarta');
        $today = $jakartaNow->copy()->startOfDay();
        $week = $jakartaNow->copy()->startOfWeek();
        $month = $jakartaNow->copy()->startOfMonth();
        $todayDate = $jakartaNow->toDateString();
        $staffRoles = ['cashier', 'waiter', 'barista', 'chef', 'supervisor'];
        $paidPaymentTimes = DB::table('payments')->where('status', 'paid')
            ->select('order_id')->selectRaw('MIN(COALESCE(paid_at, updated_at)) as recognized_at')->groupBy('order_id');
        $recognizedAt = 'COALESCE(p.recognized_at, o.created_at)';
        $paid = DB::table('orders as o')->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
            ->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled');
        $onDutyStaff = DB::table('work_sessions as sh')
            ->join('users as u', 'u.id', '=', 'sh.user_id')
            ->whereNull('sh.ended_at')
            ->whereIn('u.role', $staffRoles)
            ->orderBy('u.role')->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.role']);
        $roleCounts = ['cashier' => 0, 'waiter' => 0, 'barista' => 0, 'chef' => 0, 'supervisor' => 0];
        foreach ($onDutyStaff as $person) {
            if (array_key_exists($person->role, $roleCounts)) $roleCounts[$person->role]++;
        }
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        return response()->json(['success' => true, 'data' => [
            'today_sales' => (clone $paid)->whereRaw($recognizedAt . ' >= ?', [$today])->sum('o.total_amount'),
            'week_sales' => (clone $paid)->whereRaw($recognizedAt . ' >= ?', [$week])->sum('o.total_amount'),
            'month_sales' => (clone $paid)->whereRaw($recognizedAt . ' >= ?', [$month])->sum('o.total_amount'),
            'today_orders' => DB::table('orders')->where('created_at', '>=', $today)->count(),
            'pending_orders' => DB::table('orders')->whereIn('payment_status', ['pending', 'cash_due'])->where('order_status', '<>', 'cancelled')->count(),
            'menu_count' => DB::table('menu_items')->whereNull('deleted_at')->count(),
            'low_stock_count' => DB::table('ingredients')->where('is_active', 1)->whereColumn('current_stock', '<=', 'minimum_stock')->count(),
            'staff_count' => DB::table('users')->whereIn('role', $staffRoles)->count(),
            'work_day' => $days[$jakartaNow->dayOfWeek],
            'on_duty_count' => $onDutyStaff->count(),
            'on_duty_by_role' => $roleCounts,
            'on_duty_staff' => $onDutyStaff,
        ]]);
    });

    // Riwayat pembayaran dan metode yang dipakai hanya boleh dibaca Admin Utama.
    Route::get('/admin/payments', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $rows = DB::table('payments as p')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->leftJoin('transfer_destinations as td', 'td.id', '=', 'p.transfer_destination_id')
            ->orderByDesc('p.created_at')->orderByDesc('p.id')
            ->get([
                'p.id', 'p.order_id', 'o.order_number', 'o.customer_name', 'p.amount', 'p.method',
                'p.provider', 'p.status', 'o.payment_status as order_payment_status',
                'td.provider as destination_provider', 'td.account_name', 'td.account_number',
                'p.paid_at', 'p.created_at',
            ]);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/menu-images', fn (Request $request) => $handleMenuImageUpload($request));

    // Management values must not be replaced by customer-channel discounts or recipe availability.
    Route::get('/admin/menu-items', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $rows = DB::table('menu_items as m')->join('categories as c', 'c.id', '=', 'm.category_id')
            ->whereNull('m.deleted_at')->orderBy('c.sort_order')->orderBy('m.name')
            ->get(['m.id', 'm.category_id', 'c.name as category_name', 'm.name', 'm.description',
                'm.price', 'm.discount_percent', 'm.is_available', 'm.recipe_status']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/menu-items', fn (Request $request) => $createAdminMenuItem($request));

    Route::patch('/admin/menu-items/{menuId}', fn (Request $request, int $menuId) => $updateAdminMenuItem($request, $menuId));

    // Soft delete: hide menu from customer catalog while preserving historical orders/stock movements.
    Route::delete('/admin/menu-items/{menuId}', function (Request $request, int $menuId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $menu = DB::table('menu_items')->where('id', $menuId)->whereNull('deleted_at')->first(['id', 'name']);
        if (!$menu) {
            return response()->json(['success' => false, 'message' => 'Menu tidak ditemukan atau sudah dihapus.'], 404);
        }
        DB::table('menu_items')->where('id', $menuId)->update([
            'deleted_at' => now(), 'is_available' => 0, 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Menu ' . $menu->name . ' dihapus dari katalog pelanggan. Riwayat lama tetap aman.']);
    });

    Route::get('/admin/restock-requests', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $rows = DB::table('restock_requests as r')->join('menu_items as m', 'm.id', '=', 'r.menu_item_id')
            ->join('users as u', 'u.id', '=', 'r.requested_by')->leftJoin('users as reviewer', 'reviewer.id', '=', 'r.reviewed_by')
            ->orderByRaw("CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('r.created_at')
            ->get(['r.id', 'r.menu_item_id', 'm.name as menu_name', 'm.stock as current_stock', 'r.quantity_requested', 'r.status', 'r.note', 'r.created_at', 'u.name as requested_by_name', 'reviewer.name as reviewed_by_name']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/restock-requests/{requestId}/review', function (Request $request, int $requestId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate(['decision' => ['required', 'in:approve,reject,receive'], 'note' => ['nullable', 'string', 'max:500']]);
        return DB::transaction(function () use ($request, $requestId, $data) {
            $restock = DB::table('restock_requests')->where('id', $requestId)->lockForUpdate()->first();
            if (!$restock) return response()->json(['success' => false, 'message' => 'Permintaan restok tidak ditemukan.'], 404);
            $now = now();
            if ($data['decision'] === 'receive') {
                if ($restock->status !== 'approved') return response()->json(['success' => false, 'message' => 'Barang hanya dapat dikonfirmasi diterima setelah permintaan disetujui.'], 422);
                $menu = DB::table('menu_items')->where('id', $restock->menu_item_id)->lockForUpdate()->first();
                if (!$menu) return response()->json(['success' => false, 'message' => 'Menu tidak ditemukan.'], 404);
                $before = (int) $menu->stock; $after = $before + (int) $restock->quantity_requested;
                DB::table('menu_items')->where('id', $menu->id)->update(['stock' => $after, 'updated_at' => $now]);
                DB::table('stock_movements')->insert([
                    'menu_item_id' => $menu->id, 'user_id' => $request->user()->id, 'order_id' => null,
                    'movement_type' => 'restock', 'quantity_change' => (int) $restock->quantity_requested,
                    'stock_before' => $before, 'stock_after' => $after,
                    'note' => $data['note'] ?? ('Barang restok diterima dari permintaan #' . $requestId), 'created_at' => $now,
                ]);
                $newStatus = 'received';
            } elseif ($data['decision'] === 'approve') {
                if ($restock->status !== 'pending') return response()->json(['success' => false, 'message' => 'Hanya permintaan pending yang dapat disetujui.'], 422);
                $newStatus = 'approved';
            } else {
                if ($restock->status !== 'pending') return response()->json(['success' => false, 'message' => 'Hanya permintaan pending yang dapat ditolak.'], 422);
                $newStatus = 'rejected';
            }
            DB::table('restock_requests')->where('id', $requestId)->update([
                'status' => $newStatus,
                'reviewed_by' => $request->user()->id, 'review_note' => $data['note'] ?? null,
                'reviewed_at' => $now, 'updated_at' => $now,
            ]);
            $message = match ($newStatus) {
                'approved' => 'Permintaan restok disetujui. Stok belum berubah sampai barang diterima.',
                'received' => 'Barang diterima. Stok berhasil ditambahkan dan riwayat stok disimpan.',
                default => 'Permintaan restok ditolak.',
            };
            return response()->json(['success' => true, 'message' => $message]);
        });
    });

    // Tujuan transfer hanya dapat dikelola oleh role admin.
    Route::get('/admin/transfer-destinations', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $rows = DB::table('transfer_destinations')->orderBy('provider')->orderBy('id')
            ->get(['id', 'provider', 'account_name', 'account_number', 'is_active', 'created_at', 'updated_at']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/transfer-destinations', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'provider' => ['required', 'in:dana,ovo,gopay,shopeepay,bank_mandiri'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $now = now();
        $id = DB::table('transfer_destinations')->insertGetId([
            'provider' => $data['provider'], 'account_name' => trim($data['account_name']),
            'account_number' => trim($data['account_number']), 'is_active' => array_key_exists('is_active', $data) ? (int) $data['is_active'] : 1,
            'created_by' => $request->user()->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        return response()->json(['success' => true, 'message' => 'Tujuan transfer berhasil ditambahkan.', 'id' => $id], 201);
    });

    Route::patch('/admin/transfer-destinations/{destinationId}', function (Request $request, int $destinationId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        if (!DB::table('transfer_destinations')->where('id', $destinationId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Tujuan transfer tidak ditemukan.'], 404);
        }
        $data = $request->validate([
            'provider' => ['required', 'in:dana,ovo,gopay,shopeepay,bank_mandiri'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'max:80'],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::table('transfer_destinations')->where('id', $destinationId)->update([
            'provider' => $data['provider'], 'account_name' => trim($data['account_name']),
            'account_number' => trim($data['account_number']), 'is_active' => (int) $data['is_active'], 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Tujuan transfer berhasil diperbarui.']);
    });

    Route::delete('/admin/transfer-destinations/{destinationId}', function (Request $request, int $destinationId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $deleted = DB::table('transfer_destinations')->where('id', $destinationId)->delete();
        if (!$deleted) return response()->json(['success' => false, 'message' => 'Tujuan transfer tidak ditemukan.'], 404);
        return response()->json(['success' => true, 'message' => 'Tujuan transfer berhasil dihapus.']);
    });

    Route::get('/admin/staff', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $todayDate = now('Asia/Jakarta')->toDateString();
        $rows = DB::table('users as u')
            ->leftJoin('work_sessions as sh', function ($join) {
                $join->on('sh.user_id', '=', 'u.id')->whereNull('sh.ended_at');
            })
            ->whereIn('u.role', ['cashier', 'waiter', 'barista', 'chef', 'supervisor'])
            ->orderBy('u.role')->orderBy('u.name')
            ->get([
                'u.id', 'u.name', 'u.email', 'u.phone', 'u.role', 'u.created_at',
                DB::raw('CASE WHEN sh.id IS NULL THEN 0 ELSE 1 END AS is_on_duty'),
            ]);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/staff', function (Request $request) use ($denyUnlessRole, $normalizeEmailInput, $normalizePhoneInput) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => $normalizeEmailInput($request->input('email')),
            'phone' => $normalizePhoneInput($request->input('phone')),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'], 'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:cashier,waiter,barista,chef,supervisor'],
        ]);
        if (blank($data['email'] ?? null) && blank($data['phone'] ?? null)) return response()->json(['success' => false, 'message' => 'Email atau nomor HP wajib diisi.'], 422);
        if (!empty($data['email']) && DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$data['email']])->exists()) {
            throw ValidationException::withMessages(['email' => ['Email sudah terdaftar.']]);
        }
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
            'password_hash' => Hash::make($data['password']), 'role' => $data['role'],
        ]);
        return response()->json(['success' => true, 'message' => 'Akun karyawan berhasil dibuat.', 'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role]], 201);
    });

    // Admin menandai karyawan yang bertugas pada tanggal hari ini.
    Route::post('/admin/staff/{staffId}/duty', function (Request $request, int $staffId) use ($denyUnlessRole) {
        return app(\App\Http\Controllers\WorkforceController::class)->duty($request, $staffId);
    });

    Route::get('/admin/staff-report', [\App\Http\Controllers\WorkforceController::class, 'report']);
    Route::post('/admin/staff/{staffId}/password', [\App\Http\Controllers\WorkforceController::class, 'password'])->middleware('throttle:10,1');
    Route::delete('/admin/staff/{staffId}', [\App\Http\Controllers\WorkforceController::class, 'destroy']);

    Route::get('/admin/stock-movements', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $rows = DB::table('stock_movements as sm')->leftJoin('menu_items as m', 'm.id', '=', 'sm.menu_item_id')->leftJoin('users as u', 'u.id', '=', 'sm.user_id')
            ->orderByDesc('sm.created_at')->limit(150)->get(['sm.id', 'm.name as menu_name', 'u.name as staff_name', 'sm.movement_type', 'sm.quantity_change', 'sm.stock_before', 'sm.stock_after', 'sm.note', 'sm.created_at']);
        return response()->json(['success' => true, 'data' => $rows]);
    });


    // Grafik penjualan dan pengeluaran. Hanya Admin Utama yang dapat melihat keuangan.
    Route::get('/admin/finance-chart', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $period = $request->query('period', 'daily');
        if (!in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            return response()->json(['success' => false, 'message' => 'Periode grafik tidak valid.'], 422);
        }
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $now = $request->filled('date')
            ? \Carbon\Carbon::createFromFormat('!Y-m-d', $request->query('date'), 'Asia/Jakarta')
            : now('Asia/Jakarta');
        $isSqlite = DB::getDriverName() === 'sqlite';
        if ($period === 'daily') {
            $start = $now->copy()->startOfDay(); $end = $now->copy()->endOfDay();
            $bucketExpr = $isSqlite ? "CAST(strftime('%H', created_at) AS INTEGER)" : 'HOUR(created_at)';
            $labels = array_map(fn ($hour) => sprintf('%02d:00', $hour), range(0, 23));
        } elseif ($period === 'weekly') {
            $start = $now->copy()->startOfWeek(); $end = $now->copy()->endOfWeek();
            $bucketExpr = $isSqlite ? "((CAST(strftime('%w', created_at) AS INTEGER) + 6) % 7)" : 'WEEKDAY(created_at)';
            $labels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        } elseif ($period === 'monthly') {
            $start = $now->copy()->startOfMonth(); $end = $now->copy()->endOfMonth();
            $bucketExpr = $isSqlite ? "(CAST(strftime('%d', created_at) AS INTEGER) - 1)" : '(DAYOFMONTH(created_at) - 1)';
            $labels = array_map('strval', range(1, $now->daysInMonth));
        } else {
            $start = $now->copy()->startOfYear(); $end = $now->copy()->endOfYear();
            $bucketExpr = $isSqlite ? "(CAST(strftime('%m', created_at) AS INTEGER) - 1)" : '(MONTH(created_at) - 1)';
            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        }
        // Aggregate paid attempts to one recognized payment time per order to prevent duplicate totals.
        $paidPaymentTimes = DB::table('payments')->where('status', 'paid')
            ->select('order_id')->selectRaw('MIN(COALESCE(paid_at, updated_at)) as recognized_at')->groupBy('order_id');
        $recognizedAt = 'COALESCE(p.recognized_at, o.created_at)';
        $salesBucketExpr = str_replace('created_at', $recognizedAt, $bucketExpr);
        $salesRows = DB::table('orders as o')->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
            ->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')
            ->whereRaw($recognizedAt . ' >= ?', [$start])->whereRaw($recognizedAt . ' <= ?', [$end])
            ->selectRaw($salesBucketExpr . ' as bucket, SUM(o.total_amount) as total')
            ->groupBy('bucket')->get()->keyBy(fn ($row) => (int) $row->bucket);
        $expenseBucketExpr = $period === 'daily' ? $bucketExpr : str_replace('created_at', 'expense_date', $bucketExpr);
        $expenseRows = DB::table('expenses')
            ->when($period === 'daily', fn ($q) => $q->whereDate('expense_date', $now->toDateString())->where('created_at', '>=', $start)->where('created_at', '<=', $end), fn ($q) => $q->where('expense_date', '>=', $start->toDateString())->where('expense_date', '<=', $end->toDateString()))
            ->selectRaw($expenseBucketExpr . ' as bucket, SUM(amount) as total')
            ->groupBy('bucket')->get()->keyBy(fn ($row) => (int) $row->bucket);
        $hppBucketExpr = str_replace('created_at', $recognizedAt, $bucketExpr);
        $hppRows = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
            ->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')
            ->whereNotNull('oi.total_hpp_snapshot')->whereRaw($recognizedAt . ' >= ?', [$start])->whereRaw($recognizedAt . ' <= ?', [$end])
            ->selectRaw($hppBucketExpr . ' as bucket, SUM(oi.total_hpp_snapshot) as total')
            ->groupBy('bucket')->get()->keyBy(fn ($row) => (int) $row->bucket);
        $sales = []; $expenses = []; $hpp = [];
        foreach (array_keys($labels) as $key) {
            $sales[] = (float) ($salesRows[$key]->total ?? 0);
            $expenses[] = (float) ($expenseRows[$key]->total ?? 0);
            $hpp[] = (float) ($hppRows[$key]->total ?? 0);
        }
        $uncostedLines = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
            ->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')
            ->whereNull('oi.total_hpp_snapshot')->whereRaw($recognizedAt . ' >= ?', [$start])->whereRaw($recognizedAt . ' <= ?', [$end])->count();
        $costedSnapshots = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
            ->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')
            ->whereNotNull('oi.total_hpp_snapshot')->whereRaw($recognizedAt . ' >= ?', [$start])->whereRaw($recognizedAt . ' <= ?', [$end])
            ->pluck('oi.recipe_snapshot');
        $unverifiedCostLines = $costedSnapshots->filter(function ($snapshot) {
            $lines = is_string($snapshot) ? json_decode($snapshot, true) : null;
            return !is_array($lines) || collect($lines)->isEmpty() || collect($lines)->contains(fn ($line) => !is_array($line) || !($line['cost_verified'] ?? false));
        })->count();
        return response()->json(['success' => true, 'data' => [
            'date' => $now->toDateString(),
            'first_date' => collect([DB::table('orders')->min('created_at'), DB::table('expenses')->min('expense_date'), DB::table('users')->min('created_at')])->filter()->min(),
            'period' => $period, 'labels' => $labels, 'sales' => $sales, 'expenses' => $expenses, 'hpp' => $hpp,
            'sales_total' => array_sum($sales), 'expense_total' => array_sum($expenses), 'hpp_total' => array_sum($hpp),
            'estimated_gross_profit' => array_sum($sales) - array_sum($hpp),
            'estimated_operating_result' => array_sum($sales) - array_sum($hpp) - array_sum($expenses),
            'uncosted_lines' => $uncostedLines,
            'unverified_cost_lines' => $unverifiedCostLines,
        ]]);
    });

    Route::get('/admin/expenses', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $rows = DB::table('expenses as e')->leftJoin('users as u', 'u.id', '=', 'e.created_by')
            ->orderByDesc('e.created_at')->orderByDesc('e.id')->limit(100)
            ->get(['e.id', 'e.title', 'e.amount', 'e.category', 'e.expense_date', 'e.receipt_path', 'e.note', 'u.name as recorded_by_name', 'e.created_at']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/expenses', function (Request $request) use ($denyUnlessRole, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'category' => ['nullable', 'in:raw_material,utilities,rent,payroll,maintenance,marketing,other'],
            'expense_date' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $expenseDate = $data['expense_date'] ?? now('Asia/Jakarta')->toDateString();
        $id = DB::transaction(function () use ($request, $data, $expenseDate, $assertBusinessDayOpen) {
            DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            $assertBusinessDayOpen($expenseDate);
            return DB::table('expenses')->insertGetId([
                'title' => trim($data['title']), 'amount' => $data['amount'],
                'category' => $data['category'] ?? 'other', 'expense_date' => $expenseDate,
                'note' => $data['note'] ?? null, 'created_by' => $request->user()->id,
                'created_at' => now('Asia/Jakarta'), 'updated_at' => now('Asia/Jakarta'),
            ]);
        });
        return response()->json(['success' => true, 'message' => 'Pengeluaran berhasil dicatat.', 'id' => $id], 201);
    });

    // ---------- Bahan baku ----------
    Route::get('/admin/ingredient-categories', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        return response()->json(['success' => true, 'data' => DB::table('ingredient_categories')->where('is_active', 1)->orderBy('sort_order')->get()]);
    });
    Route::post('/admin/ingredient-categories', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:ingredient_categories,name'], 'area' => ['required', 'in:bar,kitchen,packaging,other']]);
        $id = DB::table('ingredient_categories')->insertGetId(['name' => trim($data['name']), 'area' => $data['area'], 'sort_order' => (int) DB::table('ingredient_categories')->max('sort_order') + 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['success' => true, 'id' => $id, 'message' => 'Kategori bahan ditambahkan.'], 201);
    });
    Route::patch('/admin/ingredient-categories/{categoryId}', function (Request $request, int $categoryId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:100', 'unique:ingredient_categories,name,' . $categoryId], 'area' => ['sometimes', 'required', 'in:bar,kitchen,packaging,other'], 'is_active' => ['sometimes', 'required', 'boolean']]);
        if (!DB::table('ingredient_categories')->where('id', $categoryId)->exists()) return response()->json(['success' => false, 'message' => 'Kategori bahan tidak ditemukan.'], 404);
        DB::table('ingredient_categories')->where('id', $categoryId)->update($data + ['updated_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Kategori bahan diperbarui.']);
    });
    Route::get('/admin/warehouse-items', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'chef'])) return $deny;
        $rows = DB::table('warehouse_items as w')->leftJoin('users as u', 'u.id', '=', 'w.created_by')
            ->where('w.is_active', 1)->orderBy('w.name')
            ->get(['w.id', 'w.name', 'w.purchase_unit', 'w.base_unit', 'w.conversion_to_base', 'w.package_size', 'w.current_stock', 'w.minimum_stock', 'w.critical_stock', 'w.unit_cost', 'u.name as created_by_name']);
        return response()->json(['success' => true, 'data' => $rows]);
    });
    Route::post('/admin/warehouse-items', function (Request $request) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'purchase_unit' => ['required', 'in:gram,kg,ml,liter,pcs,dus'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'package_size' => ['required_if:purchase_unit,dus', 'nullable', 'numeric', 'gt:0', 'max:999999'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'critical_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ]);
        return DB::transaction(function () use ($request, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $unit = $data['purchase_unit'];
            $baseUnit = in_array($unit, ['kg', 'gram'], true) ? 'gram' : (in_array($unit, ['liter', 'ml'], true) ? 'ml' : 'pcs');
            $factor = match ($unit) {
                'kg', 'liter' => 1000.0,
                'dus' => (float) $data['package_size'],
                default => 1.0,
            };
            $quantity = round((float) $data['quantity'] * $factor, 3);
            $unitCost = $factor > 0 ? round((float) $data['unit_price'] / $factor, 2) : 0.0;
            $now = now('Asia/Jakarta');
            $id = DB::table('warehouse_items')->insertGetId([
                'name' => trim($data['name']), 'purchase_unit' => $unit, 'base_unit' => $baseUnit,
                'conversion_to_base' => $factor, 'package_size' => $data['package_size'] ?? null,
                'current_stock' => $quantity,
                'minimum_stock' => round((float) ($data['minimum_stock'] ?? 0) * $factor, 3),
                'critical_stock' => round((float) ($data['critical_stock'] ?? 0) * $factor, 3),
                'unit_cost' => $unitCost, 'created_by' => $request->user()->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('warehouse_stock_movements')->insert([
                'warehouse_item_id' => $id, 'user_id' => $request->user()->id, 'movement_type' => 'opening',
                'entered_quantity' => $data['quantity'], 'entered_unit' => $unit, 'quantity_change' => $quantity,
                'stock_before' => 0, 'stock_after' => $quantity, 'unit_cost' => $unitCost,
                'total_cost' => round((float) $data['quantity'] * (float) $data['unit_price'], 2),
                'occurred_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Barang gudang berhasil ditambahkan.', 'id' => $id], 201);
        });
    });
    Route::post('/admin/warehouse-items/{warehouseItemId}/stock-in', function (Request $request, int $warehouseItemId) use ($denyUnlessRole, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);
        return DB::transaction(function () use ($request, $warehouseItemId, $data, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $item = DB::table('warehouse_items')->where('id', $warehouseItemId)->where('is_active', 1)->lockForUpdate()->first();
            if (!$item) return response()->json(['success' => false, 'message' => 'Barang gudang tidak ditemukan.'], 404);
            $factor = (float) $item->conversion_to_base;
            if ($factor <= 0) throw ValidationException::withMessages(['unit' => ['Konversi satuan barang tidak valid.']]);
            $added = round($data['quantity'] * $factor, 3);
            if ($added <= 0) throw ValidationException::withMessages(['quantity' => ['Jumlah terlalu kecil.']]);
            $before = (float) $item->current_stock;
            $after = round($before + $added, 3);
            $total = round($data['quantity'] * $data['unit_price'], 2);
            $cost = round(($before * (float) $item->unit_cost + $total) / $after, 2);
            $now = now('Asia/Jakarta');
            DB::table('warehouse_items')->where('id', $item->id)->update(['current_stock' => $after, 'unit_cost' => $cost, 'updated_at' => $now]);
            DB::table('warehouse_stock_movements')->insert([
                'warehouse_item_id' => $item->id, 'user_id' => $request->user()->id, 'movement_type' => 'stock_in',
                'entered_quantity' => $data['quantity'], 'entered_unit' => $item->purchase_unit,
                'quantity_change' => $added, 'stock_before' => $before, 'stock_after' => $after,
                'unit_cost' => round($data['unit_price'] / $factor, 2), 'total_cost' => $total,
                'occurred_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Stok gudang ditambahkan dan riwayat barang masuk tercatat.']);
        });
    });

    Route::post('/admin/ingredients/from-warehouse', function (Request $request) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'warehouse_item_id' => ['required', 'integer', 'exists:warehouse_items,id'],
            'category_id' => ['nullable', 'integer', 'exists:ingredient_categories,id'],
        ]);
        return DB::transaction(function () use ($request, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $item = DB::table('warehouse_items')->where('id', $data['warehouse_item_id'])->where('is_active', 1)->lockForUpdate()->first();
            if (!$item) return response()->json(['success' => false, 'message' => 'Barang gudang tidak ditemukan atau tidak aktif.'], 404);
            if (DB::table('ingredients')->where('warehouse_item_id', $item->id)->exists()) {
                return response()->json(['success' => false, 'message' => 'Barang ini sudah tersedia di daftar persediaan.'], 409);
            }
            $now = now('Asia/Jakarta');
            $id = DB::table('ingredients')->insertGetId([
                'name' => $item->name, 'unit' => $item->base_unit, 'current_stock' => 0,
                'minimum_stock' => $item->minimum_stock, 'critical_stock' => $item->critical_stock,
                'unit_cost' => $item->unit_cost, 'category_id' => $data['category_id'] ?? null,
                'ingredient_type' => 'raw_material', 'preparation_recipe_status' => 'pending',
                'cost_source' => 'warehouse', 'is_active' => 1, 'created_by' => $request->user()->id,
                'warehouse_item_id' => $item->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Bahan dihubungkan dari Gudang dan muncul di daftar persediaan.', 'id' => $id], 201);
        });
    });
    Route::post('/admin/warehouse-items/{warehouseItemId}/withdraw', function (Request $request, int $warehouseItemId) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate([
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit' => ['required', 'in:gram,kg,ml,liter,pcs,dus'],
        ]);
        return DB::transaction(function () use ($request, $warehouseItemId, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $item = DB::table('warehouse_items')->where('id', $warehouseItemId)->where('is_active', 1)->lockForUpdate()->first();
            $ingredient = DB::table('ingredients')->where('id', $data['ingredient_id'])->where('warehouse_item_id', $warehouseItemId)->where('is_active', 1)->lockForUpdate()->first();
            if (!$item || !$ingredient) return response()->json(['success' => false, 'message' => 'Bahan tidak terhubung dengan barang gudang ini.'], 404);
            $unit = $data['unit'];
            $baseUnit = strtolower($item->base_unit);
            $weightBase = in_array($baseUnit, ['gram', 'g', 'kg'], true);
            $volumeBase = in_array($baseUnit, ['ml', 'liter', 'l'], true);
            $countBase = in_array($baseUnit, ['pcs', 'dus'], true);
            $compatible = $weightBase
                ? in_array($unit, ['gram', 'g', 'kg'], true)
                : ($volumeBase ? in_array($unit, ['ml', 'liter', 'l'], true)
                    : ($countBase ? in_array($unit, ['pcs', 'dus'], true) : $unit === $baseUnit));
            if (!$compatible || ($unit === 'dus' && $baseUnit !== 'dus' && (float) ($item->package_size ?? 0) <= 0)) {
                throw ValidationException::withMessages(['unit' => ['Satuan pengambilan tidak cocok dengan satuan dasar barang gudang.']]);
            }
            $factor = match (true) {
                $baseUnit === 'kg' && $unit === 'kg' => 1.0,
                $baseUnit === 'kg' && in_array($unit, ['gram', 'g'], true) => 0.001,
                $baseUnit === 'liter' && $unit === 'liter' => 1.0,
                $baseUnit === 'liter' && $unit === 'ml' => 0.001,
                $baseUnit === 'l' && $unit === 'l' => 1.0,
                $baseUnit === 'l' && $unit === 'ml' => 0.001,
                $baseUnit === 'ml' && in_array($unit, ['liter', 'l'], true) => 1000.0,
                in_array($baseUnit, ['gram', 'g'], true) && $unit === 'kg' => 1000.0,
                in_array($baseUnit, ['gram', 'g'], true) && in_array($unit, ['gram', 'g'], true) => 1.0,
                $baseUnit === 'dus' && $unit === 'dus' => 1.0,
                $unit === 'dus' => (float) $item->package_size,
                default => 1.0,
            };
            $withdrawn = round((float) $data['quantity'] * $factor, 3);
            $before = (float) $item->current_stock;
            if ($withdrawn > $before + 0.000001) {
                throw ValidationException::withMessages(['quantity' => ['Stok gudang tidak cukup. Sisa: ' . number_format($before, 3, ',', '.') . ' ' . $item->base_unit . '.']]);
            }
            $after = round(max(0, $before - $withdrawn), 3);
            $ingredientAfter = round((float) $ingredient->current_stock + $withdrawn, 3);
            $now = now('Asia/Jakarta');
            $cost = round($withdrawn * (float) $item->unit_cost, 2);
            DB::table('warehouse_items')->where('id', $item->id)->update(['current_stock' => $after, 'updated_at' => $now]);
            DB::table('ingredients')->where('id', $ingredient->id)->update([
                'current_stock' => $ingredientAfter, 'stock_verified_at' => null, 'updated_at' => $now,
            ]);
            DB::table('warehouse_stock_movements')->insert([
                'warehouse_item_id' => $item->id, 'ingredient_id' => $ingredient->id,
                'user_id' => $request->user()->id, 'movement_type' => 'withdrawal',
                'entered_quantity' => $data['quantity'], 'entered_unit' => $unit, 'quantity_change' => -$withdrawn,
                'stock_before' => $before, 'stock_after' => $after, 'unit_cost' => $item->unit_cost,
                'total_cost' => $cost, 'occurred_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('ingredient_stock_movements')->insert([
                'ingredient_id' => $ingredient->id, 'user_id' => $request->user()->id,
                'movement_type' => 'warehouse_withdrawal', 'quantity_change' => $withdrawn,
                'stock_before' => $ingredient->current_stock, 'stock_after' => $ingredientAfter,
                'unit_cost' => $item->unit_cost, 'note' => 'Pengambilan dari Gudang: ' . $data['quantity'] . ' ' . $unit,
                'created_at' => $now,
            ]);
            return response()->json([
                'success' => true, 'message' => 'Pengambilan gudang tercatat.',
                'quantity_base' => $withdrawn, 'unit_cost' => (float) $item->unit_cost,
                'total_cost' => $cost, 'withdrawn_at' => $now->toIso8601String(),
                'withdrawn_by' => $request->user()->name,
            ]);
        });
    });
    Route::get('/admin/warehouse-items/{warehouseItemId}/movements', function (Request $request, int $warehouseItemId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'chef'])) return $deny;
        $rows = DB::table('warehouse_stock_movements as m')->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.warehouse_item_id', $warehouseItemId)->orderByDesc('m.occurred_at')->limit(50)
            ->get(['m.id', 'm.movement_type', 'm.entered_quantity', 'm.entered_unit', 'm.quantity_change', 'm.stock_before', 'm.stock_after', 'm.unit_cost', 'm.total_cost', 'm.occurred_at', 'u.name as user_name']);
        return response()->json(['success' => true, 'data' => $rows]);
    });
    Route::get('/admin/warehouse-movements', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'chef'])) return $deny;
        $rows = DB::table('warehouse_stock_movements as m')->join('warehouse_items as w', 'w.id', '=', 'm.warehouse_item_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.user_id')->whereIn('m.movement_type', ['opening', 'restock', 'stock_in', 'withdrawal'])
            ->orderByDesc('m.occurred_at')->limit(100)
            ->get(['m.id', 'm.warehouse_item_id', 'w.name as item_name', 'm.movement_type', 'm.entered_quantity', 'm.entered_unit', 'm.quantity_change', 'm.stock_after', 'm.unit_cost', 'm.total_cost', 'm.occurred_at', 'u.name as user_name']);
        return response()->json(['success' => true, 'data' => $rows]);
    });
    Route::get('/admin/ingredients', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        $rows = DB::table('ingredients as i')->leftJoin('ingredient_categories as c', 'c.id', '=', 'i.category_id')->leftJoin('warehouse_items as w', 'w.id', '=', 'i.warehouse_item_id')->orderBy('i.is_active', 'desc')->orderBy('i.name')
            ->get(['i.id', 'i.name', 'i.unit', 'i.ingredient_type', 'i.preparation_recipe_status', 'i.current_stock', 'i.minimum_stock', 'i.critical_stock', 'i.unit_cost', 'i.is_active', 'i.category_id', 'c.name as category_name', 'c.area', 'i.supplier_name', 'i.stock_verified_at', 'i.cost_verified_at', 'i.cost_source', 'i.last_stock_in_at', 'i.warehouse_item_id', 'w.current_stock as warehouse_stock', 'w.unit_cost as warehouse_unit_cost', 'w.base_unit as warehouse_unit', 'w.purchase_unit as warehouse_purchase_unit']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/ingredients', function (Request $request) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'unit' => ['required', 'string', 'max:30'],
            'current_stock' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'critical_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'category_id' => ['nullable', 'integer', 'exists:ingredient_categories,id'],
            'supplier_name' => ['nullable', 'string', 'max:160'],
            'ingredient_type' => ['nullable', 'in:raw_material,semi_finished'],
        ]);
        return DB::transaction(function () use ($request, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $now = now('Asia/Jakarta');
            $id = DB::table('ingredients')->insertGetId([
                'name' => trim($data['name']), 'unit' => trim($data['unit']),
                'current_stock' => $data['current_stock'], 'minimum_stock' => $data['minimum_stock'] ?? 0,
                'unit_cost' => $data['unit_cost'] ?? 0, 'critical_stock' => $data['critical_stock'] ?? 0,
                'category_id' => $data['category_id'] ?? null, 'supplier_name' => $data['supplier_name'] ?? null,
                'ingredient_type' => $data['ingredient_type'] ?? 'raw_material',
                'preparation_recipe_status' => 'pending',
                'cost_source' => array_key_exists('unit_cost', $data) ? 'admin_estimate' : 'unverified',
                'is_active' => 1, 'created_by' => $request->user()->id,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stock = (float) $data['current_stock'];
            
            if ($stock > 0) {
                DB::table('ingredient_stock_movements')->insert([
                    'ingredient_id' => $id, 'user_id' => $request->user()->id, 'movement_type' => 'opening',
                    'quantity_change' => $stock, 'stock_before' => 0, 'stock_after' => $stock,
                    'unit_cost' => $data['unit_cost'] ?? 0, 'note' => 'Stok awal bahan baku', 'created_at' => $now,
                ]);
            }
            return response()->json(['success' => true, 'message' => 'Bahan baku berhasil ditambahkan.', 'id' => $id], 201);
        });
    });

    Route::patch('/admin/ingredients/{ingredientId}', function (Request $request, int $ingredientId) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:160'], 'unit' => ['sometimes', 'required', 'string', 'max:30'],
            'minimum_stock' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999999'],
            'unit_cost' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999999999'],
            'critical_stock' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999999'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:ingredient_categories,id'],
            'supplier_name' => ['sometimes', 'nullable', 'string', 'max:160'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);
        return DB::transaction(function () use ($request, $ingredientId, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $ingredient = DB::table('ingredients')->where('id', $ingredientId)->lockForUpdate()->first();
            if (!$ingredient) return response()->json(['success' => false, 'message' => 'Bahan baku tidak ditemukan.'], 404);
            if (array_key_exists('is_active', $data) && !(bool) $data['is_active'] && (float) $ingredient->current_stock > 0.000001) {
                throw ValidationException::withMessages(['is_active' => ['Stok bahan masih ada. Hitung dan selesaikan stok melalui Stock Opname sebelum menonaktifkan bahan.']]);
            }
            $costChanged = array_key_exists('unit_cost', $data)
                && round((float) $data['unit_cost'], 2) !== round((float) $ingredient->unit_cost, 2);
            $unitChanged = array_key_exists('unit', $data) && trim($data['unit']) !== $ingredient->unit;
            $updates = $data + ['updated_at' => now('Asia/Jakarta')];
            if ($unitChanged) $updates['unit'] = trim($data['unit']);
            if ($costChanged) $updates += ['cost_source' => 'admin_estimate', 'cost_verified_at' => null];
            DB::table('ingredients')->where('id', $ingredientId)->update($updates);
            if ($costChanged) {
                DB::table('inventory_audit_logs')->insert([
                    'user_id' => $request->user()->id, 'action' => 'ingredient_cost_changed', 'entity_type' => 'ingredient', 'entity_id' => $ingredientId,
                    'note' => 'Biaya satuan diubah dari Rp' . number_format((float) $ingredient->unit_cost, 2, ',', '.') . ' menjadi Rp' . number_format((float) $data['unit_cost'], 2, ',', '.') . '. Verifikasi HPP dibatalkan sampai harga dikonfirmasi.',
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }
            if ($unitChanged) {
                DB::table('inventory_audit_logs')->insert([
                    'user_id' => $request->user()->id, 'action' => 'ingredient_unit_changed', 'entity_type' => 'ingredient', 'entity_id' => $ingredientId,
                    'note' => 'Satuan bahan ' . $ingredient->name . ' diubah dari ' . $ingredient->unit . ' menjadi ' . trim($data['unit']) . '. Resep terkait perlu divalidasi ulang.',
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }
            if ($unitChanged || (array_key_exists('is_active', $data) && !(bool) $data['is_active'])) {
                $affectedMenuIds = DB::table('menu_recipe_ingredients')->where('ingredient_id', $ingredientId)->distinct()->pluck('menu_item_id');
                if ($affectedMenuIds->isNotEmpty()) {
                    DB::table('menu_items')->whereIn('id', $affectedMenuIds)->update(['recipe_status' => 'pending', 'recipe_validated_by' => null, 'recipe_validated_at' => null, 'updated_at' => now('Asia/Jakarta')]);
                }
                $affectedPreparedOutputs = DB::table('ingredient_preparation_recipe_lines')->where('ingredient_id', $ingredientId)->distinct()->pluck('semi_finished_ingredient_id');
                if ($affectedPreparedOutputs->isNotEmpty()) {
                    DB::table('ingredients')->whereIn('id', $affectedPreparedOutputs)->update(['preparation_recipe_status' => 'pending', 'preparation_recipe_validated_by' => null, 'preparation_recipe_validated_at' => null, 'updated_at' => now('Asia/Jakarta')]);
                }
            }
            return response()->json(['success' => true, 'message' => 'Data bahan baku diperbarui.']);
        });
    });
    Route::post('/admin/ingredients/{ingredientId}/verify-cost', function (Request $request, int $ingredientId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate(['source' => ['required', 'in:invoice,verified_supplier,other'], 'note' => ['nullable', 'string', 'max:1000']]);
        return DB::transaction(function () use ($request, $ingredientId, $data) {
            $ingredient = DB::table('ingredients')->where('id', $ingredientId)->lockForUpdate()->first(['id', 'name', 'unit_cost']);
            if (!$ingredient) return response()->json(['success' => false, 'message' => 'Bahan baku tidak ditemukan.'], 404);
            $now = now('Asia/Jakarta');
            DB::table('ingredients')->where('id', $ingredientId)->update(['cost_source' => $data['source'], 'cost_verified_at' => $now, 'updated_at' => $now]);
            $auditNote = $data['note'] ?? 'HPP bahan ' . $ingredient->name . ' diverifikasi pada biaya Rp' . number_format((float) $ingredient->unit_cost, 2, ',', '.') . ' per satuan.';
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'ingredient_cost_verified', 'entity_type' => 'ingredient', 'entity_id' => $ingredientId, 'note' => $auditNote, 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Biaya satuan bahan diverifikasi.']);
        });
    });

    Route::post('/admin/ingredients/{ingredientId}/stock-in', function (Request $request, int $ingredientId) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'supplier_name' => ['nullable', 'string', 'max:160'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'note' => ['required', 'string', 'max:1000'],
        ]);
        return DB::transaction(function () use ($request, $ingredientId, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $ingredient = DB::table('ingredients')->where('id', $ingredientId)->lockForUpdate()->first();
            if (!$ingredient || !(bool) $ingredient->is_active) return response()->json(['success' => false, 'message' => 'Bahan baku tidak aktif atau tidak ditemukan.'], 404);
            $before = (float) $ingredient->current_stock;
            $received = (float) $data['quantity'];
            $after = round($before + $received, 3);
            $purchaseUnitCost = (float) ($data['unit_cost'] ?? $ingredient->unit_cost);
            $weightedUnitCost = $after > 0 ? round((($before * (float) $ingredient->unit_cost) + ($received * $purchaseUnitCost)) / $after, 2) : $purchaseUnitCost;
            $now = now('Asia/Jakarta');
            DB::table('ingredients')->where('id', $ingredientId)->update([
                'current_stock' => $after, 'unit_cost' => $weightedUnitCost, 'cost_source' => 'purchase_unverified',
                'cost_verified_at' => null, 'stock_verified_at' => null, 'last_stock_in_at' => $now, 'updated_at' => $now,
            ]);
            $purchaseId = DB::table('stock_purchases')->insertGetId([
                'purchase_number' => 'PB' . $now->format('ymdHis') . random_int(100, 9999),
                'supplier_name' => $data['supplier_name'] ?? $ingredient->supplier_name, 'invoice_number' => $data['invoice_number'] ?? null,
                'purchased_at' => $now, 'received_by' => $request->user()->id,
                'total_cost' => round($received * $purchaseUnitCost, 2),
                'note' => $data['note'], 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('stock_purchase_details')->insert([
                'purchase_id' => $purchaseId, 'ingredient_id' => $ingredientId, 'quantity_received' => $received,
                'unit' => $ingredient->unit, 'unit_cost' => $purchaseUnitCost,
                'line_total' => round($received * $purchaseUnitCost, 2), 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('ingredient_stock_movements')->insert([
                'ingredient_id' => $ingredientId, 'user_id' => $request->user()->id, 'movement_type' => 'restock',
                'quantity_change' => $data['quantity'], 'stock_before' => $before, 'stock_after' => $after,
                'unit_cost' => $purchaseUnitCost, 'note' => $data['note'], 'created_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Stok masuk tercatat. Biaya rata-rata diperbarui dan menunggu verifikasi nota.']);
        });
    });

    Route::get('/admin/menu-recipes', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $rows = DB::table('menu_recipe_ingredients as r')->join('menu_items as m', 'm.id', '=', 'r.menu_item_id')
            ->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')->whereNull('m.deleted_at')
            ->orderBy('m.name')->orderBy('i.name')
            ->get(['r.id', 'r.menu_item_id', 'm.name as menu_name', 'r.ingredient_id', 'i.name as ingredient_name', 'i.unit', 'i.ingredient_type', 'r.quantity_per_serving']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::put('/admin/menu-items/{menuId}/recipe', function (Request $request, int $menuId) use ($denyUnlessRole, $assertInventoryUnlocked) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        if (!DB::table('menu_items')->where('id', $menuId)->whereNull('deleted_at')->exists()) return response()->json(['success' => false, 'message' => 'Menu tidak ditemukan.'], 404);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.ingredient_id' => ['required', 'integer', 'distinct', 'exists:ingredients,id'],
            'items.*.quantity_per_serving' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ]);
        return DB::transaction(function () use ($request, $menuId, $data, $assertInventoryUnlocked) {
            $assertInventoryUnlocked();
            $now = now('Asia/Jakarta');
            DB::table('menu_recipe_ingredients')->where('menu_item_id', $menuId)->delete();
            foreach ($data['items'] as $line) {
                $ingredient = DB::table('ingredients')->where('id', $line['ingredient_id'])->where('is_active', 1)->first(['id']);
                if (!$ingredient) throw ValidationException::withMessages(['items' => ['Semua bahan dalam resep harus aktif.']]);
                DB::table('menu_recipe_ingredients')->insert([
                    'menu_item_id' => $menuId, 'ingredient_id' => $line['ingredient_id'],
                    'quantity_per_serving' => $line['quantity_per_serving'], 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            DB::table('menu_items')->where('id', $menuId)->update(['recipe_status' => 'pending', 'recipe_validated_by' => null, 'recipe_validated_at' => null, 'updated_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'recipe_updated', 'entity_type' => 'menu_item', 'entity_id' => $menuId, 'note' => 'Resep diperbarui dan menunggu validasi cafe.', 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Resep disimpan dengan status menunggu validasi cafe.']);
        });
    });

    Route::post('/admin/menu-items/{menuId}/recipe/validate', function (Request $request, int $menuId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        return DB::transaction(function () use ($request, $menuId) {
            $menu = DB::table('menu_items')->where('id', $menuId)->whereNull('deleted_at')->lockForUpdate()->first(['id', 'name']);
            if (!$menu) return response()->json(['success' => false, 'message' => 'Menu tidak ditemukan.'], 404);
            $recipeCount = DB::table('menu_recipe_ingredients')->where('menu_item_id', $menuId)->count();
            $activeCount = DB::table('menu_recipe_ingredients as r')->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')->where('r.menu_item_id', $menuId)->where('i.is_active', 1)->count();
            if ($recipeCount === 0 || $recipeCount !== $activeCount) return response()->json(['success' => false, 'message' => 'Resep kosong atau memiliki bahan nonaktif.'], 422);
            $now = now('Asia/Jakarta');
            DB::table('menu_items')->where('id', $menuId)->update(['recipe_status' => 'validated', 'recipe_validated_by' => $request->user()->id, 'recipe_validated_at' => $now, 'updated_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'recipe_validated', 'entity_type' => 'menu_item', 'entity_id' => $menuId, 'note' => 'Resep divalidasi cafe.', 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Resep ' . $menu->name . ' divalidasi.']);
        });
    });

    Route::get('/admin/ingredient-preparation-recipes', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'chef'])) return $deny;
        $rows = DB::table('ingredient_preparation_recipe_lines as r')
            ->join('ingredients as output', 'output.id', '=', 'r.semi_finished_ingredient_id')
            ->join('ingredients as component', 'component.id', '=', 'r.ingredient_id')
            ->where('output.ingredient_type', 'semi_finished')->orderBy('output.name')->orderBy('component.name')
            ->get(['r.id', 'r.semi_finished_ingredient_id', 'output.name as semi_finished_name', 'output.unit as output_unit',
                'output.preparation_recipe_status', 'r.ingredient_id', 'component.name as ingredient_name', 'component.unit', 'r.quantity_per_unit']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::put('/admin/ingredients/{ingredientId}/preparation-recipe', function (Request $request, int $ingredientId) use ($denyUnlessRole, $assertInventoryUnlocked) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.ingredient_id' => ['required', 'integer', 'distinct', 'exists:ingredients,id'],
            'items.*.quantity_per_unit' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ]);
        return DB::transaction(function () use ($request, $ingredientId, $data, $assertInventoryUnlocked) {
            $assertInventoryUnlocked();
            $output = DB::table('ingredients')->where('id', $ingredientId)->where('is_active', 1)->lockForUpdate()->first(['id', 'ingredient_type']);
            if (!$output || $output->ingredient_type !== 'semi_finished') return response()->json(['success' => false, 'message' => 'Bahan setengah jadi tidak ditemukan atau tidak aktif.'], 404);
            DB::table('ingredient_preparation_recipe_lines')->where('semi_finished_ingredient_id', $ingredientId)->delete();
            foreach ($data['items'] as $line) {
                $component = DB::table('ingredients')->where('id', $line['ingredient_id'])->where('is_active', 1)->first(['id', 'ingredient_type']);
                if (!$component || $component->ingredient_type !== 'raw_material' || (int) $component->id === $ingredientId) {
                    throw ValidationException::withMessages(['items' => ['Resep produksi hanya boleh memakai bahan mentah aktif.']]);
                }
                DB::table('ingredient_preparation_recipe_lines')->insert([
                    'semi_finished_ingredient_id' => $ingredientId, 'ingredient_id' => $line['ingredient_id'],
                    'quantity_per_unit' => $line['quantity_per_unit'], 'created_at' => now('Asia/Jakarta'), 'updated_at' => now('Asia/Jakarta'),
                ]);
            }
            $now = now('Asia/Jakarta');
            DB::table('ingredients')->where('id', $ingredientId)->update(['preparation_recipe_status' => 'pending', 'preparation_recipe_validated_by' => null, 'preparation_recipe_validated_at' => null, 'updated_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'preparation_recipe_updated', 'entity_type' => 'ingredient', 'entity_id' => $ingredientId, 'note' => 'Resep produksi barang setengah jadi diperbarui dan menunggu validasi.', 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Resep produksi disimpan dan menunggu validasi.']);
        });
    });

    Route::post('/admin/ingredients/{ingredientId}/preparation-recipe/validate', function (Request $request, int $ingredientId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        return DB::transaction(function () use ($request, $ingredientId) {
            $output = DB::table('ingredients')->where('id', $ingredientId)->where('ingredient_type', 'semi_finished')->where('is_active', 1)->lockForUpdate()->first(['id', 'name']);
            if (!$output) return response()->json(['success' => false, 'message' => 'Bahan setengah jadi tidak ditemukan atau tidak aktif.'], 404);
            $lines = DB::table('ingredient_preparation_recipe_lines as r')->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')->where('r.semi_finished_ingredient_id', $ingredientId)->get(['i.is_active', 'i.ingredient_type']);
            if ($lines->isEmpty() || $lines->contains(fn ($line) => !(bool) $line->is_active || $line->ingredient_type !== 'raw_material')) {
                return response()->json(['success' => false, 'message' => 'Resep produksi kosong atau menggunakan bahan mentah nonaktif.'], 422);
            }
            $now = now('Asia/Jakarta');
            DB::table('ingredients')->where('id', $ingredientId)->update(['preparation_recipe_status' => 'validated', 'preparation_recipe_validated_by' => $request->user()->id, 'preparation_recipe_validated_at' => $now, 'updated_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'preparation_recipe_validated', 'entity_type' => 'ingredient', 'entity_id' => $ingredientId, 'note' => 'Resep produksi barang setengah jadi divalidasi.', 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Resep produksi ' . $output->name . ' divalidasi.']);
        });
    });

    Route::post('/admin/ingredients/{ingredientId}/produce', function (Request $request, int $ingredientId) use ($denyUnlessRole, $assertInventoryUnlocked, $assertBusinessDayOpen) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'chef'])) return $deny;
        $data = $request->validate(['quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'], 'note' => ['required', 'string', 'min:3', 'max:1000']]);
        return DB::transaction(function () use ($request, $ingredientId, $data, $assertInventoryUnlocked, $assertBusinessDayOpen) {
            $assertBusinessDayOpen();
            $assertInventoryUnlocked();
            $output = DB::table('ingredients')->where('id', $ingredientId)->lockForUpdate()->first();
            if (!$output || !(bool) $output->is_active || $output->ingredient_type !== 'semi_finished') return response()->json(['success' => false, 'message' => 'Barang setengah jadi tidak ditemukan atau tidak aktif.'], 404);
            if ($output->preparation_recipe_status !== 'validated') return response()->json(['success' => false, 'message' => 'Resep produksinya belum divalidasi.'], 422);
            $quantityProduced = round((float) $data['quantity'], 3);
            $recipe = DB::table('ingredient_preparation_recipe_lines as r')->join('ingredients as i', 'i.id', '=', 'r.ingredient_id')
                ->where('r.semi_finished_ingredient_id', $ingredientId)->orderBy('i.id')
                ->get(['i.id', 'i.name', 'i.unit', 'i.current_stock', 'i.unit_cost', 'i.is_active', 'i.cost_verified_at', 'r.quantity_per_unit']);
            if ($recipe->isEmpty() || $recipe->contains(fn ($line) => !(bool) $line->is_active)) return response()->json(['success' => false, 'message' => 'Resep kosong atau berisi bahan mentah nonaktif.'], 422);
            $components = DB::table('ingredients')->whereIn('id', $recipe->pluck('id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $needs = []; $totalCost = 0.0; $allCostsVerified = true;
            foreach ($recipe as $line) {
                $component = $components->get($line->id);
                $required = round((float) $line->quantity_per_unit * $quantityProduced, 3);
                if (!$component || (float) $component->current_stock + 0.000001 < $required) {
                    throw ValidationException::withMessages(['quantity' => ['Stok ' . ($line->name ?? 'bahan mentah') . ' tidak cukup untuk produksi.']]);
                }
                $lineCost = round($required * (float) $line->unit_cost, 2);
                $needs[(int) $line->id] = ['quantity' => $required, 'unit_cost' => (float) $line->unit_cost, 'line_cost' => $lineCost];
                $totalCost += $lineCost;
                if (empty($component->cost_verified_at)) $allCostsVerified = false;
            }
            $productionUnitCost = round($totalCost / $quantityProduced, 2);
            $outputBefore = (float) $output->current_stock; $outputAfter = round($outputBefore + $quantityProduced, 3);
            if ($outputBefore > 0.000001 && empty($output->cost_verified_at)) $allCostsVerified = false;
            $weightedUnitCost = $outputAfter > 0 ? round((($outputBefore * (float) $output->unit_cost) + $totalCost) / $outputAfter, 2) : $productionUnitCost;
            $now = now('Asia/Jakarta');
            do { $batchNumber = 'PR' . $now->format('ymdHis') . random_int(100, 9999); }
            while (DB::table('ingredient_production_batches')->where('batch_number', $batchNumber)->exists());
            $batchId = DB::table('ingredient_production_batches')->insertGetId([
                'batch_number' => $batchNumber, 'semi_finished_ingredient_id' => $ingredientId, 'quantity_produced' => $quantityProduced,
                'unit_cost' => $productionUnitCost, 'total_cost' => round($totalCost, 2), 'produced_by' => $request->user()->id,
                'note' => trim($data['note']), 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($needs as $componentId => $line) {
                $component = $components->get($componentId); $before = (float) $component->current_stock; $after = round($before - $line['quantity'], 3);
                DB::table('ingredients')->where('id', $componentId)->update(['current_stock' => $after, 'stock_verified_at' => null, 'updated_at' => $now]);
                DB::table('ingredient_production_details')->insert(['production_batch_id' => $batchId, 'ingredient_id' => $componentId, 'quantity_used' => $line['quantity'], 'unit_cost_snapshot' => $line['unit_cost'], 'line_total' => $line['line_cost'], 'created_at' => $now, 'updated_at' => $now]);
                DB::table('ingredient_stock_movements')->insert(['ingredient_id' => $componentId, 'user_id' => $request->user()->id, 'movement_type' => 'production_use', 'quantity_change' => -$line['quantity'], 'stock_before' => $before, 'stock_after' => $after, 'unit_cost' => $line['unit_cost'], 'production_batch_id' => $batchId, 'note' => 'Pemakaian untuk produksi ' . $output->name . ' (' . $batchNumber . ')', 'created_at' => $now]);
            }
            DB::table('ingredients')->where('id', $ingredientId)->update([
                'current_stock' => $outputAfter, 'stock_verified_at' => null, 'unit_cost' => $weightedUnitCost,
                'cost_source' => $allCostsVerified ? 'production_verified' : 'production_unverified',
                'cost_verified_at' => $allCostsVerified ? $now : null, 'last_stock_in_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('ingredient_stock_movements')->insert(['ingredient_id' => $ingredientId, 'user_id' => $request->user()->id, 'movement_type' => 'production_output', 'quantity_change' => $quantityProduced, 'stock_before' => $outputBefore, 'stock_after' => $outputAfter, 'unit_cost' => $productionUnitCost, 'production_batch_id' => $batchId, 'note' => 'Hasil produksi batch ' . $batchNumber . ': ' . trim($data['note']), 'created_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'semi_finished_produced', 'entity_type' => 'ingredient_production_batch', 'entity_id' => $batchId, 'note' => 'Produksi ' . $output->name . ' ' . $quantityProduced . ' ' . $output->unit . ' (' . $batchNumber . ').', 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Produksi tersimpan. Bahan mentah berkurang dan stok setengah jadi bertambah.', 'data' => ['batch_id' => $batchId, 'batch_number' => $batchNumber, 'quantity_produced' => $quantityProduced, 'unit_cost' => $productionUnitCost, 'total_cost' => round($totalCost, 2), 'cost_verified' => $allCostsVerified]], 201);
        });
    });

    Route::get('/admin/ingredient-productions', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'chef'])) return $deny;
        $rows = DB::table('ingredient_production_batches as b')->join('ingredients as i', 'i.id', '=', 'b.semi_finished_ingredient_id')->leftJoin('users as u', 'u.id', '=', 'b.produced_by')
            ->orderByDesc('b.created_at')->limit(100)->get(['b.id', 'b.batch_number', 'i.name as ingredient_name', 'i.unit', 'b.quantity_produced', 'b.unit_cost', 'b.total_cost', 'b.note', 'u.name as produced_by_name', 'b.created_at']);
        $rows->each(function ($batch) {
            $batch->items = DB::table('ingredient_production_details as d')->join('ingredients as i', 'i.id', '=', 'd.ingredient_id')
                ->where('d.production_batch_id', $batch->id)->orderBy('i.name')
                ->get(['i.name as ingredient_name', 'i.unit', 'd.quantity_used', 'd.unit_cost_snapshot', 'd.line_total']);
        });
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::get('/admin/inventory-report', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate(['start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'area' => ['nullable', 'string', 'max:30']]);
        $rows = DB::table('ingredients as i')->leftJoin('ingredient_categories as c', 'c.id', '=', 'i.category_id')->where('i.is_active', 1)
            ->when($data['area'] ?? null, fn ($q, $area) => $q->where('c.area', $area))->orderBy('c.sort_order')->orderBy('i.name')->get([
                'i.id', 'i.name', 'i.ingredient_type', 'c.area', 'i.unit', 'i.current_stock', 'i.minimum_stock', 'i.critical_stock', 'i.unit_cost', 'i.stock_verified_at', 'i.cost_verified_at'
            ])->map(function ($row) use ($data) {
                $movements = DB::table('ingredient_stock_movements')->where('ingredient_id', $row->id)->whereDate('created_at', '>=', $data['start_date'])->whereDate('created_at', '<=', $data['end_date']);
                $row->stock_in = (float) (clone $movements)->where('quantity_change', '>', 0)->sum('quantity_change');
                $row->consumed = abs((float) (clone $movements)->where('quantity_change', '<', 0)->sum('quantity_change'));
                $row->estimated_value = round((float) $row->current_stock * (float) $row->unit_cost, 2);
                $row->stock_status = empty($row->stock_verified_at) ? 'unverified' : ((float) $row->current_stock <= (float) $row->critical_stock ? 'critical' : ((float) $row->current_stock <= (float) $row->minimum_stock ? 'low' : 'normal'));
                return $row;
            })->values();
        return response()->json(['success' => true, 'data' => $rows, 'period' => ['start_date' => $data['start_date'], 'end_date' => $data['end_date']]]);
    });

    Route::post('/admin/inventory-report/snapshots', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate(['start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'area' => ['nullable', 'string', 'max:30']]);
        return DB::transaction(function () use ($request, $data) {
            $now = now('Asia/Jakarta');
            $rows = DB::table('ingredients as i')->leftJoin('ingredient_categories as c', 'c.id', '=', 'i.category_id')->where('i.is_active', 1)->when($data['area'] ?? null, fn ($q, $area) => $q->where('c.area', $area))->orderBy('i.id')->get(['i.id', 'i.name', 'i.ingredient_type', 'c.area', 'i.unit', 'i.current_stock', 'i.unit_cost']);
            $number = 'SR' . $now->format('ymdHis') . random_int(100, 9999);
            $id = DB::table('stock_report_snapshots')->insertGetId(['report_number' => $number, 'period_start' => $data['start_date'], 'period_end' => $data['end_date'], 'snapshot_at' => $now, 'area' => $data['area'] ?? null, 'generated_by' => $request->user()->id, 'item_count' => $rows->count(), 'created_at' => $now, 'updated_at' => $now]);
            foreach ($rows as $row) {
                $movements = DB::table('ingredient_stock_movements')->where('ingredient_id', $row->id)->whereDate('created_at', '>=', $data['start_date'])->whereDate('created_at', '<=', $data['end_date']);
                $in = (float) (clone $movements)->where('quantity_change', '>', 0)->sum('quantity_change');
                $out = abs((float) (clone $movements)->where('quantity_change', '<', 0)->sum('quantity_change'));
                DB::table('stock_report_snapshot_details')->insert(['snapshot_id' => $id, 'ingredient_id' => $row->id, 'ingredient_name_snapshot' => $row->name, 'ingredient_type_snapshot' => $row->ingredient_type, 'area_snapshot' => $row->area, 'unit_snapshot' => $row->unit, 'system_stock' => $row->current_stock, 'stock_in' => $in, 'consumed' => $out, 'unit_cost_snapshot' => $row->unit_cost, 'created_at' => $now, 'updated_at' => $now]);
            }
            return response()->json(['success' => true, 'id' => $id, 'report_number' => $number, 'message' => 'Snapshot laporan persediaan tersimpan.'], 201);
        });
    });
    Route::get('/admin/inventory-report/snapshots', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $rows = DB::table('stock_report_snapshots as s')->leftJoin('users as u', 'u.id', '=', 's.generated_by')
            ->orderByDesc('s.snapshot_at')->limit(50)
            ->get(['s.id', 's.report_number', 's.period_start', 's.period_end', 's.snapshot_at', 's.area', 's.item_count', 'u.name as generated_by_name']);
        return response()->json(['success' => true, 'data' => $rows]);
    });
    Route::get('/admin/inventory-report/snapshots/{snapshotId}', function (Request $request, int $snapshotId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $header = DB::table('stock_report_snapshots')->where('id', $snapshotId)->first();
        if (!$header) return response()->json(['success' => false, 'message' => 'Snapshot laporan tidak ditemukan.'], 404);
        $header->details = DB::table('stock_report_snapshot_details')->where('snapshot_id', $snapshotId)->orderBy('ingredient_name_snapshot')->get();
        return response()->json(['success' => true, 'data' => $header]);
    });
    Route::get('/admin/stock-purchases', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $rows = DB::table('stock_purchases as p')->leftJoin('users as u', 'u.id', '=', 'p.received_by')
            ->orderByDesc('p.purchased_at')->limit(100)
            ->get(['p.id', 'p.purchase_number', 'p.supplier_name', 'p.invoice_number', 'p.purchased_at', 'p.total_cost', 'p.note', 'u.name as received_by_name']);
        $rows->each(function ($purchase) {
            $purchase->items = DB::table('stock_purchase_details as d')->join('ingredients as i', 'i.id', '=', 'd.ingredient_id')
                ->where('d.purchase_id', $purchase->id)->orderBy('d.id')
                ->get(['d.ingredient_id', 'i.name as ingredient_name', 'd.quantity_received', 'd.unit', 'd.unit_cost', 'd.line_total']);
        });
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::get('/admin/daily-closing', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $date = $request->query('business_date', now('Asia/Jakarta')->toDateString());
        validator(['business_date' => $date], ['business_date' => ['required', 'date']])->validate();
        $saved = DB::table('daily_closings')->where('business_date', $date)->first();
        return response()->json(['success' => true, 'data' => $saved, 'business_date' => $date]);
    });
    Route::post('/admin/daily-closing', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate(['business_date' => ['nullable', 'date', 'before_or_equal:today']]);
        $date = $data['business_date'] ?? now('Asia/Jakarta')->toDateString();
        return DB::transaction(function () use ($request, $date) {
            if (DB::table('daily_closings')->where('business_date', $date)->exists()) return response()->json(['success' => false, 'message' => 'Penutupan hari ini sudah tersimpan dan tidak dapat ditimpa.'], 409);
            $inventoryLock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if ($inventoryLock && !empty($inventoryLock->active_stock_opname_id)) return response()->json(['success' => false, 'message' => 'Selesaikan atau tolak sesi Stock Opname yang aktif sebelum menutup hari.'], 409);
            $paidPaymentTimes = DB::table('payments')->where('status', 'paid')
                ->select('order_id')->selectRaw('MIN(COALESCE(paid_at, updated_at)) as recognized_at')->groupBy('order_id');
            $recognizedDateSql = 'DATE(COALESCE(p.recognized_at, o.created_at)) = ?';
            $sales = DB::table('orders as o')->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
                ->whereRaw($recognizedDateSql, [$date])->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')->sum('o.total_amount');
            $hpp = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
                ->whereRaw($recognizedDateSql, [$date])->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')->sum('oi.total_hpp_snapshot');
            $unCostedLines = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
                ->whereRaw($recognizedDateSql, [$date])->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')->whereNull('oi.total_hpp_snapshot')->count();
            $costedSnapshots = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
                ->whereRaw($recognizedDateSql, [$date])->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')->whereNotNull('oi.total_hpp_snapshot')->pluck('oi.recipe_snapshot');
            $unverifiedCostLines = $costedSnapshots->filter(function ($snapshot) {
                $lines = is_string($snapshot) ? json_decode($snapshot, true) : null;
                return !is_array($lines) || collect($lines)->isEmpty() || collect($lines)->contains(fn ($line) => !is_array($line) || !($line['cost_verified'] ?? false));
            })->count();
            $expenses = DB::table('expenses')->whereDate('expense_date', $date)->sum('amount');
            $payments = DB::table('orders as o')->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
                ->whereRaw($recognizedDateSql, [$date])->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')->count('o.id');
            $itemsSold = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->joinSub($paidPaymentTimes, 'p', fn ($join) => $join->on('p.order_id', '=', 'o.id'))
                ->whereRaw($recognizedDateSql, [$date])->where('o.payment_status', 'paid')->where('o.order_status', '<>', 'cancelled')->sum('oi.quantity');
            $expenseBreakdown = DB::table('expenses')->whereDate('expense_date', $date)->select('category', DB::raw('SUM(amount) as total'))->groupBy('category')->get();
            $stock = DB::table('ingredients as i')->leftJoin('ingredient_categories as c', 'c.id', '=', 'i.category_id')->where('i.is_active', 1)->orderBy('i.id')->get(['i.id', 'i.name', 'i.ingredient_type', 'c.area', 'i.unit', 'i.current_stock', 'i.unit_cost']);
            $unverifiedStockCount = DB::table('ingredients')->where('is_active', 1)->whereNull('stock_verified_at')->count();
            $stockSummary = ['item_count' => $stock->count(), 'unverified_count' => $unverifiedStockCount, 'estimated_value' => round($stock->sum(fn ($row) => (float) $row->current_stock * (float) $row->unit_cost), 2), 'items' => $stock];
            $opnameApproved = DB::table('stock_opname_sessions')->where('status', 'approved')->whereDate('approved_at', $date)->exists();
            $inventoryVerified = $opnameApproved && $unverifiedStockCount === 0;
            $now = now('Asia/Jakarta');
            $unverifiedCostIngredients = DB::table('ingredients')->where('is_active', 1)->whereNull('cost_verified_at')->count();
            $snapshot = ['sales' => (float) $sales, 'hpp' => (float) $hpp, 'operating_expenses' => (float) $expenses,
                'estimated_gross_profit_before_expenses' => (float) $sales - (float) $hpp,
                'estimated_net_operating_result' => (float) $sales - (float) $hpp - (float) $expenses,
                'paid_orders' => (int) $payments, 'items_sold' => (int) $itemsSold, 'uncosted_order_lines' => (int) $unCostedLines,
                'unverified_cost_lines' => (int) $unverifiedCostLines,
                'unverified_cost_ingredient_count' => $unverifiedCostIngredients,
                'expense_breakdown' => $expenseBreakdown, 'closed_at' => $now->toIso8601String()];
            $id = DB::table('daily_closings')->insertGetId(['business_date' => $date, 'financial_status' => 'closed', 'inventory_status' => $inventoryVerified ? 'verified' : 'not_verified',
                'financial_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'inventory_snapshot' => json_encode($stockSummary, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'closed_by' => $request->user()->id,
                'closed_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('inventory_audit_logs')->insert(['user_id' => $request->user()->id, 'action' => 'daily_closing', 'entity_type' => 'daily_closing', 'entity_id' => $id, 'note' => 'Snapshot penutupan harian ' . $date, 'created_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Penutupan harian tersimpan. ' . ($inventoryVerified ? 'Stock Opname hari itu disetujui dan seluruh stok aktif masih terverifikasi.' : 'Stok fisik belum seluruhnya terverifikasi melalui Stock Opname terbaru.'), 'data' => ['id' => $id, 'business_date' => $date, 'financial_status' => 'closed', 'inventory_status' => $inventoryVerified ? 'verified' : 'not_verified', 'financial_snapshot' => $snapshot, 'inventory_snapshot' => $stockSummary]], 201);
        });
    });

    // ---------- Stock Opname berbasis stok bahan baku dengan penguncian dan approval ----------
    $loadIngredientOpname = function (int $sessionId) {
        $header = DB::table('stock_opname_sessions as s')->leftJoin('users as perf', 'perf.id', '=', 's.performed_by')
            ->leftJoin('users as appr', 'appr.id', '=', 's.approved_by')->leftJoin('users as sub', 'sub.id', '=', 's.submitted_by')
            ->where('s.id', $sessionId)->first([
                's.id', 's.opname_number', 's.status', 's.performed_by', 's.submitted_by', 's.approved_by', 's.reject_note',
                's.total_variance_value', 's.started_at', 's.submitted_at', 's.approved_at', 's.rejected_at',
                'perf.name as performed_by_name', 'sub.name as submitted_by_name', 'appr.name as approved_by_name',
            ]);
        if (!$header) return null;
        $header->details = DB::table('stock_opname_details')->where('session_id', $sessionId)->orderBy('ingredient_name_snapshot')->get([
            'id', 'ingredient_id', 'ingredient_name_snapshot as ingredient_name', 'unit_snapshot as unit',
            'system_stock', 'physical_stock', 'difference', 'unit_cost_snapshot as unit_cost', 'variance_value',
            'reason_code', 'note', 'counted_by', 'counted_at',
        ]);
        return $header;
    };

    Route::get('/stock-opname/active', function (Request $request) use ($denyUnlessRole, $loadIngredientOpname) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        $lock = DB::table('inventory_locks')->where('id', 1)->first();
        $session = $lock && $lock->active_stock_opname_id ? $loadIngredientOpname((int) $lock->active_stock_opname_id) : null;
        return response()->json(['success' => true, 'data' => $session]);
    });

    Route::get('/admin/stock-opnames', function (Request $request) use ($denyUnlessRole, $loadIngredientOpname) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $ids = DB::table('stock_opname_sessions')->orderByDesc('id')->limit(30)->pluck('id');
        $rows = $ids->map(fn ($id) => $loadIngredientOpname((int) $id))->filter()->values();
        return response()->json(['success' => true, 'data' => $rows]);
    });

    Route::post('/admin/stock-opnames', function (Request $request) use ($denyUnlessRole, $assertInventoryUnlocked, $loadIngredientOpname) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        return DB::transaction(function () use ($request, $assertInventoryUnlocked, $loadIngredientOpname) {
            $lock = $assertInventoryUnlocked();
            $ingredients = DB::table('ingredients')->where('is_active', 1)->orderBy('id')->lockForUpdate()->get();
            if ($ingredients->isEmpty()) return response()->json(['success' => false, 'message' => 'Tambahkan bahan baku dan resep terlebih dahulu sebelum Stock Opname.'], 422);
            $now = now('Asia/Jakarta');
            do { $number = 'OP' . $now->format('ymdHis') . random_int(100, 999); }
            while (DB::table('stock_opname_sessions')->where('opname_number', $number)->exists());
            $sessionId = DB::table('stock_opname_sessions')->insertGetId([
                'opname_number' => $number, 'status' => 'counting', 'performed_by' => $request->user()->id,
                'started_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($ingredients as $ingredient) {
                DB::table('stock_opname_details')->insert([
                    'session_id' => $sessionId, 'ingredient_id' => $ingredient->id,
                    'ingredient_name_snapshot' => $ingredient->name, 'unit_snapshot' => $ingredient->unit,
                    'system_stock' => $ingredient->current_stock, 'physical_stock' => null, 'difference' => null,
                    'unit_cost_snapshot' => $ingredient->unit_cost, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            DB::table('inventory_locks')->where('id', 1)->update(['active_stock_opname_id' => $sessionId, 'updated_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Stock Opname dimulai. Pesanan tetap berjalan. Simpan hitung fisik segera setelah menghitung setiap bahan.', 'id' => $sessionId, 'data' => $loadIngredientOpname($sessionId)], 201);
        });
    });

    Route::patch('/stock-opnames/{sessionId}/details/{detailId}', function (Request $request, int $sessionId, int $detailId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        $data = $request->validate([
            'physical_stock' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'reason_code' => ['nullable', 'in:waste,expired,overportion,unrecorded,other'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        return DB::transaction(function () use ($request, $sessionId, $detailId, $data) {
            $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if (!$lock || (int) $lock->active_stock_opname_id !== $sessionId) return response()->json(['success' => false, 'message' => 'Sesi opname ini tidak aktif.'], 409);
            $session = DB::table('stock_opname_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (!$session || $session->status !== 'counting') return response()->json(['success' => false, 'message' => 'Input fisik hanya bisa diubah saat status counting.'], 422);
            $detail = DB::table('stock_opname_details')->where('id', $detailId)->where('session_id', $sessionId)->lockForUpdate()->first();
            if (!$detail) return response()->json(['success' => false, 'message' => 'Detail bahan tidak ditemukan.'], 404);
            $physical = round((float) $data['physical_stock'], 3);
            $currentIngredient = DB::table('ingredients')->where('id', $detail->ingredient_id)->lockForUpdate()->first();
            if (!$currentIngredient) throw ValidationException::withMessages(['ingredient' => ['Bahan tidak ditemukan.']]);
            $systemAtCount = (float) $currentIngredient->current_stock;
            $difference = round($physical - $systemAtCount, 3);
            if (abs($difference) > 0.000001 && empty($data['reason_code'])) {
                throw ValidationException::withMessages(['reason_code' => ['Pilih penyebab selisih untuk bahan yang berbeda dari stok sistem.']]);
            }
            if (($data['reason_code'] ?? null) === 'other' && blank($data['note'] ?? null)) {
                throw ValidationException::withMessages(['note' => ['Jelaskan alasan jika memilih penyebab lainnya.']]);
            }
            $now = now('Asia/Jakarta');
            DB::table('stock_opname_details')->where('id', $detailId)->update([
                'system_stock' => $systemAtCount, 'physical_stock' => $physical, 'difference' => $difference,
                'variance_value' => round($difference * (float) $detail->unit_cost_snapshot, 2),
                'reason_code' => $data['reason_code'] ?? null, 'note' => $data['note'] ?? null,
                'counted_by' => $request->user()->id, 'counted_at' => $now, 'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Hasil hitung fisik tersimpan. Selisih akan diperiksa Supervisor/Admin.']);
        });
    });

    Route::post('/stock-opnames/{sessionId}/fill-matching-system', function (Request $request, int $sessionId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        $data = $request->validate([
            'detail_id' => ['nullable', 'integer', 'min:1'],
        ]);
        return DB::transaction(function () use ($request, $sessionId, $data) {
            $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if (!$lock || (int) $lock->active_stock_opname_id !== $sessionId) return response()->json(['success' => false, 'message' => 'Sesi opname ini tidak aktif.'], 409);
            $session = DB::table('stock_opname_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (!$session || $session->status !== 'counting') return response()->json(['success' => false, 'message' => 'Input fisik hanya bisa diubah saat status counting.'], 422);

            $query = DB::table('stock_opname_details')->where('session_id', $sessionId);
            if (!empty($data['detail_id'])) {
                $query->where('id', (int) $data['detail_id']);
            } else {
                $query->whereNull('physical_stock');
            }
            $details = $query->orderBy('ingredient_id')->lockForUpdate()->get();
            if (!empty($data['detail_id']) && $details->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Detail bahan tidak ditemukan.'], 404);
            }
            if ($details->isEmpty()) {
                return response()->json(['success' => true, 'updated_count' => 0, 'message' => 'Semua bahan sudah memiliki hitungan fisik.']);
            }

            $ingredients = DB::table('ingredients')
                ->whereIn('id', $details->pluck('ingredient_id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $now = now('Asia/Jakarta');
            $updated = 0;
            foreach ($details as $detail) {
                $ingredient = $ingredients->get($detail->ingredient_id);
                if (!$ingredient) continue;
                $liveStock = round((float) $ingredient->current_stock, 3);
                DB::table('stock_opname_details')->where('id', $detail->id)->update([
                    'system_stock' => $liveStock,
                    'physical_stock' => $liveStock,
                    'difference' => 0,
                    'variance_value' => 0,
                    'reason_code' => null,
                    'note' => null,
                    'counted_by' => $request->user()->id,
                    'counted_at' => $now,
                    'updated_at' => $now,
                ]);
                $updated++;
            }
            $msg = !empty($data['detail_id'])
                ? 'Hitungan fisik disamakan dengan stok sistem.'
                : "{$updated} bahan disamakan dengan stok sistem.";
            return response()->json(['success' => true, 'updated_count' => $updated, 'message' => $msg]);
        });
    });

    Route::post('/stock-opnames/{sessionId}/submit', function (Request $request, int $sessionId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor', 'cashier', 'waiter', 'barista', 'chef'])) return $deny;
        return DB::transaction(function () use ($request, $sessionId) {
            $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if (!$lock || (int) $lock->active_stock_opname_id !== $sessionId) return response()->json(['success' => false, 'message' => 'Sesi opname ini tidak aktif.'], 409);
            $session = DB::table('stock_opname_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (!$session || $session->status !== 'counting') return response()->json(['success' => false, 'message' => 'Sesi tidak sedang menghitung stok.'], 422);
            $details = DB::table('stock_opname_details')->where('session_id', $sessionId)->get();
            if ($details->isEmpty() || $details->contains(fn ($row) => $row->physical_stock === null)) {
                throw ValidationException::withMessages(['details' => ['Isi hasil hitung fisik seluruh bahan sebelum mengirim untuk persetujuan.']]);
            }
            foreach ($details as $row) {
                if (abs((float) $row->difference) > 0.000001 && empty($row->reason_code)) {
                    throw ValidationException::withMessages(['details' => ['Setiap selisih harus memiliki kategori penyebab.']]);
                }
                if ($row->reason_code === 'other' && blank($row->note)) {
                    throw ValidationException::withMessages(['details' => ['Penyebab lainnya harus disertai catatan.']]);
                }
            }
            $now = now('Asia/Jakarta');
            DB::table('stock_opname_sessions')->where('id', $sessionId)->update([
                'status' => 'pending_approval', 'submitted_by' => $request->user()->id,
                'submitted_at' => $now, 'updated_at' => $now,
            ]);
            return response()->json(['success' => true, 'message' => 'Stock Opname dikirim untuk persetujuan. Pesanan tetap berjalan memakai stok tercatat.']);
        });
    });

    Route::post('/admin/stock-opnames/{sessionId}/approve', function (Request $request, int $sessionId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        return DB::transaction(function () use ($request, $sessionId) {
            $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if (!$lock || (int) $lock->active_stock_opname_id !== $sessionId) return response()->json(['success' => false, 'message' => 'Sesi ini bukan sesi opname aktif.'], 409);
            $session = DB::table('stock_opname_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (!$session || $session->status !== 'pending_approval') return response()->json(['success' => false, 'message' => 'Hanya opname yang menunggu persetujuan yang bisa disetujui.'], 422);
            if ($request->user()->role !== 'admin' && ((int) $session->performed_by === (int) $request->user()->id || (int) $session->submitted_by === (int) $request->user()->id || DB::table('stock_opname_details')->where('session_id', $sessionId)->where('counted_by', $request->user()->id)->exists())) {
                return response()->json(['success' => false, 'message' => 'Petugas yang melakukan opname tidak boleh menyetujui opname-nya sendiri. Minta Admin/Supervisor lain memeriksa.'], 403);
            }
            $details = DB::table('stock_opname_details')->where('session_id', $sessionId)->orderBy('ingredient_id')->lockForUpdate()->get();
            $totalVariance = 0.0; $now = now('Asia/Jakarta');
            foreach ($details as $detail) {
                if ($detail->physical_stock === null) throw ValidationException::withMessages(['details' => ['Ada bahan yang belum dihitung.']]);
                $ingredient = DB::table('ingredients')->where('id', $detail->ingredient_id)->lockForUpdate()->first();
                if (!$ingredient) throw ValidationException::withMessages(['ingredients' => ['Bahan pada opname tidak ditemukan.']]);
                $before = (float) $ingredient->current_stock;
                $after = round($before + (float) $detail->difference, 3);
                if ($after < 0) throw ValidationException::withMessages(['stock' => ['Stok terbaru tidak cukup untuk koreksi opname. Tolak sesi dan hitung ulang.']]);
                $difference = round($after - $before, 3); $variance = round($difference * (float) $detail->unit_cost_snapshot, 2);
                DB::table('ingredients')->where('id', $ingredient->id)->update(['current_stock' => $after, 'updated_at' => $now]);
                DB::table('ingredients')->where('id', $ingredient->id)->update(['stock_verified_at' => $now]);
                if (abs($difference) > 0.000001) {
                    DB::table('ingredient_stock_movements')->insert([
                        'ingredient_id' => $ingredient->id, 'user_id' => $request->user()->id, 'order_id' => null,
                        'stock_opname_id' => $sessionId, 'movement_type' => 'stock_opname',
                        'quantity_change' => $difference, 'stock_before' => $before, 'stock_after' => $after,
                        'unit_cost' => $detail->unit_cost_snapshot,
                        'note' => 'Penyesuaian opname ' . $session->opname_number . ' (' . ($detail->reason_code ?: 'no_difference') . ')' . (blank($detail->note) ? '' : ': ' . $detail->note),
                        'created_at' => $now,
                    ]);
                }
                $totalVariance += abs($variance);
            }
            DB::table('stock_opname_sessions')->where('id', $sessionId)->update([
                'status' => 'approved', 'approved_by' => $request->user()->id,
                'approved_at' => $now, 'total_variance_value' => round($totalVariance, 2), 'updated_at' => $now,
            ]);
            DB::table('inventory_locks')->where('id', 1)->update(['active_stock_opname_id' => null, 'updated_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Stock Opname disetujui. Stok bahan baku sudah disesuaikan dan penguncian dilepas.']);
        });
    });

    Route::post('/admin/stock-opnames/{sessionId}/reject', function (Request $request, int $sessionId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:1000']]);
        return DB::transaction(function () use ($request, $sessionId, $data) {
            $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if (!$lock || (int) $lock->active_stock_opname_id !== $sessionId) return response()->json(['success' => false, 'message' => 'Sesi ini bukan sesi opname aktif.'], 409);
            $session = DB::table('stock_opname_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (!$session || $session->status !== 'pending_approval') return response()->json(['success' => false, 'message' => 'Hanya opname yang menunggu persetujuan yang bisa ditolak.'], 422);
            $now = now('Asia/Jakarta');
            DB::table('stock_opname_sessions')->where('id', $sessionId)->update([
                'status' => 'rejected', 'rejected_by' => $request->user()->id, 'reject_note' => trim($data['note']), 'rejected_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('inventory_locks')->where('id', 1)->update(['active_stock_opname_id' => null, 'updated_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Stock Opname ditolak. Stok tidak diubah dan penguncian dilepas.']);
        });
    });

    Route::post('/admin/stock-opnames/{sessionId}/cancel', function (Request $request, int $sessionId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        return DB::transaction(function () use ($sessionId) {
            $lock = DB::table('inventory_locks')->where('id', 1)->lockForUpdate()->first();
            if (!$lock || (int) $lock->active_stock_opname_id !== $sessionId) return response()->json(['success' => false, 'message' => 'Sesi ini bukan sesi opname aktif.'], 409);
            $session = DB::table('stock_opname_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (!$session || $session->status !== 'counting') return response()->json(['success' => false, 'message' => 'Hanya sesi opname yang masih menghitung yang bisa dibatalkan.'], 422);
            $hasCounts = DB::table('stock_opname_details')->where('session_id', $sessionId)->whereNotNull('physical_stock')->exists();
            if ($hasCounts) return response()->json(['success' => false, 'message' => 'Sesi tidak bisa dibatalkan karena hitung fisik sudah dimasukkan. Selesaikan atau minta Supervisor/Admin meninjau sesi ini.'], 422);
            $now = now('Asia/Jakarta');
            DB::table('stock_opname_sessions')->where('id', $sessionId)->update([
                'status' => 'cancelled', 'reject_note' => 'Dibatalkan sebelum hitung fisik dimulai.', 'updated_at' => $now,
            ]);
            DB::table('inventory_locks')->where('id', 1)->update(['active_stock_opname_id' => null, 'updated_at' => $now]);
            return response()->json(['success' => true, 'message' => 'Sesi opname kosong dibatalkan. Mutasi stok sekarang bisa dilakukan.']);
        });
    });

    Route::get('/admin/ingredient-stock-movements', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin', 'supervisor'])) return $deny;
        $rows = DB::table('ingredient_stock_movements as sm')
            ->join('ingredients as i', 'i.id', '=', 'sm.ingredient_id')
            ->leftJoin('users as u', 'u.id', '=', 'sm.user_id')
            ->orderByDesc('sm.id')->limit(200)
            ->get(['sm.id', 'i.name as ingredient_name', 'i.unit', 'u.name as staff_name', 'sm.movement_type', 'sm.quantity_change', 'sm.stock_before', 'sm.stock_after', 'sm.note', 'sm.created_at']);
        return response()->json(['success' => true, 'data' => $rows]);
    });

    // Daftar belanja mandiri bulanan
    Route::get('/admin/shopping-list', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $today = now('Asia/Jakarta');
        $startDate = $today->copy()->startOfMonth()->toDateString();
        $endDate = $today->copy()->endOfMonth()->toDateString();
        $rows = DB::table('shopping_list_items as s')
            ->leftJoin('users as u', 'u.id', '=', 's.created_by')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereNull('s.planned_date')->orWhereBetween('s.planned_date', [$startDate, $endDate]);
            })
            ->orderByRaw('s.planned_date IS NULL ASC')
            ->orderBy('s.planned_date')->orderByDesc('s.id')
            ->get(['s.id', 's.item_name', 's.quantity', 's.unit', 's.planned_date', 's.estimated_cost', 's.note', 's.status', 's.purchased_at', 's.created_at', 'u.name as created_by_name']);
        return response()->json(['success' => true, 'data' => $rows, 'month' => $today->format('Y-m')]);
    });

    Route::post('/admin/shopping-list', function (Request $request) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'unit' => ['required', 'string', 'max:40'],
            'planned_date' => ['nullable', 'date'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        if (!empty($data['planned_date'])) {
            $monthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();
            $monthEnd = now('Asia/Jakarta')->endOfMonth()->toDateString();
            if ($data['planned_date'] < $monthStart || $data['planned_date'] > $monthEnd) {
                return response()->json(['success' => false, 'message' => 'Tanggal rencana harus berada pada bulan berjalan.'], 422);
            }
        }
        $now = now('Asia/Jakarta');
        $id = DB::table('shopping_list_items')->insertGetId([
            'item_name' => trim($data['item_name']),
            'quantity' => $data['quantity'],
            'unit' => trim($data['unit']),
            'planned_date' => $data['planned_date'] ?? null,
            'estimated_cost' => $data['estimated_cost'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => 'planned',
            'created_by' => $request->user()->id,
            'purchased_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return response()->json(['success' => true, 'message' => 'Kebutuhan ditambahkan ke daftar belanja bulan ini.', 'id' => $id], 201);
    });

    Route::patch('/admin/shopping-list/{itemId}/status', function (Request $request, int $itemId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $data = $request->validate(['status' => ['required', 'in:planned,purchased']]);
        $item = DB::table('shopping_list_items')->where('id', $itemId)->first(['id', 'item_name']);
        if (!$item) return response()->json(['success' => false, 'message' => 'Barang daftar belanja tidak ditemukan.'], 404);
        $now = now('Asia/Jakarta');
        DB::table('shopping_list_items')->where('id', $itemId)->update([
            'status' => $data['status'],
            'purchased_at' => $data['status'] === 'purchased' ? $now : null,
            'updated_at' => $now,
        ]);
        return response()->json(['success' => true, 'message' => $data['status'] === 'purchased' ? 'Barang ditandai sudah dibeli.' : 'Barang dikembalikan ke rencana belanja.']);
    });

    Route::delete('/admin/shopping-list/{itemId}', function (Request $request, int $itemId) use ($denyUnlessRole) {
        if ($deny = $denyUnlessRole($request, ['admin'])) return $deny;
        $deleted = DB::table('shopping_list_items')->where('id', $itemId)->delete();
        if (!$deleted) return response()->json(['success' => false, 'message' => 'Barang daftar belanja tidak ditemukan.'], 404);
        return response()->json(['success' => true, 'message' => 'Barang dihapus dari daftar belanja.']);
    });


});
