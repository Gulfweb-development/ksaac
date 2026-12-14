<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Book purchase requests from the public purchase form (receipt = private media), and an optional book price. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->nullable()->constrained()->nullOnDelete();
            // Title at the time of the request, so it still reads right if the book is renamed or deleted.
            $table->string('book_title');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('name');
            $table->string('phone', 40);
            $table->string('email');
            $table->string('address', 300);
            $table->text('message')->nullable();
            $table->string('locale', 2)->default('ar');
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->decimal('price', 8, 3)->nullable()->after('purchase_url');
        });
    }

    public function down(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn('price');
        });

        Schema::dropIfExists('purchase_requests');
    }
};
