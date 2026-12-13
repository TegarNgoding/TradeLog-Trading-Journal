<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trade_screenshots')) {
            Schema::create('trade_screenshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
                $table->string('file_path');
                $table->string('caption')->nullable();
                $table->timestamps();

                $table->index('trade_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_screenshots');
    }
};
