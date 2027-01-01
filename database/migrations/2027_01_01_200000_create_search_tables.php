<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A site's read-only connection to Google Search Console.
        Schema::create('search_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('google_email')->default('');
            $table->text('refresh_token'); // encrypted
            $table->string('property')->nullable(); // as Google writes it: "sc-domain:eksempel.no" or "https://eksempel.no/"
            $table->date('oldest_day')->nullable(); // how far back the history has been fetched
            $table->timestamp('fetched_at')->nullable();
            $table->timestamp('lost_access_at')->nullable();
            $table->timestamps();
        });

        // One row per search term and day. The row with an empty term is the total for the day, which also
        // has the searches Google does not name.
        Schema::create('search_terms', function (Blueprint $table) {
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->string('term')->collation('utf8mb4_bin')->default('');
            $table->unsignedInteger('clicks');
            $table->unsignedInteger('impressions');
            $table->double('position');
            $table->primary(['site_id', 'day', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_terms');
        Schema::dropIfExists('search_connections');
    }
};
