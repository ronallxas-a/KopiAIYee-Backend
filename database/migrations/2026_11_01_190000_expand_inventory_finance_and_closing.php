<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ingredient_categories')) {
            Schema::create('ingredient_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('area', 30)->default('bar');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        foreach ([['Bar', 'bar', 1], ['Dapur', 'kitchen', 2], ['Packaging', 'packaging', 3]] as [$name, $area, $sort]) {
            DB::table('ingredient_categories')->updateOrInsert(
                ['name' => $name],
                ['area' => $area, 'sort_order' => $sort, 'is_active' => 1, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        if (Schema::hasTable('ingredients')) {
            Schema::table('ingredients', function (Blueprint $table) {
                if (!Schema::hasColumn('ingredients', 'category_id')) {
                    $table->foreignId('category_id')->nullable()->constrained('ingredient_categories')->nullOnDelete();
                }
                if (!Schema::hasColumn('ingredients', 'critical_stock')) $table->decimal('critical_stock', 14, 3)->default(0);
                if (!Schema::hasColumn('ingredients', 'supplier_name')) $table->string('supplier_name', 160)->nullable();
                if (!Schema::hasColumn('ingredients', 'last_stock_in_at')) $table->timestamp('last_stock_in_at')->nullable();
                if (!Schema::hasColumn('ingredients', 'stock_verified_at')) $table->timestamp('stock_verified_at')->nullable();
                if (!Schema::hasColumn('ingredients', 'cost_verified_at')) $table->timestamp('cost_verified_at')->nullable();
                if (!Schema::hasColumn('ingredients', 'cost_source')) $table->string('cost_source', 30)->default('unverified');
            });
        }

        if (Schema::hasTable('menu_items')) {
            Schema::table('menu_items', function (Blueprint $table) {
                if (!Schema::hasColumn('menu_items', 'recipe_status')) $table->string('recipe_status', 30)->default('pending');
                if (!Schema::hasColumn('menu_items', 'recipe_note')) $table->text('recipe_note')->nullable();
                if (!Schema::hasColumn('menu_items', 'recipe_validated_by')) {
                    $table->foreignId('recipe_validated_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('menu_items', 'recipe_validated_at')) $table->timestamp('recipe_validated_at')->nullable();
                if (!collect(Schema::getIndexes('menu_items'))->contains(fn ($index) => $index['name'] === 'menu_items_recipe_status_idx')) {
                    $table->index('recipe_status', 'menu_items_recipe_status_idx');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'stock_deducted_at')) $table->timestamp('stock_deducted_at')->nullable();
                if (!Schema::hasColumn('orders', 'stock_reversed_at')) $table->timestamp('stock_reversed_at')->nullable();
                if (!Schema::hasColumn('orders', 'processed_at')) $table->timestamp('processed_at')->nullable();
            });
            if (Schema::hasTable('stock_movements') || Schema::hasTable('ingredient_stock_movements')) {
                DB::table('orders')->whereNull('stock_deducted_at')->where(function ($query) {
                $hasCondition = false;
                if (Schema::hasTable('stock_movements')) {
                    $query->whereExists(function ($movement) {
                    $movement->selectRaw('1')->from('stock_movements')
                        ->whereColumn('stock_movements.order_id', 'orders.id')->where('stock_movements.movement_type', 'sale');
                    });
                    $hasCondition = true;
                }
                if (Schema::hasTable('ingredient_stock_movements')) {
                    $method = $hasCondition ? 'orWhereExists' : 'whereExists';
                    $query->{$method}(function ($movement) {
                    $movement->selectRaw('1')->from('ingredient_stock_movements')
                        ->whereColumn('ingredient_stock_movements.order_id', 'orders.id')->where('ingredient_stock_movements.movement_type', 'sale');
                    });
                }
                })->update(['stock_deducted_at' => DB::raw('created_at')]);
            }
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'unit_hpp_snapshot')) $table->decimal('unit_hpp_snapshot', 14, 2)->nullable();
                if (!Schema::hasColumn('order_items', 'total_hpp_snapshot')) $table->decimal('total_hpp_snapshot', 14, 2)->nullable();
                if (!Schema::hasColumn('order_items', 'recipe_snapshot')) $table->longText('recipe_snapshot')->nullable();
            });
        }

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (!Schema::hasColumn('expenses', 'category')) $table->string('category', 40)->default('other');
                if (!Schema::hasColumn('expenses', 'expense_date')) $table->date('expense_date')->nullable();
                if (!Schema::hasColumn('expenses', 'receipt_path')) $table->string('receipt_path', 500)->nullable();
                if (!collect(Schema::getIndexes('expenses'))->contains(fn ($index) => $index['name'] === 'expenses_date_category_idx')) {
                    $table->index(['expense_date', 'category'], 'expenses_date_category_idx');
                }
            });
            DB::table('expenses')->whereNull('expense_date')->update(['expense_date' => DB::raw('DATE(created_at)')]);
        }

        if (!Schema::hasTable('shopping_list_items')) {
            Schema::create('shopping_list_items', function (Blueprint $table) {
                $table->id();
                $table->string('item_name', 160);
                $table->decimal('quantity', 14, 3);
                $table->string('unit', 40);
                $table->date('planned_date')->nullable();
                $table->decimal('estimated_cost', 15, 2)->nullable();
                $table->string('note', 1000)->nullable();
                $table->string('status', 20)->default('planned');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('purchased_at')->nullable();
                $table->timestamps();
                $table->index(['planned_date', 'status'], 'shopping_items_date_status_idx');
            });
        }

        if (!Schema::hasTable('stock_purchases')) {
            Schema::create('stock_purchases', function (Blueprint $table) {
                $table->id();
                $table->string('purchase_number', 50)->unique();
                $table->string('supplier_name', 160)->nullable();
                $table->string('invoice_number', 100)->nullable();
                $table->dateTime('purchased_at');
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->string('note', 1000)->nullable();
                $table->timestamps();
                $table->index('purchased_at');
            });
        }

        if (!Schema::hasTable('stock_purchase_details')) {
            Schema::create('stock_purchase_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_id')->constrained('stock_purchases')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
                $table->decimal('quantity_received', 14, 3);
                $table->string('unit', 30);
                $table->decimal('unit_cost', 14, 2)->default(0);
                $table->decimal('line_total', 15, 2)->default(0);
                $table->timestamps();
                $table->index(['ingredient_id', 'created_at'], 'purchase_details_ingredient_date_idx');
            });
        }

        if (!Schema::hasTable('stock_report_snapshots')) {
            Schema::create('stock_report_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('report_number', 50)->unique();
                $table->date('period_start');
                $table->date('period_end');
                $table->dateTime('snapshot_at');
                $table->string('area', 30)->nullable();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('item_count')->default(0);
                $table->timestamps();
                $table->index(['period_start', 'period_end']);
            });
        }

        if (!Schema::hasTable('stock_report_snapshot_details')) {
            Schema::create('stock_report_snapshot_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('snapshot_id')->constrained('stock_report_snapshots')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->nullable()->constrained('ingredients')->nullOnDelete();
                $table->string('ingredient_name_snapshot', 160);
                $table->string('area_snapshot', 30)->nullable();
                $table->string('unit_snapshot', 30);
                $table->decimal('system_stock', 14, 3);
                $table->decimal('stock_in', 14, 3)->default(0);
                $table->decimal('consumed', 14, 3)->default(0);
                $table->decimal('physical_stock', 14, 3)->nullable();
                $table->decimal('difference', 14, 3)->nullable();
                $table->decimal('unit_cost_snapshot', 14, 2)->default(0);
                $table->string('note', 1000)->nullable();
                $table->timestamps();
                $table->index(['snapshot_id', 'ingredient_name_snapshot'], 'snapshot_details_report_name_idx');
            });
        }

        if (!Schema::hasTable('daily_closings')) {
            Schema::create('daily_closings', function (Blueprint $table) {
                $table->id();
                $table->date('business_date')->unique();
                $table->string('financial_status', 20)->default('open');
                $table->string('inventory_status', 30)->default('not_started');
                $table->longText('financial_snapshot')->nullable();
                $table->longText('inventory_snapshot')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('closed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('inventory_audit_logs')) {
            Schema::create('inventory_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 60);
                $table->string('entity_type', 60);
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->longText('before_snapshot')->nullable();
                $table->longText('after_snapshot')->nullable();
                $table->string('note', 1000)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['entity_type', 'entity_id'], 'inventory_audit_entity_idx');
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_audit_logs');
        Schema::dropIfExists('daily_closings');
        Schema::dropIfExists('stock_report_snapshot_details');
        Schema::dropIfExists('stock_report_snapshots');
        Schema::dropIfExists('stock_purchase_details');
        Schema::dropIfExists('stock_purchases');

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'expense_date')) $table->dropIndex('expenses_date_category_idx');
                foreach (['receipt_path', 'expense_date', 'category'] as $column) {
                    if (Schema::hasColumn('expenses', $column)) $table->dropColumn($column);
                }
            });
        }
        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                foreach (['unit_hpp_snapshot', 'total_hpp_snapshot', 'recipe_snapshot'] as $column) {
                    if (Schema::hasColumn('order_items', $column)) $table->dropColumn($column);
                }
            });
        }
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['stock_deducted_at', 'stock_reversed_at', 'processed_at'] as $column) {
                    if (Schema::hasColumn('orders', $column)) $table->dropColumn($column);
                }
            });
        }
        if (Schema::hasTable('menu_items')) {
            Schema::table('menu_items', function (Blueprint $table) {
                if (Schema::hasColumn('menu_items', 'recipe_status')) $table->dropIndex('menu_items_recipe_status_idx');
                if (Schema::hasColumn('menu_items', 'recipe_validated_by')) $table->dropConstrainedForeignId('recipe_validated_by');
                foreach (['recipe_validated_at', 'recipe_note', 'recipe_status'] as $column) {
                    if (Schema::hasColumn('menu_items', $column)) $table->dropColumn($column);
                }
            });
        }
        if (Schema::hasTable('ingredients')) {
            Schema::table('ingredients', function (Blueprint $table) {
                if (Schema::hasColumn('ingredients', 'category_id')) $table->dropConstrainedForeignId('category_id');
                foreach (['critical_stock', 'supplier_name', 'last_stock_in_at', 'stock_verified_at', 'cost_verified_at', 'cost_source'] as $column) {
                    if (Schema::hasColumn('ingredients', $column)) $table->dropColumn($column);
                }
            });
        }
        Schema::dropIfExists('ingredient_categories');
    }
};
