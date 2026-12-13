<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('risk_rules')) {
            Schema::table('risk_rules', function (Blueprint $table) {
                if (! Schema::hasColumn('risk_rules', 'max_risk_per_trade_pct')) {
                    $table->decimal('max_risk_per_trade_pct', 6, 2)->nullable();
                }
                if (! Schema::hasColumn('risk_rules', 'max_daily_loss_pct')) {
                    $table->decimal('max_daily_loss_pct', 6, 2)->nullable();
                }
                if (! Schema::hasColumn('risk_rules', 'max_trades_per_day')) {
                    $table->unsignedInteger('max_trades_per_day')->nullable();
                }
                if (! Schema::hasColumn('risk_rules', 'monthly_profit_target')) {
                    $table->decimal('monthly_profit_target', 14, 2)->nullable();
                }
                if (! Schema::hasColumn('risk_rules', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
            });
        }

        if (Schema::hasTable('daily_journals')) {
            Schema::table('daily_journals', function (Blueprint $table) {
                if (! Schema::hasColumn('daily_journals', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('daily_journals', 'account_id')) {
                    $table->foreignId('account_id')->nullable()->constrained('trading_accounts')->nullOnDelete();
                }
                if (! Schema::hasColumn('daily_journals', 'journal_date')) {
                    $table->date('journal_date')->nullable();
                }
                if (! Schema::hasColumn('daily_journals', 'market_bias')) {
                    $table->string('market_bias', 30)->nullable();
                }
                if (! Schema::hasColumn('daily_journals', 'pre_market_plan')) {
                    $table->text('pre_market_plan')->nullable();
                }
                if (! Schema::hasColumn('daily_journals', 'post_market_review')) {
                    $table->text('post_market_review')->nullable();
                }
                if (! Schema::hasColumn('daily_journals', 'lessons_learned')) {
                    $table->text('lessons_learned')->nullable();
                }
                if (! Schema::hasColumn('daily_journals', 'mood_score')) {
                    $table->unsignedTinyInteger('mood_score')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Pertahankan struktur kolom
    }
};