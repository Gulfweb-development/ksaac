<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fields the old ksaac.org admin held that the new schema lacked (see `import:live ksaac --only=admin,...`):
 * publication page count / sort / private flag, project categories, read counters, and the legacy library catalogue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->unsignedSmallInteger('pages')->nullable()->after('year');
            $table->boolean('requires_login')->default(false)->after('is_published');
            $table->unsignedInteger('sort')->default(0)->after('requires_login');
            $table->unsignedInteger('views')->default(0)->after('sort');
        });

        Schema::create('project_categories', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('project_category_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->unsignedInteger('sort')->default(0)->after('is_published');
            $table->unsignedInteger('views')->default(0)->after('sort');
        });

        Schema::create('library_publishers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('library_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_publisher_id')->nullable()->constrained()->nullOnDelete();
            $table->json('title');
            $table->json('author')->nullable();
            $table->json('subject')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('isbn', 32)->nullable();
            $table->string('catalogue_number', 64)->nullable();
            // Position in the old admin list (it shows no ids); the import's match key.
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_items');
        Schema::dropIfExists('library_publishers');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_category_id');
            $table->dropColumn(['sort', 'views']);
        });

        Schema::dropIfExists('project_categories');

        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn(['pages', 'requires_login', 'sort', 'views']);
        });
    }
};
