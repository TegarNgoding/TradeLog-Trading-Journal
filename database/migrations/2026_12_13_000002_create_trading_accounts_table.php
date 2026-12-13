<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trading_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('broker');
            $table->string('platform', 10)->default('MT5'); // MT4, MT5
            $table->string('login')->nullable();
            $table->string('server')->nullable();
            $table->string('currency', 10)->default('USD');
            $table->decimal('initial_balance', 18, 5)->default(0);
            $table->string('connection_method', 30)->default('metaapi'); // metaapi, ea_webhook, statement_import
            $table->text('credentials_encrypted')->nullable();
            $table->string('webhook_token', 64)->nullable()->unique();
            $table->boolean('is_sync_enabled')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('status', 20)->default('disconnected'); // connected, disconnected, error
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_accounts');
    }
};