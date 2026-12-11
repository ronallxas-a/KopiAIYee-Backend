
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('temperature', 10)->nullable();
            $table->string('cup_type', 20)->nullable();
            $table->decimal('cup_extra', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'temperature',
                'cup_type',
                'cup_extra',
            ]);
        });
    }
};
