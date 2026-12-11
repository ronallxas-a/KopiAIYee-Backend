<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ingredients')) {
            Schema::table('ingredients', function (Blueprint $table) {
                if (!Schema::hasColumn('ingredients', 'ingredient_type')) {
                    $table->string('ingredient_type', 30)->default('raw_material');
                }
                if (!Schema::hasColumn('ingredients', 'preparation_recipe_status')) {
                    $table->string('preparation_recipe_status', 30)->default('pending');
                }
                if (!Schema::hasColumn('ingredients', 'preparation_recipe_validated_by')) {
                    $table->foreignId('preparation_recipe_validated_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('ingredients', 'preparation_recipe_validated_at')) {
                    $table->timestamp('preparation_recipe_validated_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('ingredient_preparation_recipe_lines')) {
            Schema::create('ingredient_preparation_recipe_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('semi_finished_ingredient_id');
                $table->foreignId('ingredient_id');
                $table->decimal('quantity_per_unit', 14, 3);
                $table->timestamps();
                $table->unique(['semi_finished_ingredient_id', 'ingredient_id'], 'semi_recipe_output_component_uq');
                $table->index('ingredient_id', 'semi_recipe_component_idx');
            });
        }

        if (!Schema::hasTable('ingredient_production_batches')) {
            Schema::create('ingredient_production_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_number', 50)->unique();
                $table->foreignId('semi_finished_ingredient_id');
                $table->decimal('quantity_produced', 14, 3);
                $table->decimal('unit_cost', 14, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->foreignId('produced_by')->nullable();
                $table->string('note', 1000);
                $table->timestamps();
                $table->index(['semi_finished_ingredient_id', 'created_at'], 'production_output_date_idx');
            });
        }

        if (!Schema::hasTable('ingredient_production_details')) {
            Schema::create('ingredient_production_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('production_batch_id');
                $table->foreignId('ingredient_id');
                $table->decimal('quantity_used', 14, 3);
                $table->decimal('unit_cost_snapshot', 14, 2)->default(0);
                $table->decimal('line_total', 15, 2)->default(0);
                $table->timestamps();
                $table->index(['ingredient_id', 'created_at'], 'production_input_date_idx');
            });
        }

        $ensureForeignKey = function (string $tableName, string $column, string $targetTable, string $constraint, string $onDelete = 'restrict') {
            if (!Schema::hasTable($tableName)) return;
            $foreignKeys = collect(Schema::getForeignKeys($tableName));
            if ($foreignKeys->contains(fn ($foreignKey) => ($foreignKey['name'] ?? null) === $constraint)) return;
            Schema::table($tableName, function (Blueprint $table) use ($column, $targetTable, $constraint, $onDelete) {
                $foreign = $table->foreign($column, $constraint)->references('id')->on($targetTable);
                if ($onDelete === 'cascade') $foreign->cascadeOnDelete();
                elseif ($onDelete === 'set null') $foreign->nullOnDelete();
                else $foreign->restrictOnDelete();
            });
        };
        $ensureForeignKey('ingredient_preparation_recipe_lines', 'semi_finished_ingredient_id', 'ingredients', 'semi_recipe_output_fk');
        $ensureForeignKey('ingredient_preparation_recipe_lines', 'ingredient_id', 'ingredients', 'semi_recipe_component_fk');
        $ensureForeignKey('ingredient_production_batches', 'semi_finished_ingredient_id', 'ingredients', 'prod_batch_output_fk');
        $ensureForeignKey('ingredient_production_batches', 'produced_by', 'users', 'prod_batch_user_fk', 'set null');
        $ensureForeignKey('ingredient_production_details', 'production_batch_id', 'ingredient_production_batches', 'prod_detail_batch_fk', 'cascade');
        $ensureForeignKey('ingredient_production_details', 'ingredient_id', 'ingredients', 'prod_detail_component_fk');

        if (Schema::hasTable('ingredient_stock_movements') && !Schema::hasColumn('ingredient_stock_movements', 'production_batch_id')) {
            Schema::table('ingredient_stock_movements', function (Blueprint $table) {
                $table->foreignId('production_batch_id')->nullable();
            });
        }
        $ensureForeignKey('ingredient_stock_movements', 'production_batch_id', 'ingredient_production_batches', 'ism_production_batch_fk', 'set null');

        if (Schema::hasTable('stock_report_snapshot_details') && !Schema::hasColumn('stock_report_snapshot_details', 'ingredient_type_snapshot')) {
            Schema::table('stock_report_snapshot_details', function (Blueprint $table) {
                $table->string('ingredient_type_snapshot', 30)->default('raw_material');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ingredient_stock_movements') && Schema::hasColumn('ingredient_stock_movements', 'production_batch_id')) {
            Schema::table('ingredient_stock_movements', function (Blueprint $table) {
                $table->dropForeign('ism_production_batch_fk');
                $table->dropColumn('production_batch_id');
            });
        }
        if (Schema::hasTable('stock_report_snapshot_details') && Schema::hasColumn('stock_report_snapshot_details', 'ingredient_type_snapshot')) {
            Schema::table('stock_report_snapshot_details', function (Blueprint $table) {
                $table->dropColumn('ingredient_type_snapshot');
            });
        }
        Schema::dropIfExists('ingredient_production_details');
        Schema::dropIfExists('ingredient_production_batches');
        Schema::dropIfExists('ingredient_preparation_recipe_lines');
        if (Schema::hasTable('ingredients')) {
            Schema::table('ingredients', function (Blueprint $table) {
                if (Schema::hasColumn('ingredients', 'preparation_recipe_validated_by')) $table->dropConstrainedForeignId('preparation_recipe_validated_by');
                foreach (['preparation_recipe_validated_at', 'preparation_recipe_status', 'ingredient_type'] as $column) {
                    if (Schema::hasColumn('ingredients', $column)) $table->dropColumn($column);
                }
            });
        }
    }
};
