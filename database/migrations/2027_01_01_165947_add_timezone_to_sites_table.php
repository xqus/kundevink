<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every site so far has been counted in Norwegian time. */
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->string('timezone', 64)->default('Europe/Oslo')->after('domain');
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });
    }
};
