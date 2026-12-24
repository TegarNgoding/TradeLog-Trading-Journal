<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trade_attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('trade_attachments', 'mime_type')) {
                $table->string('mime_type', 100)->nullable()->after('caption');
            }
            if (! Schema::hasColumn('trade_attachments', 'file_data')) {
                $table->text('file_data')->nullable()->after('mime_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('trade_attachments', function (Blueprint $table) {
            foreach (['file_data', 'mime_type'] as $column) {
                if (Schema::hasColumn('trade_attachments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};