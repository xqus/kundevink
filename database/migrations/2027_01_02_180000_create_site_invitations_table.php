<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Access someone has been offered, and not answered yet. It gives nothing until they accept.
        Schema::create('site_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // Compared letter by letter: "jose" must never find what was meant for "josé".
            $table->string('email')->collation('utf8mb4_bin')->index();
            $table->boolean('wants_report')->default(false);
            $table->string('token', 64)->unique();
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->unique(['site_id', 'email']);
        });

        Schema::table('users', function (Blueprint $table) {
            // When they opened a link that was only sent to the address. Others can have been given their first link by hand.
            $table->timestamp('email_confirmed_at')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('email_confirmed_at'));
        Schema::dropIfExists('site_invitations');
    }
};
