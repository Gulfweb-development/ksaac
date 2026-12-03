<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per public page view. No raw IP: visitor is a daily-rotating hash.
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('site', 10);
            $table->string('path');
            $table->string('referrer_host')->nullable();
            $table->string('device', 10);
            $table->char('visitor', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['site', 'created_at']);
        });

        // One row per file download through /download/{uuid}.
        Schema::create('downloads', function (Blueprint $table) {
            $table->id();
            $table->string('site', 10);
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('file_name');
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('device', 10);
            $table->char('visitor', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['site', 'created_at']);
            $table->index('media_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('downloads');
        Schema::dropIfExists('page_views');
    }
};
