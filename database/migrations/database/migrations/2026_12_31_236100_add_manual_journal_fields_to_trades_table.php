<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            if (! Schema::hasColumn('trades', 'tp_price')) {
                $table->decimal('tp_price', 15, 5)->nullable()->after('entry_price');
            }
            if (! Schema::hasColumn('trades', 'sl_price')) {
                $table->decimal('sl_price', 15, 5)->nullable()->after('tp_price');
            }
            if (! Schema::hasColumn('trades', 'risk_amount')) {
                $table->decimal('risk_amount', 15, 2)->nullable()->after('lot');
            }
            if (! Schema::hasColumn('trades', 'rr_ratio')) {
                $table->decimal('rr_ratio', 10, 2)->nullable()->after('risk_amount');
            }
            if (! Schema::hasColumn('trades', 'psychology_tag')) {
                $table->string('psychology_tag', 100)->nullable()->after('pnl_net');
            }
            if (! Schema::hasColumn('trades', 'entry_reason')) {
                $table->text('entry_reason')->nullable()->after('psychology_tag');
            }
            if (! Schema::hasColumn('trades', 'reflection_notes')) {
                $table->text('reflection_notes')->nullable()->after('entry_reason');
            }
            if (! Schema::hasColumn('trades', 'period_label')) {
                $table->string('period_label', 40)->nullable()->after('reflection_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            foreach ([
                'tp_price',
                'sl_price',
                'risk_amount',
                'rr_ratio',
                'psychology_tag',
                'entry_reason',
                'reflection_notes',
                'period_label',
            ] as $column) {
                if (Schema::hasColumn('trades', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};