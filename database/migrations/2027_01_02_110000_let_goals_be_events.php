<?php

use App\Stats\ActionRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A goal no longer has to be a lead. Events follow the code on the site, and pages follow the goal. */
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            $table->string('pattern')->collation('utf8mb4_bin')->nullable()->change(); // null when the goal is an event
            $table->boolean('is_lead')->nullable()->after('pattern'); // null when the goal is an event
        });
        DB::table('goals')->update(['is_lead' => true]);

        // Events the owner had chosen stay on the list of goals. Hits we already have keep what they were counted as.
        $chosen = fn () => DB::table('action_rules')->whereNotIn('name', ActionRules::AUTOMATIC);
        DB::table('goals')->insertOrIgnoreUsing(
            ['site_id', 'name', 'created_at', 'updated_at'],
            $chosen()->where('is_lead', true)->selectRaw('site_id, name, now(), now()'),
        );
        $chosen()->delete();
    }

    public function down(): void
    {
        DB::table('goals')->whereNull('pattern')->delete();
        Schema::table('goals', function (Blueprint $table) {
            $table->dropColumn('is_lead');
            $table->string('pattern')->collation('utf8mb4_bin')->nullable(false)->change();
        });
    }
};
