<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'coin_balance')) {
                    $table->unsignedInteger('coin_balance')->default(0);
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'order_channel')) {
                    $table->string('order_channel', 20)->default('app');
                }
                if (!Schema::hasColumn('orders', 'coins_earned')) {
                    $table->unsignedInteger('coins_earned')->default(0);
                }
                if (!Schema::hasColumn('orders', 'coins_spent')) {
                    $table->unsignedInteger('coins_spent')->default(0);
                }
                if (!Schema::hasColumn('orders', 'coin_discount_amount')) {
                    $table->decimal('coin_discount_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'coin_reward_type')) {
                    $table->string('coin_reward_type', 30)->nullable();
                }
                if (!Schema::hasColumn('orders', 'coin_reward_summary')) {
                    $table->string('coin_reward_summary', 255)->nullable();
                }
                if (!Schema::hasColumn('orders', 'coins_awarded_at')) {
                    $table->timestamp('coins_awarded_at')->nullable();
                }
                if (!Schema::hasColumn('orders', 'coins_refunded_at')) {
                    $table->timestamp('coins_refunded_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'is_free_reward')) {
                    $table->boolean('is_free_reward')->default(false);
                }
            });
        }

        if (!Schema::hasTable('coin_transactions')) {
            Schema::create('coin_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->string('type', 30);
                $table->integer('coins');
                $table->unsignedInteger('balance_after');
                $table->string('description', 255);
                $table->timestamp('created_at')->nullable();
                $table->index(['user_id', 'created_at'], 'coin_transactions_user_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_transactions');

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'is_free_reward')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('is_free_reward');
            });
        }

        if (Schema::hasTable('orders')) {
            $cols = array_values(array_filter([
                'order_channel',
                'coins_earned',
                'coins_spent',
                'coin_discount_amount',
                'coin_reward_type',
                'coin_reward_summary',
                'coins_awarded_at',
                'coins_refunded_at',
            ], fn (string $c) => Schema::hasColumn('orders', $c)));
            if ($cols !== []) {
                Schema::table('orders', function (Blueprint $table) use ($cols) {
                    $table->dropColumn($cols);
                });
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'coin_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('coin_balance');
            });
        }
    }
};
