<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebOrderAndLoyaltyCoinsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
        (require database_path('migrations/2026_12_12_100000_create_workforce_tracking.php'))->up();
    }

    public function test_web_routes_render_ordering_and_qr_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('Kopi A/I')->assertSee('releases/latest/download/CafeeApplication.apk');
        $this->get('/order?table=4')
            ->assertOk()
            ->assertSee('Harga Normal Web')
            ->assertSee('Unduh APK')
            ->assertSee('estimasi pesanan Anda')
            ->assertSee('Lihat / Unduh Struk')
            ->assertDontSee('Lihat &amp; Cetak Struk', false);
        $this->get('/dashboard')->assertOk()->assertSee('Ruang kerja')->assertSee('fill-matching-system')->assertSee('19000');
        $this->get('/qr?table=4')->assertOk()->assertSee('QR Code Pesanan Web');
    }

    public function test_admin_password_reset_revokes_worker_tokens_and_denies_supervisor(): void
    {
        $admin = $this->user('admin', 'reset-admin@example.test');
        $staff = $this->user('cashier', 'reset-worker@example.test');
        $supervisor = $this->user('supervisor', 'reset-supervisor@example.test');
        $staff->createToken('old-device');
        Sanctum::actingAs($supervisor);
        $this->postJson('/api/admin/staff/'.$staff->id.'/password', ['password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertForbidden();
        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/staff/'.$staff->id.'/password', ['password' => 'NewPassword123', 'password_confirmation' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/admin/staff/'.$staff->id.'/password', ['password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertOk();
        self::assertTrue(Hash::check('NewPassword123', $staff->fresh()->password_hash));
        self::assertSame(0, $staff->tokens()->count());
        $this->postJson('/api/admin/staff/'.$admin->id.'/password', ['password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertNotFound();
    }

    public function test_admin_can_terminate_staff_revoking_tokens_preserving_history_and_freeing_email(): void
    {
        $admin = $this->user('admin', 'term-admin@example.test');
        $supervisor = $this->user('supervisor', 'term-sup@example.test');
        $staff = $this->user('chef', 'term-chef@example.test');
        $customer = $this->user('customer', 'term-cust@example.test');
        $staffToken = $staff->createToken('android-app')->plainTextToken;

        // Start an active work session and record an order event so FK preservation is exercised.
        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/staff/'.$staff->id.'/duty', ['is_working' => true])->assertOk();
        $orderId = (int) DB::table('orders')->insertGetId([
            'order_number' => 'KA-TERM-1', 'payment_status' => 'paid', 'order_status' => 'completed',
            'total_amount' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('staff_order_events')->insert(['user_id' => $staff->id, 'order_id' => $orderId, 'action' => 'completed', 'occurred_at' => now()]);

        // Non-admin cannot terminate staff.
        Sanctum::actingAs($supervisor);
        $this->deleteJson('/api/admin/staff/'.$staff->id)->assertForbidden();

        // Admin cannot terminate admin or customer via staff endpoint.
        Sanctum::actingAs($admin);
        $this->deleteJson('/api/admin/staff/'.$admin->id)->assertNotFound();
        $this->deleteJson('/api/admin/staff/'.$customer->id)->assertNotFound();

        // Admin terminates staff cleanly.
        $this->deleteJson('/api/admin/staff/'.$staff->id)->assertOk()->assertJsonPath('success', true);

        $terminated = DB::table('users')->where('id', $staff->id)->first();
        self::assertSame('terminated', $terminated->role);
        self::assertNull($terminated->email);
        self::assertNull($terminated->phone);
        self::assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $staff->id)->count());
        self::assertNotNull(DB::table('work_sessions')->where('user_id', $staff->id)->value('ended_at'));
        self::assertSame(0, DB::table('staff_shifts')->where('user_id', $staff->id)->count());
        self::assertSame(1, DB::table('staff_order_events')->where('user_id', $staff->id)->count());

        // Terminated staff disappears from staff list and staff report.
        $staffIds = collect($this->getJson('/api/admin/staff')->assertOk()->json('data'))->pluck('id')->all();
        self::assertNotContains($staff->id, $staffIds);

        // Old token is rejected and old credentials cannot log in.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$staffToken)->getJson('/api/user')->assertStatus(401);
        $this->postJson('/api/login', ['identifier' => 'term-chef@example.test', 'password' => 'secret1234'])->assertStatus(401);

        // Freed email can be reused for a new staff account.
        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/staff', [
            'name' => 'Koki Baru', 'email' => 'term-chef@example.test',
            'password' => 'Password123', 'role' => 'chef',
        ])->assertCreated();
    }

    public function test_duty_retries_do_not_duplicate_sessions_and_end_preserves_history(): void
    {
        $admin = $this->user('admin', 'duty-admin@example.test');
        $staff = $this->user('cashier', 'duty-worker@example.test');
        Sanctum::actingAs($admin);
        $url = '/api/admin/staff/'.$staff->id.'/duty';
        $this->postJson($url, ['is_working' => true])->assertOk();
        $this->postJson($url, ['is_working' => true])->assertOk();
        self::assertSame(1, DB::table('work_sessions')->count());
        $this->postJson($url, ['is_working' => false])->assertOk();
        self::assertNotNull(DB::table('work_sessions')->value('ended_at'));
        $this->postJson($url, ['is_working' => true])->assertOk();
        self::assertSame(2, DB::table('work_sessions')->count());
        self::assertSame(1, DB::table('work_sessions')->whereNull('ended_at')->count());
    }

    public function test_work_report_clips_sessions_to_selected_day(): void
    {
        $admin = $this->user('admin', 'hours-admin@example.test');
        $staff = $this->user('cashier', 'hours-worker@example.test');
        DB::table('work_sessions')->insert(['user_id' => $staff->id, 'assigned_by' => $admin->id, 'started_at' => '2026-01-01 22:00:00', 'ended_at' => '2026-01-02 02:00:00']);
        Sanctum::actingAs($staff);
        $this->getJson('/api/admin/staff-report?date=2026-01-02')->assertForbidden();
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/staff-report?date=2026-01-02')->assertOk()->assertJsonPath('data.0.hours', 2)->assertJsonPath('data.0.orders_served', 0);
    }

    public function test_dashboard_role_permissions_block_supervisor_from_admin_data_and_reject_guests(): void
    {
        $admin = $this->user('admin', 'dash-admin@example.test');
        $supervisor = $this->user('supervisor', 'dash-sup@example.test');
        $customer = $this->user('customer', 'dash-cust@example.test');
        $this->ingredient(stock: 15);

        // Unauthenticated requests to protected dashboard APIs must return 401.
        foreach (['/api/user', '/api/admin/dashboard', '/api/cashier/orders', '/api/admin/warehouse-items', '/api/admin/ingredients', '/api/stock-opname/active'] as $ep) {
            $this->getJson($ep)->assertStatus(401);
        }

        // Customer must get 403 on all staff dashboard endpoints.
        Sanctum::actingAs($customer);
        foreach (['/api/admin/dashboard', '/api/cashier/orders', '/api/admin/warehouse-items', '/api/admin/ingredients', '/api/stock-opname/active'] as $ep) {
            $this->getJson($ep)->assertStatus(403);
        }

        // Supervisor can access Bahan, Gudang, Opname, but MUST get 403 on admin-only Ringkasan & Pesanan.
        Sanctum::actingAs($supervisor);
        $this->getJson('/api/admin/dashboard')->assertStatus(403);
        $this->getJson('/api/cashier/orders')->assertStatus(403);
        $this->getJson('/api/admin/warehouse-items')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/admin/ingredients')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/stock-opname/active')->assertOk()->assertJsonPath('success', true);

        // Admin can access all 5 dashboard endpoints.
        Sanctum::actingAs($admin);
        foreach (['/api/admin/dashboard', '/api/cashier/orders', '/api/admin/warehouse-items', '/api/admin/ingredients', '/api/stock-opname/active'] as $ep) {
            $this->getJson($ep)->assertOk()->assertJsonPath('success', true);
        }
    }

    public function test_web_menu_strips_discounts_while_app_menu_keeps_discounts(): void
    {
        $ingredientId = $this->ingredient(stock: 50);
        $this->menuItem(name: 'Latte Promo', price: 25000, discountPercent: 20, ingredientId: $ingredientId);

        $appRes = $this->getJson('/api/menu-items')->assertOk();
        self::assertSame('app', $appRes->json('channel'));
        self::assertSame(20, $appRes->json('data.0.discount_percent'));
        self::assertSame(25, $appRes->json('data.0.reward_coin_cost'));

        $webRes = $this->getJson('/api/menu-items?channel=web')->assertOk();
        self::assertSame('web', $webRes->json('channel'));
        self::assertTrue($webRes->json('has_app_discounts'));
        self::assertSame(0, $webRes->json('data.0.discount_percent'));
    }

    public function test_menu_items_and_cashier_orders_batch_queries_without_n_plus_one(): void
    {
        $cashier = $this->user('cashier', 'batch-cashier@example.test');
        $ingA = $this->ingredient(stock: 20);
        $ingB = $this->ingredient(stock: 10);
        $m1 = $this->menuItem(name: 'Menu A', price: 15000, discountPercent: 0, ingredientId: $ingA);
        $m2 = $this->menuItem(name: 'Menu B', price: 20000, discountPercent: 0, ingredientId: $ingB);
        $this->menuItem(name: 'Menu C', price: 25000, discountPercent: 0, ingredientId: $ingA);
        $this->menuItem(name: 'Menu D', price: 30000, discountPercent: 0, ingredientId: $ingB);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $menuRes = $this->getJson('/api/menu-items')->assertOk();
        $menuQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        self::assertLessThanOrEqual(2, $menuQueries);
        self::assertCount(4, $menuRes->json('data'));
        self::assertSame(20, $menuRes->json('data.0.stock'));
        self::assertSame(10, $menuRes->json('data.1.stock'));

        Sanctum::actingAs($cashier);
        foreach ([$m1, $m2, $m1] as $idx => $menuId) {
            $this->postJson('/api/staff/orders', [
                'customer_name' => 'Pelanggan ' . ($idx + 1),
                'service_type' => 'dine_in',
                'table_number' => (string) ($idx + 1),
                'payment_method' => 'cash',
                'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'hot']],
            ])->assertCreated();
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $ordersRes = $this->getJson('/api/cashier/orders')->assertOk();
        $orderQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        self::assertLessThanOrEqual(2, $orderQueries);
        self::assertCount(3, $ordersRes->json('data'));
        self::assertCount(1, $ordersRes->json('data.0.items'));
        self::assertArrayNotHasKey('order_id', $ordersRes->json('data.0.items.0'));
    }

    public function test_login_on_new_device_revokes_previous_device_session(): void
    {
        $admin = $this->user('admin', 'single-device@example.test');

        $first = $this->postJson('/api/login', [
            'identifier' => 'single-device@example.test',
            'password' => 'secret1234',
        ])->assertOk()->assertJsonPath('message', 'Login berhasil.');
        $firstToken = (string) $first->json('token');

        $this->withHeader('Authorization', 'Bearer ' . $firstToken)
            ->getJson('/api/user')
            ->assertOk();

        // Wrong password must fail with 401 and must NOT revoke the active device's token.
        $this->postJson('/api/login', [
            'identifier' => 'single-device@example.test',
            'password' => 'wrong-pass',
        ])->assertStatus(401)->assertJsonPath('message', 'Email/nomor HP atau password salah.');

        $this->withHeader('Authorization', 'Bearer ' . $firstToken)
            ->getJson('/api/user')
            ->assertOk();

        // Second device logs in cleanly and automatically revokes the first device's session.
        $second = $this->postJson('/api/login', [
            'identifier' => 'single-device@example.test',
            'password' => 'secret1234',
            'channel' => 'web',
        ])->assertOk()
            ->assertJsonPath('message', 'Login berhasil. Sesi akun di perangkat lain otomatis dikeluarkan.');
        $secondToken = (string) $second->json('token');

        self::assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', $admin->id)->count());

        // Clear Sanctum guard cache between sequential requests in the same test process.
        $this->app['auth']->forgetGuards();

        // Old device's token is rejected with 401 session_revoked so the old device auto-logs out.
        $this->withHeader('Authorization', 'Bearer ' . $firstToken)
            ->getJson('/api/user')
            ->assertStatus(401)
            ->assertJsonPath('code', 'session_revoked')
            ->assertJsonPath('message', 'Sesi Anda telah berakhir karena akun masuk di perangkat lain. Silakan login kembali.');

        $this->app['auth']->forgetGuards();

        // New device's token works normally.
        $this->withHeader('Authorization', 'Bearer ' . $secondToken)
            ->getJson('/api/user')
            ->assertOk();
    }

    public function test_login_handles_email_case_whitespace_phone_formats_and_non_bcrypt_hash(): void
    {
        DB::table('users')->insert([
            'name' => 'Andre',
            'email' => 'Andre1@gmail.com',
            'phone' => '0813665919922',
            'password_hash' => Hash::make('Andre123@'),
            'role' => 'customer',
            'coin_balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('users')->insert([
            'name' => 'Legacy Plain',
            'email' => 'legacy@example.test',
            'phone' => null,
            'password_hash' => 'not-a-bcrypt-hash',
            'role' => 'customer',
            'coin_balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Lowercase + invisible NBSP/ZWSP copy-paste characters still match stored mixed-case email.
        $this->postJson('/api/login', [
            'identifier' => " \u{00A0}andre1@gmail.com\u{200B} ",
            'password' => 'Andre123@',
        ])->assertOk()->assertJsonPath('user.email', 'Andre1@gmail.com');

        // International +62 formatted phone matches local 08... stored phone.
        $this->postJson('/api/login', [
            'identifier' => '+62 813-6659-19922',
            'password' => 'Andre123@',
        ])->assertOk()->assertJsonPath('user.name', 'Andre');

        // Non-bcrypt hash returns clean 401 instead of crashing with HTTP 500.
        $this->postJson('/api/login', [
            'identifier' => 'legacy@example.test',
            'password' => 'not-a-bcrypt-hash',
        ])->assertStatus(401)->assertJsonPath('message', 'Email/nomor HP atau password salah.');

        // Registration normalizes email casing and blocks case-insensitive duplicates.
        $this->postJson('/api/register', [
            'name' => 'Duplicate Andre',
            'email' => 'ANDRE1@GMAIL.COM',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_guest_web_order_dine_in_takeaway_transfer_status_and_receipt(): void
    {
        $cashier = $this->user('cashier', 'guest-cashier@example.test');
        $ingredientId = $this->ingredient(stock: 100);
        $menuId = $this->menuItem(name: 'Es Kopi Susu', price: 22000, discountPercent: 15, ingredientId: $ingredientId);
        $destId = (int) DB::table('transfer_destinations')->insertGetId([
            'provider' => 'dana',
            'account_name' => 'Kopi AI Yee',
            'account_number' => '081234567890',
            'is_active' => 1,
        ]);

        // Dine-in guest requires table_number, not login or customer_name.
        $this->postJson('/api/web/orders', [
            'service_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'cold']],
        ])->assertUnprocessable()->assertJsonValidationErrors('table_number');

        $dineIn = $this->postJson('/api/web/orders', [
            'service_type' => 'dine_in',
            'table_number' => '7',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'cold']],
        ])->assertCreated();

        $dineInNo = (string) $dineIn->json('data.order_number');
        $dineInToken = (string) $dineIn->json('data.receipt_token');
        self::assertSame('web', $dineIn->json('data.order_channel'));
        self::assertEqualsWithDelta(22000, (float) $dineIn->json('data.total_amount'), 0.01);

        // Signed token is required to view proof/receipt.
        $this->getJson('/api/web/orders/' . $dineInNo)->assertForbidden();
        $this->get('/struk/' . $dineInNo)->assertForbidden();
        $this->getJson('/api/web/orders/' . $dineInNo . '?token=' . $dineInToken)
            ->assertOk()
            ->assertJsonPath('data.customer_name', 'Meja 7')
            ->assertJsonPath('data.table_number', '7');
        $this->get('/struk/' . $dineInNo . '?token=' . $dineInToken)
            ->assertOk()
            ->assertSee('BUKTI PESANAN · BAYAR DI KASIR');

        // Takeaway guest requires customer_name, supports transfer status toggle & downloadable receipt once paid.
        $this->postJson('/api/web/orders', [
            'service_type' => 'takeaway',
            'payment_method' => 'bank_transfer',
            'transfer_destination_id' => $destId,
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'cold', 'cup_type' => 'regular']],
        ])->assertUnprocessable()->assertJsonValidationErrors('customer_name');

        $takeaway = $this->postJson('/api/web/orders', [
            'service_type' => 'takeaway',
            'customer_name' => 'Budi',
            'payment_method' => 'bank_transfer',
            'transfer_destination_id' => $destId,
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'cold', 'cup_type' => 'regular']],
        ])->assertCreated();

        $takeawayNo = (string) $takeaway->json('data.order_number');
        $takeawayToken = (string) $takeaway->json('data.receipt_token');

        // Customer marks transfer finished -> visible in cashier queue.
        $this->postJson('/api/web/orders/' . $takeawayNo . '/transfer-confirm', [
            'token' => $takeawayToken,
            'transfer_confirmed' => true,
            'transfer_proof_note' => 'DANA a.n. Budi',
        ])->assertOk()->assertJsonPath('data.transfer_confirmed', true);

        Sanctum::actingAs($cashier);
        $queue = $this->getJson('/api/cashier/orders')->assertOk();
        $queuedTakeaway = collect($queue->json('data'))->firstWhere('order_number', $takeawayNo);
        self::assertNotNull($queuedTakeaway);
        self::assertTrue($queuedTakeaway['transfer_confirmed']);
        self::assertSame('DANA a.n. Budi', $queuedTakeaway['transfer_proof_note']);
        self::assertStringContainsString('/struk/' . $takeawayNo, $queuedTakeaway['receipt_url']);

        // Cashier confirms payment -> receipt unlocks official paid status, cashier name, and PNG download (no customer print button).
        $this->postJson('/api/cashier/orders/' . $takeawayNo . '/paid')->assertOk();
        $this->get('/struk/' . $takeawayNo . '?token=' . $takeawayToken)
            ->assertOk()
            ->assertSee('STRUK BELANJA · LUNAS')
            ->assertSee('Unduh Struk (PNG)')
            ->assertSee('Kasir')
            ->assertSee($cashier->name)
            ->assertDontSee('Cetak Struk');

        // Cashier print view (?print=1) still keeps the Cetak Struk button.
        $this->get('/struk/' . $takeawayNo . '?token=' . $takeawayToken . '&print=1')
            ->assertOk()
            ->assertSee('Cetak Struk')
            ->assertSee($cashier->name);

        // Optional customer login on /api/web/orders links order to account without requiring login for checkout.
        $webCust = $this->user('customer', 'optional-login@example.test');
        Sanctum::actingAs($webCust);
        $linked = $this->postJson('/api/web/orders', [
            'service_type' => 'dine_in',
            'table_number' => '9',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'cold']],
        ])->assertCreated();
        $linkedNo = (string) $linked->json('data.order_number');
        self::assertSame($webCust->id, (int) DB::table('orders')->where('order_number', $linkedNo)->value('user_id'));
        $myOrders = $this->getJson('/api/orders')->assertOk();
        self::assertSame($linkedNo, $myOrders->json('data.0.order_number'));
        self::assertNotEmpty($myOrders->json('data.0.receipt_token'));
    }

    public function test_web_login_token_enforces_no_discount_no_coin_redeem_and_no_coin_earn(): void
    {
        $customer = $this->user('customer', 'webcust@example.test', coinBalance: 30);
        $cashier = $this->user('cashier', 'cashier@example.test');
        $ingredientId = $this->ingredient(stock: 100);
        $menuId = $this->menuItem(name: 'Chicken Master', price: 60000, discountPercent: 25, ingredientId: $ingredientId, categoryName: 'Makanan');

        $login = $this->postJson('/api/login', [
            'identifier' => 'webcust@example.test',
            'password' => 'secret1234',
            'channel' => 'web',
        ])->assertOk();
        $webToken = (string) $login->json('token');

        // Even if client spoofs order_channel=app, web token forces web channel and rejects coin redemption.
        $this->withHeader('Authorization', 'Bearer ' . $webToken)->postJson('/api/orders', [
            'order_channel' => 'app',
            'customer_name' => 'Pelanggan Web',
            'service_type' => 'dine_in',
            'table_number' => '4',
            'payment_method' => 'cash',
            'coin_reward_type' => 'discount',
            'redeem_coins' => 10,
            'items' => [['menu_item_id' => $menuId, 'quantity' => 2]],
        ])->assertUnprocessable()->assertJsonValidationErrors('coin_reward_type');

        // Valid web order pays full normal price (2 * 60000 = 120000, zero discount).
        $orderRes = $this->withHeader('Authorization', 'Bearer ' . $webToken)->postJson('/api/orders', [
            'order_channel' => 'app',
            'customer_name' => 'Pelanggan Web',
            'service_type' => 'dine_in',
            'table_number' => '4',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 2]],
        ])->assertCreated();

        $orderNumber = (string) $orderRes->json('data.order_number');
        self::assertSame('web', $orderRes->json('data.order_channel'));
        self::assertEqualsWithDelta(0, (float) $orderRes->json('data.discount_amount'), 0.01);
        self::assertEqualsWithDelta(120000, (float) $orderRes->json('data.total_amount'), 0.01);

        // Cashier confirms paid -> web order over 100k earns 0 coins.
        Sanctum::actingAs($cashier);
        $this->postJson('/api/cashier/orders/' . $orderNumber . '/paid')->assertOk();
        self::assertSame(30, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));
        self::assertSame(0, (int) DB::table('orders')->where('order_number', $orderNumber)->value('coins_earned'));
    }

    public function test_app_order_applies_discount_and_awards_coins_once_for_100k_plus(): void
    {
        $customer = $this->user('customer', 'appcust@example.test', coinBalance: 0);
        $cashier = $this->user('cashier', 'cashier@example.test');
        $ingredientId = $this->ingredient(stock: 100);
        $menuId = $this->menuItem(name: 'Menu Besar', price: 60000, discountPercent: 10, ingredientId: $ingredientId, categoryName: 'Makanan');

        // 2 * (60000 - 10% = 54000) = 108000 -> qualifies for +10 coins.
        Sanctum::actingAs($customer);
        $orderRes = $this->postJson('/api/orders', [
            'order_channel' => 'app',
            'customer_name' => 'Pelanggan App',
            'service_type' => 'takeaway',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 2]],
        ])->assertCreated();

        $orderNumber = (string) $orderRes->json('data.order_number');
        self::assertSame('app', $orderRes->json('data.order_channel'));
        self::assertEqualsWithDelta(12000, (float) $orderRes->json('data.discount_amount'), 0.01);
        self::assertEqualsWithDelta(108000, (float) $orderRes->json('data.total_amount'), 0.01);
        self::assertSame(0, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));

        // Confirm paid twice -> coins awarded strictly once (+10).
        Sanctum::actingAs($cashier);
        $this->postJson('/api/cashier/orders/' . $orderNumber . '/paid')->assertOk();
        $this->postJson('/api/cashier/orders/' . $orderNumber . '/paid')->assertOk();

        self::assertSame(10, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));
        self::assertSame(10, (int) DB::table('orders')->where('order_number', $orderNumber)->value('coins_earned'));
        self::assertCount(1, DB::table('coin_transactions')->where('type', 'earn')->get());

        // Order below 100k earns 0 coins.
        Sanctum::actingAs($customer);
        $smallOrder = $this->postJson('/api/orders', [
            'order_channel' => 'app',
            'customer_name' => 'Pelanggan App',
            'service_type' => 'takeaway',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1]],
        ])->assertCreated();
        Sanctum::actingAs($cashier);
        $this->postJson('/api/cashier/orders/' . $smallOrder->json('data.order_number') . '/paid')->assertOk();
        self::assertSame(10, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));
    }

    public function test_app_customer_can_redeem_coins_for_discount_and_cancel_refunds_coins(): void
    {
        $customer = $this->user('customer', 'redeem@example.test', coinBalance: 15);
        $cashier = $this->user('cashier', 'cashier@example.test');
        $ingredientId = $this->ingredient(stock: 50);
        $menuId = $this->menuItem(name: 'Americano', price: 20000, discountPercent: 0, ingredientId: $ingredientId, categoryName: 'Kopi');

        Sanctum::actingAs($customer);
        $orderRes = $this->postJson('/api/orders', [
            'customer_name' => 'Penukar Diskon',
            'service_type' => 'dine_in',
            'payment_method' => 'cash',
            'coin_reward_type' => 'discount',
            'redeem_coins' => 10,
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1, 'temperature' => 'cold']],
        ])->assertCreated();

        $orderNumber = (string) $orderRes->json('data.order_number');
        self::assertEqualsWithDelta(10000, (float) $orderRes->json('data.total_amount'), 0.01);
        self::assertSame(10, $orderRes->json('data.coins_spent'));
        self::assertSame(5, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));

        // Cashier cancels unpaid order -> 10 coins refunded once.
        Sanctum::actingAs($cashier);
        $this->postJson('/api/cashier/orders/' . $orderNumber . '/cancel', ['note' => 'Pelanggan batal'])->assertOk();
        $this->postJson('/api/cashier/orders/' . $orderNumber . '/cancel', ['note' => 'Ulang batal'])->assertOk();

        self::assertSame(15, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));
        self::assertCount(1, DB::table('coin_transactions')->where('type', 'refund')->get());
    }

    public function test_app_customer_can_redeem_coins_for_free_drink_and_deducts_real_stock(): void
    {
        $customer = $this->user('customer', 'freebie@example.test', coinBalance: 12);
        $cashier = $this->user('cashier', 'cashier@example.test');
        $ingredientId = $this->ingredient(stock: 10);
        $menuId = $this->menuItem(name: 'Double Espresso', price: 10000, discountPercent: 0, ingredientId: $ingredientId, categoryName: 'Kopi', qtyPerServing: 2);

        Sanctum::actingAs($customer);
        $orderRes = $this->postJson('/api/orders', [
            'customer_name' => 'Penukar Gratis',
            'service_type' => 'dine_in',
            'payment_method' => 'cash',
            'coin_reward_type' => 'free_item',
            'free_reward_menu_item_id' => $menuId,
            'free_reward_temperature' => 'hot',
            'items' => [],
        ])->assertCreated();

        $orderNumber = (string) $orderRes->json('data.order_number');
        self::assertEqualsWithDelta(0, (float) $orderRes->json('data.total_amount'), 0.01);
        self::assertSame(10, $orderRes->json('data.coins_spent'));
        self::assertSame(2, (int) DB::table('users')->where('id', $customer->id)->value('coin_balance'));
        self::assertSame(1, (int) DB::table('order_items')->value('is_free_reward'));

        // Check /api/coins summary endpoint
        $coinsRes = $this->getJson('/api/coins')->assertOk();
        self::assertSame(2, $coinsRes->json('data.coin_balance'));
        self::assertCount(1, $coinsRes->json('data.transactions'));

        // Cashier processes free order -> deducts 2 units of ingredient stock
        Sanctum::actingAs($cashier);
        $this->postJson('/api/cashier/orders/' . $orderNumber . '/paid')->assertOk();
        self::assertEqualsWithDelta(8, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
    }

    private function user(string $role, string $email, int $coinBalance = 0): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => ucfirst($role),
            'email' => $email,
            'phone' => null,
            'password_hash' => Hash::make('secret1234'),
            'role' => $role,
            'coin_balance' => $coinBalance,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return User::query()->findOrFail($id);
    }

    private function ingredient(float $stock): int
    {
        return (int) DB::table('ingredients')->insertGetId([
            'name' => 'Biji Kopi',
            'unit' => 'gram',
            'current_stock' => $stock,
            'unit_cost' => 1000,
            'is_active' => 1,
            'cost_verified_at' => now(),
            'stock_verified_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function menuItem(
        string $name,
        float $price,
        int $discountPercent,
        int $ingredientId,
        string $categoryName = 'Kopi',
        float $qtyPerServing = 1
    ): int {
        $catId = DB::table('categories')->where('name', $categoryName)->value('id');
        if (!$catId) {
            $catId = DB::table('categories')->insertGetId([
                'name' => $categoryName,
                'sort_order' => 1,
                'is_active' => 1,
            ]);
        }
        $menuId = (int) DB::table('menu_items')->insertGetId([
            'category_id' => $catId,
            'name' => $name,
            'description' => 'Menu uji',
            'price' => $price,
            'discount_percent' => $discountPercent,
            'stock' => 20,
            'is_available' => 1,
            'is_featured' => 0,
            'temperature_options' => json_encode(['hot', 'cold']),
            'recipe_status' => 'validated',
            'updated_at' => now(),
        ]);
        DB::table('menu_recipe_ingredients')->insert([
            'menu_item_id' => $menuId,
            'ingredient_id' => $ingredientId,
            'quantity_per_serving' => $qtyPerServing,
        ]);
        return $menuId;
    }

    private function createSchema(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Feature tests may only use in-memory SQLite.');
        }

        foreach ([
            'coin_transactions', 'personal_access_tokens', 'ingredient_stock_movements',
            'inventory_audit_logs', 'payments', 'order_items', 'orders',
            'menu_recipe_ingredients', 'menu_items', 'categories', 'ingredients',
            'ingredient_categories', 'warehouse_items', 'staff_shifts',
            'daily_closings', 'inventory_locks', 'transfer_destinations', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable()->unique();
            $table->string('password_hash');
            $table->string('role');
            $table->unsignedInteger('coin_balance')->default(0);
            $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('image_url')->nullable();
            $table->text('image_urls')->nullable();
            $table->unsignedInteger('discount_percent')->default(0);
            $table->integer('stock')->default(0);
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->text('temperature_options')->nullable();
            $table->string('recipe_status')->default('pending');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('ingredient_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('area')->default('bar');
        });
        Schema::create('warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('purchase_unit')->default('kg');
            $table->string('base_unit')->default('gram');
            $table->decimal('conversion_to_base', 14, 3)->default(1000);
            $table->decimal('package_size', 14, 3)->nullable();
            $table->decimal('current_stock', 14, 3)->default(0);
            $table->decimal('minimum_stock', 14, 3)->default(0);
            $table->decimal('critical_stock', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('staff_shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->date('shift_date');
            $table->timestamps();
        });
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit');
            $table->string('ingredient_type')->default('raw_material');
            $table->string('preparation_recipe_status')->nullable();
            $table->decimal('current_stock', 14, 3);
            $table->decimal('minimum_stock', 14, 3)->default(0);
            $table->decimal('critical_stock', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('supplier_name')->nullable();
            $table->timestamp('cost_verified_at')->nullable();
            $table->timestamp('stock_verified_at')->nullable();
            $table->string('cost_source')->nullable();
            $table->timestamp('last_stock_in_at')->nullable();
            $table->unsignedBigInteger('warehouse_item_id')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('menu_recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('menu_item_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->decimal('quantity_per_serving', 14, 3);
        });
        Schema::create('transfer_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('account_name');
            $table->string('account_number');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('service_type')->nullable();
            $table->string('table_number')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('service_fee', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('order_status');
            $table->string('payment_status');
            $table->string('order_channel', 20)->default('app');
            $table->unsignedInteger('coins_earned')->default(0);
            $table->unsignedInteger('coins_spent')->default(0);
            $table->decimal('coin_discount_amount', 12, 2)->default(0);
            $table->string('coin_reward_type', 30)->nullable();
            $table->string('coin_reward_summary', 255)->nullable();
            $table->timestamp('coins_awarded_at')->nullable();
            $table->timestamp('coins_refunded_at')->nullable();
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('menu_item_id');
            $table->string('item_name_snapshot');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2)->default(0);
            $table->string('item_notes')->nullable();
            $table->string('temperature')->nullable();
            $table->string('cup_type')->nullable();
            $table->decimal('cup_extra', 12, 2)->default(0);
            $table->unsignedInteger('discount_percent')->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->boolean('is_free_reward')->default(false);
            $table->decimal('unit_hpp_snapshot', 14, 2)->nullable();
            $table->decimal('total_hpp_snapshot', 14, 2)->nullable();
            $table->longText('recipe_snapshot')->nullable();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('provider')->nullable();
            $table->string('method')->nullable();
            $table->unsignedBigInteger('transfer_destination_id')->nullable();
            $table->string('provider_reference')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status');
            $table->timestamp('paid_at')->nullable();
            $table->text('provider_payload')->nullable();
            $table->timestamps();
        });
        Schema::create('coin_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('type', 30);
            $table->integer('coins');
            $table->unsignedInteger('balance_after');
            $table->string('description', 255);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('ingredient_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ingredient_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('stock_opname_id')->nullable();
            $table->string('movement_type');
            $table->decimal('quantity_change', 14, 3);
            $table->decimal('stock_before', 14, 3);
            $table->decimal('stock_after', 14, 3);
            $table->decimal('unit_cost', 14, 2);
            $table->string('note');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('inventory_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('action');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->string('note');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('inventory_locks', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('active_stock_opname_id')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        DB::table('inventory_locks')->insert(['id' => 1]);
        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->date('business_date');
            $table->string('financial_status');
        });
    }
}
