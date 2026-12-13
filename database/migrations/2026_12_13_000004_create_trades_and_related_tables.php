<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('trading_accounts')->cascadeOnDelete();
            $table->unsignedInteger('trade_no')->nullable();
            $table->string('external_position_id')->nullable();
            $table->string('symbol', 30);
            $table->string('normalized_symbol', 30)->nullable();
            $table->string('direction', 10); // buy, sell
            $table->timestamp('open_time');
            $table->timestamp('close_time')->nullable();
            $table->decimal('entry_price', 18, 5);
            $table->decimal('exit_price', 18, 5)->nullable();
            $table->decimal('tp', 18, 5)->nullable();
            $table->decimal('sl', 18, 5)->nullable();
            $table->decimal('initial_sl', 18, 5)->nullable();
            $table->decimal('lot', 18, 5);
            $table->decimal('risk_amount', 18, 5)->nullable();
            $table->decimal('risk_percent', 18, 5)->nullable();
            $table->decimal('commission', 18, 5)->default(0);
            $table->decimal('swap', 18, 5)->default(0);
            $table->decimal('pnl_net', 18, 5)->nullable();
            $table->string('result', 15)->nullable(); // win, loss, breakeven
            $table->decimal('r_multiple', 18, 5)->nullable();
            $table->decimal('balance_after', 18, 5)->nullable();
            $table->string('source', 15)->default('sync'); // sync, import, manual
            $table->string('status', 15)->default('closed'); // open, closed
            $table->jsonb('raw_broker_data')->nullable();
            $table->timestamps();

            // Index penting sesuai Bagian 8 PRD & Idempotensi
            $table->unique(['account_id', 'external_position_id'], 'trades_account_external_pos_unique');
            $table->index(['account_id', 'close_time'], 'trades_account_close_time_idx');
            $table->index(['account_id', 'symbol'], 'trades_account_symbol_idx');
        });

        Schema::create('trade_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_id')->unique()->constrained('trades')->cascadeOnDelete();
            $table->string('psychology', 30)->nullable(); // calm, fomo, fear, greed, revenge, bored, hesitant, confident
            $table->unsignedTinyInteger('psychology_score')->nullable(); // 1-5
            $table->text('entry_reason')->nullable();
            $table->text('reflection')->nullable();
            $table->foreignId('strategy_id')->nullable()->constrained('strategies')->nullOnDelete();
            $table->boolean('is_complete')->default(false);
            $table->timestamps();

            $table->index('is_complete');
        });

        Schema::create('trade_tag', function (Blueprint $table) {
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['trade_id', 'tag_id']);
        });

        Schema::create('trade_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->string('path');
            $table->string('caption')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_attachments');
        Schema::dropIfExists('trade_tag');
        Schema::dropIfExists('trade_notes');
        Schema::dropIfExists('trades');
    }
};