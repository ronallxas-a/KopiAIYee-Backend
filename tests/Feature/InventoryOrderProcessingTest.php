<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryOrderProcessingTest extends TestCase
{
    public function test_admin_self_approval_preserves_sales_during_opname(): void
    {
        Sanctum::actingAs($this->user('admin', 'self-approval@example.test'));
        $ingredientId = $this->ingredient(stock: 10, cost: 500, costVerified: true);
        $this->menuWithRecipe($ingredientId, quantityPerServing: 1);
        $this->pendingOrder(quantity: 2);
        $start = $this->postJson('/api/admin/stock-opnames')->assertCreated();
        $id = $start->json('id');
        $detail = $start->json('data.details.0.id');
        $this->patchJson("/api/stock-opnames/$id/details/$detail", ['physical_stock' => 9, 'reason_code' => 'waste'])->assertOk();
        $this->postJson("/api/stock-opnames/$id/submit")->assertOk();
        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertOk();
        $this->postJson("/api/admin/stock-opnames/$id/approve")->assertOk();
        self::assertEqualsWithDelta(7, DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), .001);
        $this->postJson("/api/admin/stock-opnames/$id/approve")->assertStatus(409);
    }

    public function test_fill_matching_system_marks_single_and_remaining_opname_items_against_live_stock(): void
    {
        $admin = $this->user('admin', 'fill-opname@example.test');
        $customer = $this->user('customer', 'fill-cust@example.test');
        $ingA = $this->ingredient(stock: 95000, cost: 1, costVerified: true);
        $ingB = $this->ingredient(stock: 50000, cost: 10, costVerified: true);

        Sanctum::actingAs($admin);
        $start = $this->postJson('/api/admin/stock-opnames')->assertCreated();
        $sessionId = (int) $start->json('id');
        $details = collect($start->json('data.details'));
        $detailA = (int) $details->firstWhere('ingredient_id', $ingA)['id'];
        $detailB = (int) $details->firstWhere('ingredient_id', $ingB)['id'];

        // Customer cannot use fill-matching-system.
        Sanctum::actingAs($customer);
        $this->postJson("/api/stock-opnames/{$sessionId}/fill-matching-system")->assertForbidden();

        // Simulate a sale reducing ingredient A while opname is open (95000 -> 94500).
        DB::table('ingredients')->where('id', $ingA)->update(['current_stock' => 94500]);

        // Single detail match uses live stock (94500) with zero difference.
        Sanctum::actingAs($admin);
        $this->postJson("/api/stock-opnames/{$sessionId}/fill-matching-system", ['detail_id' => $detailA])
            ->assertOk()
            ->assertJsonPath('updated_count', 1);
        $rowA = DB::table('stock_opname_details')->where('id', $detailA)->first();
        self::assertEqualsWithDelta(94500, (float) $rowA->physical_stock, 0.001);
        self::assertEqualsWithDelta(0, (float) $rowA->difference, 0.001);

        // Bulk match fills only remaining uncounted detail B without overwriting A.
        $this->postJson("/api/stock-opnames/{$sessionId}/fill-matching-system")
            ->assertOk()
            ->assertJsonPath('updated_count', 1);
        $rowB = DB::table('stock_opname_details')->where('id', $detailB)->first();
        self::assertEqualsWithDelta(50000, (float) $rowB->physical_stock, 0.001);
        self::assertEqualsWithDelta(0, (float) $rowB->difference, 0.001);

        // Session can now be submitted immediately.
        $this->postJson("/api/stock-opnames/{$sessionId}/submit")->assertOk();
    }

    public function test_warehouse_stock_in_converts_units_updates_average_cost_and_checks_roles(): void
    {
        $admin = $this->user('admin', 'wh-admin@example.test');
        $supervisor = $this->user('supervisor', 'wh-sup@example.test');
        $cashier = $this->user('cashier', 'wh-cashier@example.test');
        $chef = $this->user('chef', 'wh-chef@example.test');

        Sanctum::actingAs($admin);
        $kgItemId = (int) $this->postJson('/api/admin/warehouse-items', [
            'name' => 'Gula Pasir',
            'purchase_unit' => 'kg',
            'quantity' => 2,
            'unit_price' => 15000,
        ])->assertCreated()->json('id');

        $dusItemId = (int) $this->postJson('/api/admin/warehouse-items', [
            'name' => 'Cup 16oz',
            'purchase_unit' => 'dus',
            'package_size' => 50,
            'quantity' => 1,
            'unit_price' => 25000,
        ])->assertCreated()->json('id');

        // Unauthorized roles cannot add warehouse stock.
        Sanctum::actingAs($cashier);
        $this->postJson("/api/admin/warehouse-items/{$kgItemId}/stock-in", [
            'quantity' => 1, 'unit_price' => 20000,
        ])->assertForbidden();

        Sanctum::actingAs($chef);
        $this->postJson("/api/admin/warehouse-items/{$kgItemId}/stock-in", [
            'quantity' => 1, 'unit_price' => 20000,
        ])->assertForbidden();

        // Supervisor adds 3 kg @ Rp 20.000/kg -> 2000g @ 15/g + 3000g @ 20/g = 5000g @ Rp 18/g.
        Sanctum::actingAs($supervisor);
        $this->postJson("/api/admin/warehouse-items/{$kgItemId}/stock-in", [
            'quantity' => 3, 'unit_price' => 20000,
        ])->assertOk()->assertJsonPath('success', true);

        $kgItem = DB::table('warehouse_items')->where('id', $kgItemId)->first();
        self::assertEqualsWithDelta(5000, (float) $kgItem->current_stock, 0.001);
        self::assertEqualsWithDelta(18, (float) $kgItem->unit_cost, 0.01);

        $kgMove = DB::table('warehouse_stock_movements')
            ->where('warehouse_item_id', $kgItemId)->where('movement_type', 'stock_in')->first();
        self::assertNotNull($kgMove);
        self::assertSame($supervisor->id, (int) $kgMove->user_id);
        self::assertEqualsWithDelta(3, (float) $kgMove->entered_quantity, 0.001);
        self::assertSame('kg', $kgMove->entered_unit);
        self::assertEqualsWithDelta(3000, (float) $kgMove->quantity_change, 0.001);
        self::assertEqualsWithDelta(2000, (float) $kgMove->stock_before, 0.001);
        self::assertEqualsWithDelta(5000, (float) $kgMove->stock_after, 0.001);
        self::assertEqualsWithDelta(20, (float) $kgMove->unit_cost, 0.01);
        self::assertEqualsWithDelta(60000, (float) $kgMove->total_cost, 0.01);

        // Admin adds 2 dus (2 * 50 = 100 pcs) @ Rp 35.000/dus -> 50 pcs @ 500 + 100 pcs @ 700 = 150 pcs @ 633.33.
        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/warehouse-items/{$dusItemId}/stock-in", [
            'quantity' => 2, 'unit_price' => 35000,
        ])->assertOk()->assertJsonPath('success', true);

        $dusItem = DB::table('warehouse_items')->where('id', $dusItemId)->first();
        self::assertEqualsWithDelta(150, (float) $dusItem->current_stock, 0.001);
        self::assertEqualsWithDelta(633.33, (float) $dusItem->unit_cost, 0.01);

        $history = $this->getJson('/api/admin/warehouse-movements')->assertOk()->json('data');
        self::assertCount(4, $history);
    }

    public function test_supervisor_participation_rules_orders_during_opname_and_negative_stock_rejection(): void
    {
        $supStarter = $this->user('supervisor', 'sup-start@example.test');
        $supCounter = $this->user('supervisor', 'sup-count@example.test');
        $supSubmitter = $this->user('supervisor', 'sup-submit@example.test');
        $supIndependent = $this->user('supervisor', 'sup-ok@example.test');
        $cashier = $this->user('cashier', 'op-cashier@example.test');

        $categoryId = (int) DB::table('categories')->insertGetId(['name' => 'Snack', 'sort_order' => 1, 'is_active' => 1]);
        $ingredientId = $this->ingredient(stock: 5, cost: 1000, costVerified: true);
        $menuId = $this->menuWithRecipe($ingredientId, quantityPerServing: 2);
        DB::table('menu_items')->where('id', $menuId)->update(['category_id' => $categoryId, 'price' => 15000]);

        Sanctum::actingAs($supStarter);
        $start = $this->postJson('/api/admin/stock-opnames')->assertCreated();
        $sessionId = (int) $start->json('id');
        $detailId = (int) $start->json('data.details.0.id');

        // Orders can still be created and paid during an active opname.
        Sanctum::actingAs($cashier);
        $createdOrder = $this->postJson('/api/staff/orders', [
            'customer_name' => 'Pelanggan Saat Opname',
            'service_type' => 'dine_in',
            'table_number' => '2',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1]],
        ])->assertCreated();
        $orderNumber = (string) $createdOrder->json('data.order_number');

        // Counter records a -2 difference against current stock (5 -> 3).
        Sanctum::actingAs($supCounter);
        $this->patchJson("/api/stock-opnames/{$sessionId}/details/{$detailId}", [
            'physical_stock' => 3, 'reason_code' => 'waste',
        ])->assertOk();

        // Submitter submits opname.
        Sanctum::actingAs($supSubmitter);
        $this->postJson("/api/stock-opnames/{$sessionId}/submit")->assertOk();

        // Participating supervisors (starter, counter, submitter) are all forbidden from approving.
        foreach ([$supStarter, $supCounter, $supSubmitter] as $participant) {
            Sanctum::actingAs($participant);
            $this->postJson("/api/admin/stock-opnames/{$sessionId}/approve")->assertForbidden();
        }

        // Two paid orders consume 4 units (5 -> 1), so applying difference -2 would produce -1 (< 0) and must fail.
        Sanctum::actingAs($cashier);
        $this->postJson("/api/cashier/orders/{$orderNumber}/paid")->assertOk();
        $secondOrder = $this->postJson('/api/staff/orders', [
            'customer_name' => 'Pelanggan Kedua',
            'service_type' => 'dine_in',
            'table_number' => '3',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1]],
        ])->assertCreated()->json('data.order_number');
        $this->postJson("/api/cashier/orders/{$secondOrder}/paid")->assertOk();
        self::assertEqualsWithDelta(1, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);

        Sanctum::actingAs($supIndependent);
        $this->postJson("/api/admin/stock-opnames/{$sessionId}/approve")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock');
        self::assertEqualsWithDelta(1, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertSame('pending_approval', DB::table('stock_opname_sessions')->where('id', $sessionId)->value('status'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->createIsolatedInventorySchema();
        (require database_path('migrations/2026_12_12_100000_create_workforce_tracking.php'))->up();
    }

    public function test_payment_deducts_recipe_stock_once_and_saves_hpp_snapshot(): void
    {
        $cashier = $this->cashier();
        DB::table('work_sessions')->insert(['user_id' => $cashier->id, 'assigned_by' => $cashier->id, 'started_at' => now('Asia/Jakarta')->subHour()]);
        $ingredientId = $this->ingredient(stock: 10, cost: 2500, costVerified: true);
        $this->menuWithRecipe($ingredientId, quantityPerServing: 0.3);
        $this->pendingOrder(quantity: 2);

        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertOk()->assertJsonPath('success', true);

        self::assertEqualsWithDelta(9.4, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertNull(DB::table('ingredients')->where('id', $ingredientId)->value('stock_verified_at'));
        self::assertSame('paid', DB::table('orders')->where('order_number', 'ORD-TEST')->value('payment_status'));
        self::assertSame('paid', DB::table('payments')->where('order_id', 1)->value('status'));
        self::assertEqualsWithDelta(-0.6, (float) DB::table('ingredient_stock_movements')->value('quantity_change'), 0.001);
        self::assertEqualsWithDelta(750, (float) DB::table('order_items')->value('unit_hpp_snapshot'), 0.001);
        self::assertEqualsWithDelta(1500, (float) DB::table('order_items')->value('total_hpp_snapshot'), 0.001);
        self::assertCount(1, DB::table('ingredient_stock_movements')->get());

        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertOk();
        self::assertEqualsWithDelta(9.4, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertCount(1, DB::table('ingredient_stock_movements')->get());
        self::assertNotNull($cashier->id);
        self::assertSame(1, DB::table('staff_order_events')->where('action', 'paid')->count());
        Sanctum::actingAs($this->user('admin', 'report-admin@example.test'));
        $this->getJson('/api/admin/staff-report')->assertOk()->assertJsonPath('data.0.orders_served', 1);
    }

    public function test_payment_confirmation_preserves_older_failed_payment_attempts(): void
    {
        $this->cashier();
        $ingredientId = $this->ingredient(stock: 10, cost: 1000, costVerified: true);
        $this->menuWithRecipe($ingredientId, quantityPerServing: 1);
        $this->pendingOrder(quantity: 1);
        DB::table('payments')->where('order_id', 1)->update(['method' => 'bank_transfer', 'status' => 'failed']);
        DB::table('payments')->insert(['order_id' => 1, 'method' => 'cash', 'status' => 'pending', 'updated_at' => now()]);

        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertOk();

        self::assertSame(['failed', 'paid'], DB::table('payments')->where('order_id', 1)->orderBy('id')->pluck('status')->all());
        self::assertSame(['bank_transfer', 'cash'], DB::table('payments')->where('order_id', 1)->orderBy('id')->pluck('method')->all());
        self::assertEqualsWithDelta(9, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertCount(1, DB::table('ingredient_stock_movements')->where('movement_type', 'sale')->get());
    }

    public function test_order_cancellation_preserves_expired_payment_history(): void
    {
        $this->cashier();
        $this->pendingOrder(quantity: 1);
        DB::table('payments')->where('order_id', 1)->update(['method' => 'bank_transfer', 'status' => 'expired']);
        DB::table('payments')->insert(['order_id' => 1, 'method' => 'cash', 'status' => 'pending', 'updated_at' => now()]);

        $this->postJson('/api/cashier/orders/ORD-TEST/cancel', ['note' => 'Pelanggan membatalkan pesanan'])->assertOk();

        self::assertSame(['expired', 'failed'], DB::table('payments')->where('order_id', 1)->orderBy('id')->pluck('status')->all());
        self::assertSame('cancelled', DB::table('orders')->where('order_number', 'ORD-TEST')->value('order_status'));
        self::assertCount(0, DB::table('ingredient_stock_movements')->get());
    }

    public function test_barista_and_cashier_can_complete_paid_order_and_rejects_unpaid_or_unauthorized(): void
    {
        $cashier = $this->cashier();
        $barista = $this->user('barista', 'barista@example.test');
        $waiter = $this->user('waiter', 'waiter@example.test');
        $customer = $this->user('customer', 'customer@example.test');
        $ingredientId = $this->ingredient(stock: 10, cost: 1000, costVerified: true);
        $this->menuWithRecipe($ingredientId, quantityPerServing: 1);
        $this->pendingOrder(quantity: 1);

        // Unpaid order cannot be completed by barista or cashier
        Sanctum::actingAs($barista);
        $this->postJson('/api/staff/orders/ORD-TEST/complete')->assertStatus(422);
        Sanctum::actingAs($cashier);
        $this->postJson('/api/staff/orders/ORD-TEST/complete')->assertStatus(422);

        // Cashier confirms payment first
        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertOk();

        // Waiter and customer cannot mark completion
        Sanctum::actingAs($waiter);
        $this->postJson('/api/staff/orders/ORD-TEST/complete')->assertStatus(403);
        Sanctum::actingAs($customer);
        $this->postJson('/api/staff/orders/ORD-TEST/complete')->assertStatus(403);

        // Cashier can validate paid order as ready/completed (and repeat call is idempotent)
        Sanctum::actingAs($cashier);
        $this->postJson('/api/staff/orders/ORD-TEST/complete')->assertOk()->assertJsonPath('success', true);
        self::assertSame('completed', DB::table('orders')->where('order_number', 'ORD-TEST')->value('order_status'));

        // Barista repeat call remains idempotent
        Sanctum::actingAs($barista);
        $this->postJson('/api/staff/orders/ORD-TEST/complete')->assertOk()->assertJsonPath('success', true);
    }

    public function test_legacy_paid_order_is_not_retroactively_deducted(): void
    {
        $this->cashier();
        $ingredientId = $this->ingredient(stock: 10, cost: 1000, costVerified: true);
        $menuId = $this->menuWithRecipe($ingredientId, quantityPerServing: 2);
        $orderId = (int) DB::table('orders')->insertGetId([
            'order_number' => 'ORD-LEGACY-PAID', 'payment_status' => 'paid', 'order_status' => 'completed',
            'total_amount' => 5000, 'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId, 'menu_item_id' => $menuId, 'item_name_snapshot' => 'Menu Uji Lama', 'quantity' => 1,
        ]);
        DB::table('payments')->insert([
            'order_id' => $orderId, 'status' => 'paid', 'paid_at' => now()->subDays(5), 'updated_at' => now()->subDays(5),
        ]);

        $this->postJson('/api/cashier/orders/ORD-LEGACY-PAID/paid')->assertStatus(409);

        self::assertSame('paid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        self::assertSame('completed', DB::table('orders')->where('id', $orderId)->value('order_status'));
        self::assertNull(DB::table('orders')->where('id', $orderId)->value('stock_deducted_at'));
        self::assertSame('paid', DB::table('payments')->where('order_id', $orderId)->value('status'));
        self::assertEqualsWithDelta(10, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertCount(0, DB::table('ingredient_stock_movements')->get());
        self::assertNull(DB::table('order_items')->where('order_id', $orderId)->value('total_hpp_snapshot'));
    }

    public function test_order_queue_shows_each_order_once_with_its_latest_payment_method(): void
    {
        $this->cashier();
        $this->pendingOrder(quantity: 1);
        DB::table('payments')->where('order_id', 1)->update(['method' => 'cash']);
        DB::table('payments')->insert([
            'order_id' => 1, 'method' => 'bank_transfer', 'status' => 'failed', 'updated_at' => now()->addSecond(),
        ]);

        $response = $this->getJson('/api/cashier/orders')->assertOk();

        self::assertCount(1, $response->json('data'));
        self::assertSame('ORD-TEST', $response->json('data.0.order_number'));
        self::assertSame('bank_transfer', $response->json('data.0.payment_method'));
    }

    public function test_menu_without_validated_recipe_cannot_create_new_order(): void
    {
        $this->cashier();
        $menuId = (int) DB::table('menu_items')->insertGetId(['name' => 'Menu Resep Belum Siap']);

        $this->postJson('/api/staff/orders', [
            'customer_name' => 'Pelanggan Uji',
            'service_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_item_id' => $menuId, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items');

        self::assertCount(0, DB::table('orders')->get());
        self::assertCount(0, DB::table('order_items')->get());
        self::assertCount(0, DB::table('payments')->get());
    }

    public function test_payment_with_insufficient_component_stock_changes_nothing(): void
    {
        $this->cashier();
        $enoughId = $this->ingredient(stock: 10, cost: 1000, costVerified: true);
        $shortId = $this->ingredient(stock: 0.2, cost: 500, costVerified: true);
        $menuId = $this->menuWithRecipe($enoughId, quantityPerServing: 1);
        DB::table('menu_recipe_ingredients')->insert([
            'menu_item_id' => $menuId,
            'ingredient_id' => $shortId,
            'quantity_per_serving' => 0.5,
        ]);
        $this->pendingOrder(quantity: 1, menuId: $menuId);

        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertUnprocessable();

        self::assertEqualsWithDelta(10, (float) DB::table('ingredients')->where('id', $enoughId)->value('current_stock'), 0.001);
        self::assertEqualsWithDelta(0.2, (float) DB::table('ingredients')->where('id', $shortId)->value('current_stock'), 0.001);
        self::assertSame('pending', DB::table('orders')->where('order_number', 'ORD-TEST')->value('payment_status'));
        self::assertSame('pending', DB::table('payments')->where('order_id', 1)->value('status'));
        self::assertCount(0, DB::table('ingredient_stock_movements')->get());
    }

    public function test_payment_rejects_recipe_with_inactive_ingredient(): void
    {
        $this->cashier();
        $ingredientId = $this->ingredient(stock: 10, cost: 1000, costVerified: true, active: false);
        $this->menuWithRecipe($ingredientId, quantityPerServing: 1);
        $this->pendingOrder(quantity: 1);

        $this->postJson('/api/cashier/orders/ORD-TEST/paid')->assertUnprocessable();

        self::assertEqualsWithDelta(10, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertSame('pending', DB::table('orders')->where('order_number', 'ORD-TEST')->value('payment_status'));
        self::assertCount(0, DB::table('ingredient_stock_movements')->get());
    }

    public function test_stock_in_updates_average_cost_and_purchase_history(): void
    {
        $supervisor = $this->user('supervisor', 'supervisor@example.test');
        Sanctum::actingAs($supervisor);
        $ingredientId = $this->ingredient(stock: 2, cost: 1000, costVerified: true);

        $this->postJson('/api/admin/ingredients/' . $ingredientId . '/stock-in', [
            'quantity' => 2,
            'unit_cost' => 2000,
            'supplier_name' => 'Pemasok Uji',
            'invoice_number' => 'INV-UJI-1',
            'note' => 'Penerimaan bahan uji terisolasi',
        ])->assertOk()->assertJsonPath('success', true);

        $ingredient = DB::table('ingredients')->where('id', $ingredientId)->first();
        self::assertEqualsWithDelta(4, (float) $ingredient->current_stock, 0.001);
        self::assertEqualsWithDelta(1500, (float) $ingredient->unit_cost, 0.001);
        self::assertNull($ingredient->cost_verified_at);
        self::assertNull($ingredient->stock_verified_at);
        self::assertEqualsWithDelta(4000, (float) DB::table('stock_purchases')->value('total_cost'), 0.001);
        self::assertEqualsWithDelta(2, (float) DB::table('ingredient_stock_movements')->value('quantity_change'), 0.001);
    }

    public function test_stock_opname_requires_submission_then_approval_before_adjusting_stock(): void
    {
        $staff = $this->user('supervisor', 'opname-staff@example.test');
        Sanctum::actingAs($staff);
        $ingredientId = $this->ingredient(stock: 10, cost: 500, costVerified: true);

        $start = $this->postJson('/api/admin/stock-opnames')->assertCreated()->assertJsonPath('success', true);
        $sessionId = (int) $start->json('id');
        $detailId = (int) $start->json('data.details.0.id');
        self::assertSame($sessionId, (int) DB::table('inventory_locks')->where('id', 1)->value('active_stock_opname_id'));

        $this->postJson('/api/admin/ingredients/' . $ingredientId . '/stock-in', [
            'quantity' => 2,
            'unit_cost' => 500,
        ])->assertStatus(422);
        self::assertEqualsWithDelta(10, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertSame(0, DB::table('stock_purchases')->count());

        $this->patchJson('/api/stock-opnames/' . $sessionId . '/details/' . $detailId, [
            'physical_stock' => 8,
            'reason_code' => 'waste',
            'note' => 'Bahan rusak saat penanganan',
        ])->assertOk();
        $this->postJson('/api/stock-opnames/' . $sessionId . '/submit')->assertOk();
        self::assertSame('pending_approval', DB::table('stock_opname_sessions')->where('id', $sessionId)->value('status'));
        self::assertEqualsWithDelta(10, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);

        $this->postJson('/api/admin/stock-opnames/' . $sessionId . '/approve')->assertForbidden();
        self::assertSame('pending_approval', DB::table('stock_opname_sessions')->where('id', $sessionId)->value('status'));
        self::assertSame($sessionId, (int) DB::table('inventory_locks')->where('id', 1)->value('active_stock_opname_id'));
        self::assertEqualsWithDelta(10, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);

        Sanctum::actingAs($this->user('supervisor', 'opname-approver@example.test'));
        $this->postJson('/api/admin/stock-opnames/' . $sessionId . '/approve')->assertOk()->assertJsonPath('success', true);

        self::assertSame('approved', DB::table('stock_opname_sessions')->where('id', $sessionId)->value('status'));
        self::assertEqualsWithDelta(8, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertNull(DB::table('inventory_locks')->where('id', 1)->value('active_stock_opname_id'));
        self::assertEqualsWithDelta(-2, (float) DB::table('ingredient_stock_movements')->where('movement_type', 'stock_opname')->value('quantity_change'), 0.001);
        self::assertNotNull(DB::table('ingredients')->where('id', $ingredientId)->value('stock_verified_at'));
    }

    public function test_daily_close_snapshots_financial_totals_and_blocks_late_expense(): void
    {
        Sanctum::actingAs($this->user('admin', 'finance-admin@example.test'));
        $today = now('Asia/Jakarta')->toDateString();
        $ingredientId = $this->ingredient(stock: 4, cost: 500, costVerified: true);
        DB::table('orders')->insert([
            'order_number' => 'ORD-PAID', 'payment_status' => 'paid', 'order_status' => 'completed',
            'total_amount' => 10000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => 1, 'menu_item_id' => 1, 'item_name_snapshot' => 'Menu Uji', 'quantity' => 1,
            'total_hpp_snapshot' => 3000,
            'recipe_snapshot' => json_encode([['ingredient_id' => $ingredientId, 'cost_verified' => true]]),
        ]);
        DB::table('payments')->insert(['order_id' => 1, 'status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
        $this->postJson('/api/admin/expenses', [
            'title' => 'Listrik operasional', 'amount' => 2000, 'category' => 'utilities',
            'expense_date' => $today, 'note' => 'Tagihan uji terisolasi',
        ])->assertCreated();

        $close = $this->postJson('/api/admin/daily-closing', ['business_date' => $today])
            ->assertCreated()->assertJsonPath('success', true);
        self::assertEqualsWithDelta(10000, (float) $close->json('data.financial_snapshot.sales'), 0.001);
        self::assertEqualsWithDelta(3000, (float) $close->json('data.financial_snapshot.hpp'), 0.001);
        self::assertEqualsWithDelta(2000, (float) $close->json('data.financial_snapshot.operating_expenses'), 0.001);
        self::assertEqualsWithDelta(5000, (float) $close->json('data.financial_snapshot.estimated_net_operating_result'), 0.001);
        self::assertSame('not_verified', $close->json('data.inventory_status'));

        $this->postJson('/api/admin/expenses', [
            'title' => 'Pengeluaran setelah tutup', 'amount' => 1000,
            'expense_date' => $today, 'note' => 'Tidak boleh mengubah snapshot',
        ])->assertUnprocessable();
        $this->postJson('/api/admin/ingredients/' . $ingredientId . '/stock-in', [
            'quantity' => 2, 'unit_cost' => 500, 'note' => 'Restok setelah tutup harus ditolak',
        ])->assertUnprocessable();
        self::assertCount(1, DB::table('expenses')->get());
        self::assertEqualsWithDelta(4, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertCount(0, DB::table('stock_purchases')->get());
        self::assertCount(1, DB::table('daily_closings')->get());
    }

    public function test_admin_can_create_opening_ingredient_and_validate_menu_recipe(): void
    {
        Sanctum::actingAs($this->user('admin', 'recipe-admin@example.test'));
        $created = $this->postJson('/api/admin/ingredients', [
            'name' => 'Kopi Arabika Uji', 'unit' => 'gram', 'current_stock' => 500,
            'minimum_stock' => 100, 'critical_stock' => 50, 'unit_cost' => 250,
            'ingredient_type' => 'raw_material',
        ])->assertCreated()->assertJsonPath('success', true);
        $ingredientId = (int) $created->json('id');
        self::assertEqualsWithDelta(500, (float) DB::table('ingredients')->where('id', $ingredientId)->value('current_stock'), 0.001);
        self::assertSame('opening', DB::table('ingredient_stock_movements')->where('ingredient_id', $ingredientId)->value('movement_type'));
        self::assertEqualsWithDelta(500, (float) DB::table('ingredient_stock_movements')->where('ingredient_id', $ingredientId)->value('quantity_change'), 0.001);

        $menuId = (int) DB::table('menu_items')->insertGetId(['name' => 'Kopi Susu Uji', 'recipe_status' => 'pending']);
        $this->putJson('/api/admin/menu-items/' . $menuId . '/recipe', [
            'items' => [['ingredient_id' => $ingredientId, 'quantity_per_serving' => 18]],
        ])->assertOk()->assertJsonPath('success', true);
        self::assertSame('pending', DB::table('menu_items')->where('id', $menuId)->value('recipe_status'));

        Sanctum::actingAs($this->user('supervisor', 'recipe-supervisor@example.test'));
        $this->postJson('/api/admin/menu-items/' . $menuId . '/recipe/validate')->assertOk()->assertJsonPath('success', true);
        self::assertSame('validated', DB::table('menu_items')->where('id', $menuId)->value('recipe_status'));
        self::assertEqualsWithDelta(18, (float) DB::table('menu_recipe_ingredients')->where('menu_item_id', $menuId)->value('quantity_per_serving'), 0.001);
    }

    public function test_semi_finished_production_consumes_raw_stock_and_records_weighted_cost(): void
    {
        $rawId = $this->ingredient(stock: 20, cost: 1000, costVerified: true);
        $outputId = $this->ingredient(stock: 0, cost: 0, costVerified: false);
        DB::table('ingredients')->where('id', $outputId)->update(['ingredient_type' => 'semi_finished', 'unit' => 'portion']);

        Sanctum::actingAs($this->user('admin', 'production-admin@example.test'));
        $this->putJson('/api/admin/ingredients/' . $outputId . '/preparation-recipe', [
            'items' => [['ingredient_id' => $rawId, 'quantity_per_unit' => 2]],
        ])->assertOk();
        Sanctum::actingAs($this->user('supervisor', 'production-supervisor@example.test'));
        $this->postJson('/api/admin/ingredients/' . $outputId . '/preparation-recipe/validate')->assertOk();
        Sanctum::actingAs($this->user('chef', 'production-chef@example.test'));
        $this->postJson('/api/admin/ingredients/' . $outputId . '/produce', [
            'quantity' => 3, 'note' => 'Batch saus uji terisolasi',
        ])->assertCreated()->assertJsonPath('data.cost_verified', true);

        self::assertEqualsWithDelta(14, (float) DB::table('ingredients')->where('id', $rawId)->value('current_stock'), 0.001);
        self::assertEqualsWithDelta(3, (float) DB::table('ingredients')->where('id', $outputId)->value('current_stock'), 0.001);
        self::assertEqualsWithDelta(2000, (float) DB::table('ingredients')->where('id', $outputId)->value('unit_cost'), 0.001);
        self::assertNotNull(DB::table('ingredients')->where('id', $outputId)->value('cost_verified_at'));
        self::assertEqualsWithDelta(-6, (float) DB::table('ingredient_stock_movements')->where('movement_type', 'production_use')->value('quantity_change'), 0.001);
        self::assertEqualsWithDelta(3, (float) DB::table('ingredient_stock_movements')->where('movement_type', 'production_output')->value('quantity_change'), 0.001);
        self::assertCount(1, DB::table('ingredient_production_batches')->get());
        self::assertCount(1, DB::table('ingredient_production_details')->get());
    }

    public function test_cost_change_is_audited_and_disabling_stocked_ingredient_is_blocked(): void
    {
        Sanctum::actingAs($this->user('admin', 'ingredient-admin@example.test'));
        $ingredientId = $this->ingredient(stock: 5, cost: 1000, costVerified: true);
        $menuId = $this->menuWithRecipe($ingredientId, quantityPerServing: 1);

        $this->patchJson('/api/admin/ingredients/' . $ingredientId, ['unit_cost' => 1200])->assertOk();
        self::assertEqualsWithDelta(1200, (float) DB::table('ingredients')->where('id', $ingredientId)->value('unit_cost'), 0.001);
        self::assertNull(DB::table('ingredients')->where('id', $ingredientId)->value('cost_verified_at'));
        self::assertSame('ingredient_cost_changed', DB::table('inventory_audit_logs')->value('action'));

        $this->postJson('/api/admin/ingredients/' . $ingredientId . '/verify-cost', [
            'source' => 'invoice',
        ])->assertOk()->assertJsonPath('success', true);
        self::assertNotNull(DB::table('ingredients')->where('id', $ingredientId)->value('cost_verified_at'));
        self::assertStringContainsString('1.200,00', DB::table('inventory_audit_logs')->where('action', 'ingredient_cost_verified')->value('note'));

        $this->patchJson('/api/admin/ingredients/' . $ingredientId, ['is_active' => false])->assertUnprocessable();
        self::assertTrue((bool) DB::table('ingredients')->where('id', $ingredientId)->value('is_active'));

        DB::table('ingredients')->where('id', $ingredientId)->update(['current_stock' => 0]);
        $this->patchJson('/api/admin/ingredients/' . $ingredientId, ['is_active' => false])->assertOk();
        self::assertFalse((bool) DB::table('ingredients')->where('id', $ingredientId)->value('is_active'));
        self::assertSame('pending', DB::table('menu_items')->where('id', $menuId)->value('recipe_status'));
    }

    public function test_inventory_report_returns_movements_and_persists_snapshot(): void
    {
        Sanctum::actingAs($this->user('supervisor', 'inventory-report-supervisor@example.test'));
        $today = now('Asia/Jakarta')->toDateString();
        $ingredientId = $this->ingredient(stock: 8, cost: 750, costVerified: true);
        DB::table('ingredient_stock_movements')->insert([
            ['ingredient_id' => $ingredientId, 'user_id' => 1, 'movement_type' => 'restock', 'quantity_change' => 5, 'stock_before' => 3, 'stock_after' => 8, 'unit_cost' => 750, 'note' => 'Restok', 'created_at' => now()],
            ['ingredient_id' => $ingredientId, 'user_id' => 1, 'movement_type' => 'sale', 'quantity_change' => -2, 'stock_before' => 10, 'stock_after' => 8, 'unit_cost' => 750, 'note' => 'Pemakaian', 'created_at' => now()],
        ]);

        $report = $this->getJson('/api/admin/inventory-report?start_date=' . $today . '&end_date=' . $today)
            ->assertOk()->assertJsonPath('success', true);
        self::assertEqualsWithDelta(5, (float) $report->json('data.0.stock_in'), 0.001);
        self::assertEqualsWithDelta(2, (float) $report->json('data.0.consumed'), 0.001);
        self::assertEqualsWithDelta(6000, (float) $report->json('data.0.estimated_value'), 0.001);

        $saved = $this->postJson('/api/admin/inventory-report/snapshots', ['start_date' => $today, 'end_date' => $today])
            ->assertCreated()->assertJsonPath('success', true);
        $snapshotId = (int) $saved->json('id');
        $snapshot = $this->getJson('/api/admin/inventory-report/snapshots/' . $snapshotId)
            ->assertOk()->assertJsonPath('success', true);
        self::assertSame('Bahan 1', $snapshot->json('data.details.0.ingredient_name_snapshot'));
        self::assertEqualsWithDelta(5, (float) $snapshot->json('data.details.0.stock_in'), 0.001);
        self::assertEqualsWithDelta(2, (float) $snapshot->json('data.details.0.consumed'), 0.001);
    }

    public function test_finance_chart_buckets_sales_by_paid_date_and_expenses_by_business_date(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::create(2026, 11, 1, 14, 0, 0, 'Asia/Jakarta'));
        Sanctum::actingAs($this->user('admin', 'finance-chart-admin@example.test'));
        $now = now('Asia/Jakarta');
        $paidToday = $now->copy()->setTime(10, 30, 0);
        $paidLastMonth = $now->copy()->subMonth()->setTime(13, 0, 0);
        $this->insertPaidFinanceOrder('ORD-CHART-TODAY', 10000, 3000, $paidToday);
        $this->insertPaidFinanceOrder('ORD-CHART-OLD', 5000, 2500, $paidLastMonth);
        DB::table('expenses')->insert([
            ['title' => 'Biaya hari ini', 'amount' => 2000, 'category' => 'utilities', 'expense_date' => $now->toDateString(), 'created_by' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Biaya tanggal lalu', 'amount' => 300, 'category' => 'maintenance', 'expense_date' => $now->copy()->subDay()->toDateString(), 'created_by' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('HOUR', static fn ($value) => (int) date('G', strtotime((string) $value)));
        $pdo->sqliteCreateFunction('WEEKDAY', static fn ($value) => (int) date('N', strtotime((string) $value)) - 1);
        $pdo->sqliteCreateFunction('DAYOFMONTH', static fn ($value) => (int) date('j', strtotime((string) $value)));
        $pdo->sqliteCreateFunction('MONTH', static fn ($value) => (int) date('n', strtotime((string) $value)));
        $pdo->sqliteCreateFunction('FLOOR', static fn ($value) => floor((float) $value));

        $daily = $this->getJson('/api/admin/finance-chart?period=daily')->assertOk()->json('data');
        self::assertEqualsWithDelta(10000, (float) $daily['sales_total'], 0.001);
        self::assertEqualsWithDelta(3000, (float) $daily['hpp_total'], 0.001);
        self::assertEqualsWithDelta(2000, (float) $daily['expense_total'], 0.001);
        self::assertEqualsWithDelta(5000, (float) $daily['estimated_operating_result'], 0.001);

        $periodTotals = [
            'weekly' => ['sales' => 10000, 'expenses' => 2300],
            'monthly' => ['sales' => 10000, 'expenses' => 2000],
            'yearly' => ['sales' => 15000, 'expenses' => 2300],
        ];
        foreach ($periodTotals as $period => $totals) {
            $chart = $this->getJson('/api/admin/finance-chart?period=' . $period)->assertOk()->json('data');
            self::assertEqualsWithDelta($totals['sales'], (float) $chart['sales_total'], 0.001, 'Paid date bucket mismatch for ' . $period);
            self::assertEqualsWithDelta($totals['expenses'], (float) $chart['expense_total'], 0.001, 'Business date bucket mismatch for ' . $period);
        }
    }

    public function test_finance_reports_count_an_order_once_even_if_it_has_duplicate_paid_rows(): void
    {
        Sanctum::actingAs($this->user('admin', 'finance-duplicate-admin@example.test'));
        $now = now('Asia/Jakarta');
        $paidAt = $now->copy()->setTime(10, 0, 0);
        $this->insertPaidFinanceOrder('ORD-DUPLICATE-PAID', 10000, 3000, $paidAt);
        $orderId = (int) DB::table('orders')->where('order_number', 'ORD-DUPLICATE-PAID')->value('id');
        DB::table('payments')->insert([
            'order_id' => $orderId, 'status' => 'paid',
            'paid_at' => $paidAt->copy()->addMinutes(1), 'updated_at' => $paidAt->copy()->addMinutes(1),
        ]);

        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('HOUR', static fn ($value) => (int) date('G', strtotime((string) $value)));
        $pdo->sqliteCreateFunction('WEEKDAY', static fn ($value) => (int) date('N', strtotime((string) $value)) - 1);
        $pdo->sqliteCreateFunction('DAYOFMONTH', static fn ($value) => (int) date('j', strtotime((string) $value)));
        $pdo->sqliteCreateFunction('MONTH', static fn ($value) => (int) date('n', strtotime((string) $value)));
        $pdo->sqliteCreateFunction('FLOOR', static fn ($value) => floor((float) $value));

        $dashboard = $this->getJson('/api/admin/dashboard')->assertOk()->json('data');
        self::assertEqualsWithDelta(10000, (float) $dashboard['today_sales'], 0.001);
        $chart = $this->getJson('/api/admin/finance-chart?period=daily')->assertOk()->json('data');
        self::assertEqualsWithDelta(10000, (float) $chart['sales_total'], 0.001);
        self::assertEqualsWithDelta(3000, (float) $chart['hpp_total'], 0.001);

        $close = $this->postJson('/api/admin/daily-closing', ['business_date' => $now->toDateString()])
            ->assertCreated()->json('data.financial_snapshot');
        self::assertEqualsWithDelta(10000, (float) $close['sales'], 0.001);
        self::assertEqualsWithDelta(3000, (float) $close['hpp'], 0.001);
        self::assertSame(1, $close['paid_orders']);
        self::assertSame(1, $close['items_sold']);
    }

    private function insertPaidFinanceOrder(string $orderNumber, int $sales, int $hpp, $paidAt): void
    {
        $orderId = (int) DB::table('orders')->insertGetId([
            'order_number' => $orderNumber, 'payment_status' => 'paid', 'order_status' => 'completed',
            'total_amount' => $sales, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId, 'menu_item_id' => 1, 'item_name_snapshot' => $orderNumber,
            'quantity' => 1, 'total_hpp_snapshot' => $hpp,
            'recipe_snapshot' => json_encode([['ingredient_id' => 1, 'cost_verified' => true]]),
        ]);
        DB::table('payments')->insert(['order_id' => $orderId, 'status' => 'paid', 'paid_at' => $paidAt, 'updated_at' => now()]);
    }

    private function cashier(): User
    {
        $cashier = $this->user('cashier', 'cashier@example.test');
        Sanctum::actingAs($cashier);
        return $cashier;
    }

    private function user(string $role, string $email): User
    {
        return User::query()->create([
            'name' => 'Kasir Pengujian',
            'email' => $email,
            'password_hash' => 'unused-test-password',
            'role' => $role,
        ]);
    }

    private function ingredient(float $stock, float $cost, bool $costVerified, bool $active = true): int
    {
        return (int) DB::table('ingredients')->insertGetId([
            'name' => 'Bahan ' . (DB::table('ingredients')->count() + 1),
            'unit' => 'gram',
            'ingredient_type' => 'raw_material',
            'current_stock' => $stock,
            'unit_cost' => $cost,
            'is_active' => $active,
            'cost_verified_at' => $costVerified ? now() : null,
            'stock_verified_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function menuWithRecipe(int $ingredientId, float $quantityPerServing): int
    {
        $menuId = (int) DB::table('menu_items')->insertGetId([
            'name' => 'Menu Uji',
            'recipe_status' => 'validated',
        ]);
        DB::table('menu_recipe_ingredients')->insert([
            'menu_item_id' => $menuId,
            'ingredient_id' => $ingredientId,
            'quantity_per_serving' => $quantityPerServing,
        ]);
        return $menuId;
    }

    private function pendingOrder(int $quantity, int $menuId = 1): void
    {
        DB::table('orders')->insert([
            'order_number' => 'ORD-TEST',
            'payment_status' => 'pending',
            'order_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => 1,
            'menu_item_id' => $menuId,
            'item_name_snapshot' => 'Menu Uji',
            'quantity' => $quantity,
        ]);
        DB::table('payments')->insert([
            'order_id' => 1,
            'status' => 'pending',
            'updated_at' => now(),
        ]);
    }

    private function createIsolatedInventorySchema(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Inventory feature tests may only use the in-memory SQLite connection.');
        }

        Schema::dropIfExists('coin_transactions');
        Schema::dropIfExists('warehouse_stock_movements');
        Schema::dropIfExists('warehouse_items');
        Schema::dropIfExists('ingredient_stock_movements');
        Schema::dropIfExists('stock_purchase_details');
        Schema::dropIfExists('stock_purchases');
        Schema::dropIfExists('inventory_audit_logs');
        Schema::dropIfExists('stock_report_snapshot_details');
        Schema::dropIfExists('stock_report_snapshots');
        Schema::dropIfExists('stock_opname_details');
        Schema::dropIfExists('stock_opname_sessions');
        Schema::dropIfExists('ingredient_production_details');
        Schema::dropIfExists('ingredient_production_batches');
        Schema::dropIfExists('ingredient_preparation_recipe_lines');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('ingredient_categories');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('menu_recipe_ingredients');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('daily_closings');
        Schema::dropIfExists('inventory_locks');
        Schema::dropIfExists('staff_shifts');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->string('role');
            $table->unsignedInteger('coin_balance')->default(0);
            $table->timestamps();
        });
        Schema::create('staff_shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('shift_date');
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedInteger('discount_percent')->default(0);
            $table->text('temperature_options')->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('recipe_status')->default('pending');
            $table->unsignedBigInteger('recipe_validated_by')->nullable();
            $table->timestamp('recipe_validated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('purchase_unit', 20);
            $table->string('base_unit', 20);
            $table->decimal('conversion_to_base', 14, 3)->default(1);
            $table->decimal('package_size', 14, 3)->nullable();
            $table->decimal('current_stock', 14, 3)->default(0);
            $table->decimal('minimum_stock', 14, 3)->default(0);
            $table->decimal('critical_stock', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('warehouse_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_item_id');
            $table->unsignedBigInteger('ingredient_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('movement_type', 24);
            $table->decimal('entered_quantity', 14, 3);
            $table->string('entered_unit', 20);
            $table->decimal('quantity_change', 14, 3);
            $table->decimal('stock_before', 14, 3);
            $table->decimal('stock_after', 14, 3);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->dateTime('occurred_at');
            $table->timestamps();
        });
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('unit');
            $table->string('ingredient_type')->default('raw_material');
            $table->decimal('current_stock', 14, 3);
            $table->decimal('unit_cost', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->decimal('minimum_stock', 14, 3)->default(0);
            $table->decimal('critical_stock', 14, 3)->default(0);
            $table->string('supplier_name')->nullable();
            $table->string('cost_source')->default('unverified');
            $table->timestamp('last_stock_in_at')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('preparation_recipe_status')->default('pending');
            $table->unsignedBigInteger('preparation_recipe_validated_by')->nullable();
            $table->timestamp('preparation_recipe_validated_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('cost_verified_at')->nullable();
            $table->timestamp('stock_verified_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('menu_recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('menu_item_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->decimal('quantity_per_serving', 14, 3);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('ingredient_preparation_recipe_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('semi_finished_ingredient_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->decimal('quantity_per_unit', 14, 3);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('ingredient_production_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number')->unique();
            $table->unsignedBigInteger('semi_finished_ingredient_id');
            $table->decimal('quantity_produced', 14, 3);
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('total_cost', 15, 2);
            $table->unsignedBigInteger('produced_by')->nullable();
            $table->string('note');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('ingredient_production_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_batch_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->decimal('quantity_used', 14, 3);
            $table->decimal('unit_cost_snapshot', 14, 2);
            $table->decimal('line_total', 15, 2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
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
            $table->string('payment_status');
            $table->string('order_status');
            $table->decimal('total_amount', 15, 2)->default(0);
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
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('provider')->nullable();
            $table->string('method')->nullable();
            $table->unsignedBigInteger('transfer_destination_id')->nullable();
            $table->string('provider_reference')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status');
            $table->timestamp('paid_at')->nullable();
            $table->text('provider_payload')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('ingredient_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ingredient_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('stock_opname_id')->nullable();
            $table->unsignedBigInteger('production_batch_id')->nullable();
            $table->string('movement_type');
            $table->decimal('quantity_change', 14, 3);
            $table->decimal('stock_before', 14, 3);
            $table->decimal('stock_after', 14, 3);
            $table->decimal('unit_cost', 14, 2);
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
            $table->string('inventory_status');
            $table->longText('financial_snapshot');
            $table->longText('inventory_snapshot');
            $table->unsignedBigInteger('closed_by');
            $table->timestamp('closed_at');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->decimal('amount', 15, 2);
            $table->string('category')->default('other');
            $table->date('expense_date')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('ingredient_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('area');
            $table->unsignedInteger('sort_order')->default(0);
        });
        Schema::create('stock_report_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('report_number')->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->timestamp('snapshot_at');
            $table->string('area')->nullable();
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->unsignedInteger('item_count')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('stock_report_snapshot_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->unsignedBigInteger('ingredient_id')->nullable();
            $table->string('ingredient_name_snapshot');
            $table->string('ingredient_type_snapshot');
            $table->string('area_snapshot')->nullable();
            $table->string('unit_snapshot');
            $table->decimal('system_stock', 14, 3);
            $table->decimal('stock_in', 14, 3);
            $table->decimal('consumed', 14, 3);
            $table->decimal('unit_cost_snapshot', 14, 2);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('stock_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number')->unique();
            $table->string('supplier_name')->nullable();
            $table->string('invoice_number')->nullable();
            $table->timestamp('purchased_at');
            $table->unsignedBigInteger('received_by')->nullable();
            $table->decimal('total_cost', 15, 2);
            $table->string('note');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('stock_purchase_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->decimal('quantity_received', 14, 3);
            $table->string('unit');
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('line_total', 15, 2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('stock_opname_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('opname_number')->unique();
            $table->string('status');
            $table->unsignedBigInteger('performed_by');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->string('reject_note')->nullable();
            $table->decimal('total_variance_value', 15, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('stock_opname_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('ingredient_id');
            $table->string('ingredient_name_snapshot');
            $table->string('unit_snapshot');
            $table->decimal('system_stock', 14, 3);
            $table->decimal('physical_stock', 14, 3)->nullable();
            $table->decimal('difference', 14, 3)->nullable();
            $table->decimal('unit_cost_snapshot', 14, 2);
            $table->decimal('variance_value', 15, 2)->nullable();
            $table->string('reason_code')->nullable();
            $table->string('note')->nullable();
            $table->unsignedBigInteger('counted_by')->nullable();
            $table->timestamp('counted_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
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
    }
}
