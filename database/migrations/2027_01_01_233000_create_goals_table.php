<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pages that count as a lead when someone opens them. Other goals are the actions in action_rules.
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->collation('utf8mb4_bin');
            $table->string('pattern')->collation('utf8mb4_bin'); // "/thanks" or "/order/*"
            $table->timestamps();
            $table->unique(['site_id', 'name']);
        });

        Schema::table('events', function (Blueprint $table) {
            // Set on the action we add when a page reaches a goal. Nobody sent that action to us.
            $table->unsignedBigInteger('goal_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('goal_id'));
        Schema::dropIfExists('goals');
    }
};
