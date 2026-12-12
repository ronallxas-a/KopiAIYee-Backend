<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('work_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->index(['user_id', 'started_at']);
        });
        Schema::create('staff_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('order_id')->constrained('orders');
            $table->string('action', 24);
            $table->dateTime('occurred_at');
            $table->unique(['order_id', 'action']);
            $table->index(['user_id', 'occurred_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('staff_order_events');
        Schema::dropIfExists('work_sessions');
    }
};
