<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // {"plassering": "footer nav", "plan": "Pro"}. Null when nothing was sent along.
            $table->json('meta')->nullable();
        });

        // The old columns stay until the release that writes to them is no longer running.
        DB::table('events')->where(fn ($query) => $query->whereNotNull('place')->orWhereNotNull('button'))->update(['meta' => DB::raw(
            "json_merge_patch(
                if(place is null, json_object(), json_object('plassering', if(place = '', 'utenfor', place))),
                if(button is null, json_object(), json_object('knapp', button))
            )",
        )]);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('meta');
        });
    }
};
