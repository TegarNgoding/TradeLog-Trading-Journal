<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trading_accounts', function (Blueprint $table) {
            if (! Schema::hasColumn('trading_accounts', 'sync_interval_minutes')) {
                $table->unsignedSmallInteger('sync_interval_minutes')->default(5)->after('is_sync_enabled');
            }
        });

        Schema::table('balance_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('balance_transactions', 'external_ref')) {
                $table->string('external_ref', 120)->nullable()->after('note');
                $table->index(['account_id', 'external_ref']);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'notify_email_new_trade')) {
                $table->boolean('notify_email_new_trade')->default(true)->after('theme');
            }
            if (! Schema::hasColumn('users', 'notify_telegram_new_trade')) {
                $table->boolean('notify_telegram_new_trade')->default(false)->after('notify_email_new_trade');
            }
            if (! Schema::hasColumn('users', 'telegram_chat_id')) {
                $table->string('telegram_chat_id', 64)->nullable()->after('notify_telegram_new_trade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('trading_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('trading_accounts', 'sync_interval_minutes')) {
                $table->dropColumn('sync_interval_minutes');
            }
        });

        Schema::table('balance_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('balance_transactions', 'external_ref')) {
                $table->dropColumn('external_ref');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['notify_email_new_trade', 'notify_telegram_new_trade', 'telegram_chat_id'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};