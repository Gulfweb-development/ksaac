<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One SEO row per content record (any model). Polymorphic so content tables stay untouched
        // and the dashboard can query scores across every content type in one place.
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->morphs('seoable');
            $table->json('title')->nullable();
            $table->json('description')->nullable();
            $table->json('focus_keyword')->nullable();
            $table->string('image')->nullable(); // share (OG) image path on the public disk
            $table->json('image_alt')->nullable();
            $table->string('slug')->nullable(); // only for models without their own slug column
            $table->string('canonical_url')->nullable();
            $table->boolean('noindex')->default(false);
            $table->boolean('nofollow')->default(false);
            $table->string('schema_type', 40)->nullable();
            $table->unsignedTinyInteger('score')->nullable()->index();
            $table->timestamps();
            $table->unique(['seoable_type', 'seoable_id']);
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('site', 10)->nullable(); // null = both websites
            $table->string('from_path');
            $table->string('to_url');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
            $table->index(['from_path', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('seo_meta');
    }
};
