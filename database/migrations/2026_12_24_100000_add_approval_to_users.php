<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Null = registered on the JAC site and waiting for an editor to approve the account.
            $table->timestamp('approved_at')->nullable()->after('email_verified_at');
            // Language the researcher registered in; admin emails to them use it.
            $table->string('locale', 2)->nullable()->after('country');
        });

        // Accounts that exist already (imported researchers, subscribers) stay usable.
        DB::table('users')->update(['approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['approved_at', 'locale']));
    }
};
