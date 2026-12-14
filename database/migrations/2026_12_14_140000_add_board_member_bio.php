<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Board page (`/board`): one-line summary and biography points per member. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->json('summary')->nullable()->after('position');
            $table->json('bio')->nullable()->after('summary');
        });
    }

    public function down(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->dropColumn(['summary', 'bio']);
        });
    }
};
