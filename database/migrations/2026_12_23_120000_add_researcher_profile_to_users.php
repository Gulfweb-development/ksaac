<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Researcher details asked on jac-kw.org registration / paper submission. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('academic_title', 120)->nullable()->after('mobile');
            $table->string('affiliation')->nullable()->after('academic_title');
            $table->string('country', 120)->nullable()->after('affiliation');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['academic_title', 'affiliation', 'country']));
    }
};
