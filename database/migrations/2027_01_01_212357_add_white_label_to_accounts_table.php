<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** There is one kind of account now. White label is an add-on, and the agencies already have it. */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('white_label')->default(false)->after('name');
            // No longer read. Kept for now, so the release before this one still works while deploying.
            $table->string('type', 20)->default('standalone')->change();
        });

        DB::table('accounts')->where('type', 'agency')->update(['white_label' => true]);
    }

    public function down(): void
    {
        DB::table('accounts')->where('white_label', true)->update(['type' => 'agency']);

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('white_label');
            $table->string('type', 20)->default(null)->change();
        });
    }
};
