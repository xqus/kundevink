<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Where a city is on the map. Says nothing about who has been there.
        Schema::create('places', function (Blueprint $table) {
            $table->string('country', 40)->collation('utf8mb4_bin');
            $table->string('city')->collation('utf8mb4_bin');
            $table->decimal('lat', 4, 1);
            $table->decimal('lon', 4, 1);
            $table->primary(['country', 'city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};
