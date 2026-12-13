<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('trading_accounts')->cascadeOnDelete();
            $table->string('type', 15); // deposit, withdrawal
            $table->decimal('amount', 18, 5);
            $table->timestamp('occurred_at');
            $table->text('note')->nullable();
            $table->string('source', 15)->default('manual'); // manual, sync
            $table->string('external_deal_id')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'occurred_at']);
        });

        Schema::create('risk_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained('trading_accounts')->cascadeOnDelete();
            $table->decimal('max_risk_percent', 18, 5)->nullable();
            $table->decimal('daily_loss_limit', 18, 5)->nullable();
            $table->unsignedInteger('max_trades_per_day')->nullable();
            $table->decimal('monthly_target', 18, 5)->nullable();
            $table->timestamps();
        });

        Schema::create('daily_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('trading_accounts')->cascadeOnDelete();
            $table->date('date');
            $table->text('pre_session')->nullable();
            $table->text('post_session')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'date']);
        });

        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('trading_accounts')->cascadeOnDelete();
            $table->string('file_path');
            $table->jsonb('mapping_json')->nullable();
            $table->string('status', 20)->default('pending'); // pending, processing, completed, failed
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_ok')->default(0);
            $table->unsignedInteger('rows_failed')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);
            $table->jsonb('error_report')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('trading_accounts')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->string('status', 20)->default('running'); // running, success, failed
            $table->unsignedInteger('trades_added')->default(0);
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'started_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entity', 60);
            $table->unsignedBigInteger('entity_id');
            $table->string('action', 40);
            $table->jsonb('old_value')->nullable();
            $table->jsonb('new_value')->nullable();
            $table->timestamps();

            $table->index(['entity', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('daily_journals');
        Schema::dropIfExists('risk_rules');
        Schema::dropIfExists('balance_transactions');
    }
};