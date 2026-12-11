<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('warehouse_items')) {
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
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['is_active', 'name'], 'warehouse_items_active_name_idx');
            });
        }

        if (!Schema::hasTable('warehouse_stock_movements')) {
            Schema::create('warehouse_stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('warehouse_item_id')->constrained('warehouse_items')->restrictOnDelete();
                $table->foreignId('ingredient_id')->nullable()->constrained('ingredients')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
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
                $table->index(['warehouse_item_id', 'occurred_at'], 'warehouse_movements_item_date_idx');
            });
        }

        if (Schema::hasTable('ingredients') && !Schema::hasColumn('ingredients', 'warehouse_item_id')) {
            Schema::table('ingredients', function (Blueprint $table) {
                $table->foreignId('warehouse_item_id')->nullable()->unique()->constrained('warehouse_items')->nullOnDelete();
            });
        }

        if (Schema::hasTable('ingredients') && Schema::hasColumn('ingredients', 'warehouse_item_id')) {
            DB::table('ingredients')->where('ingredient_type', 'raw_material')->whereNull('warehouse_item_id')->orderBy('id')->chunkById(100, function ($ingredients) {
                foreach ($ingredients as $ingredient) {
                    $stock = (float) $ingredient->current_stock;
                    $now = now('Asia/Jakarta');
                    $warehouseId = DB::table('warehouse_items')->insertGetId([
                        'name' => $ingredient->name, 'purchase_unit' => $ingredient->unit, 'base_unit' => $ingredient->unit,
                        'conversion_to_base' => 1, 'current_stock' => $stock,
                        'minimum_stock' => (float) $ingredient->minimum_stock,
                        'critical_stock' => (float) ($ingredient->critical_stock ?? 0),
                        'unit_cost' => (float) $ingredient->unit_cost, 'is_active' => (int) $ingredient->is_active,
                        'created_by' => $ingredient->created_by, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('ingredients')->where('id', $ingredient->id)->update([
                        'warehouse_item_id' => $warehouseId, 'current_stock' => 0, 'updated_at' => $now,
                    ]);
                    if ($stock > 0) {
                        DB::table('warehouse_stock_movements')->insert([
                            'warehouse_item_id' => $warehouseId, 'user_id' => $ingredient->created_by, 'movement_type' => 'opening',
                            'entered_quantity' => $stock, 'entered_unit' => $ingredient->unit, 'quantity_change' => $stock,
                            'stock_before' => 0, 'stock_after' => $stock, 'unit_cost' => (float) $ingredient->unit_cost,
                            'total_cost' => round($stock * (float) $ingredient->unit_cost, 2), 'occurred_at' => $now,
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ingredients') && Schema::hasColumn('ingredients', 'warehouse_item_id')) {
            DB::table('ingredients')->leftJoin('warehouse_items', 'warehouse_items.id', '=', 'ingredients.warehouse_item_id')
                ->whereNotNull('ingredients.warehouse_item_id')->select('ingredients.id', 'ingredients.current_stock', 'warehouse_items.current_stock as warehouse_stock')
                ->orderBy('ingredients.id')->chunkById(100, function ($rows) {
                    foreach ($rows as $row) {
                        DB::table('ingredients')->where('id', $row->id)->update([
                            'current_stock' => (float) $row->current_stock + (float) ($row->warehouse_stock ?? 0),
                        ]);
                    }
                }, 'ingredients.id');
            Schema::table('ingredients', function (Blueprint $table) {
                $table->dropForeign(['warehouse_item_id']);
                $table->dropUnique(['warehouse_item_id']);
                $table->dropColumn('warehouse_item_id');
            });
        }
        Schema::dropIfExists('warehouse_stock_movements');
        Schema::dropIfExists('warehouse_items');
    }
};
