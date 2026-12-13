<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->index(['account_id', 'status', 'close_time'], 'idx_trades_acc_status_close');
            $table->index(['account_id', 'normalized_symbol'], 'idx_trades_acc_norm_symbol');
        });

        Schema::table('trade_notes', function (Blueprint $table) {
            $table->index(['trade_id', 'is_complete'], 'idx_trade_notes_complete');
        });

        Schema::table('balance_transactions', function (Blueprint $table) {
            $table->index(['account_id', 'occurred_at'], 'idx_bal_tx_acc_occurred');
        });

        Schema::table('daily_journals', function (Blueprint $table) {
            $table->index(['user_id', 'journal_date'], 'idx_daily_journals_user_date');
        });
    }

    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->dropIndex('idx_trades_acc_status_close');
            $table->dropIndex('idx_trades_acc_norm_symbol');
        });

        Schema::table('trade_notes', function (Blueprint $table) {
            $table->dropIndex('idx_trade_notes_complete');
        });

        Schema::table('balance_transactions', function (Blueprint $table) {
            $table->dropIndex('idx_bal_tx_acc_occurred');
        });

        Schema::table('daily_journals', function (Blueprint $table) {
            $table->dropIndex('idx_daily_journals_user_date');
        });
    }
};