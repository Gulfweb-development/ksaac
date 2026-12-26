<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fields the approved KSAAC homepage design needs (hero second button, news place, story slug, cover colours, menu icons). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hero_slides', function (Blueprint $table) {
            $table->json('highlight')->nullable()->after('title');
            $table->json('secondary_button_label')->nullable()->after('button_url');
            $table->string('secondary_button_url')->nullable()->after('secondary_button_label');
            $table->string('image_position', 40)->nullable()->after('secondary_button_url');
        });

        Schema::table('news', function (Blueprint $table) {
            $table->json('location')->nullable()->after('excerpt');
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->string('cover_color', 7)->nullable()->after('purchase_url');
        });

        Schema::table('kids_stories', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title');
            $table->string('cover_color', 7)->nullable()->after('description');
        });
        foreach (DB::table('kids_stories')->whereNull('slug')->pluck('id') as $id) {
            DB::table('kids_stories')->where('id', $id)->update(['slug' => "story-$id"]);
        }

        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('icon', 30)->nullable()->after('badge');
        });
    }

    public function down(): void
    {
        Schema::table('hero_slides', fn (Blueprint $table) => $table->dropColumn(['highlight', 'secondary_button_label', 'secondary_button_url', 'image_position']));
        Schema::table('news', fn (Blueprint $table) => $table->dropColumn('location'));
        Schema::table('publications', fn (Blueprint $table) => $table->dropColumn('cover_color'));
        Schema::table('kids_stories', fn (Blueprint $table) => $table->dropColumn(['slug', 'cover_color']));
        Schema::table('menu_items', fn (Blueprint $table) => $table->dropColumn('icon'));
    }
};
