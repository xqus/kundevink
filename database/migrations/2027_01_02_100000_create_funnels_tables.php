<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funnels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->collation('utf8mb4_bin');
            // The first day we could count when the steps were chosen. Older visits were already deleted.
            $table->date('counted_from');
            $table->timestamps();
            $table->unique(['site_id', 'name']);
        });

        Schema::create('funnel_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('funnel_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position'); // from 1
            $table->string('kind', 10); // page or event
            $table->string('value')->collation('utf8mb4_bin')->default(''); // a path that may hold "*", or the name of an event
            // A page that is a goal follows the address of the goal. Goals in use cannot be deleted by the owner.
            $table->foreignId('goal_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unique(['funnel_id', 'position']);
        });

        // How many visits reached each step, for finished days.
        Schema::create('funnel_daily_stats', function (Blueprint $table) {
            $table->foreignId('funnel_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedTinyInteger('position');
            $table->unsignedInteger('visits');
            $table->primary(['funnel_id', 'day', 'position']);
        });
    }

    public function down(): void
    {
        foreach (['funnel_daily_stats', 'funnel_steps', 'funnels'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
