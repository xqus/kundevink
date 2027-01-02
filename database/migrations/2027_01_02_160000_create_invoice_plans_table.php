<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Opens /admin. Only given with the command user:admin.
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_admin')->default(false));

        // What we need to invoice an account by hand. The account itself fills in who the invoice goes to, and never sees the rest.
        Schema::create('invoice_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained()->cascadeOnDelete();
            // "on", "free", or null while nobody has decided.
            $table->string('state', 10)->nullable();
            $table->string('name')->nullable();
            $table->string('org_number', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('reference')->nullable();
            // Months are stored as their first day.
            $table->date('first_invoice')->nullable();
            $table->date('next_invoice')->nullable();
            $table->unsignedTinyInteger('months_per_invoice')->default(1);
            // Kroner per month for the whole account, instead of the normal prices.
            $table->unsignedInteger('agreed_price')->nullable();
            $table->date('agreed_through')->nullable();
            $table->unsignedInteger('agreed_sites')->nullable();
            // Marked by hand when a payment is missing. Closing is a step of its own, later.
            $table->date('unpaid_since')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        // The months that are done, so that nobody gets the same overview twice.
        Schema::create('invoice_overviews', function (Blueprint $table) {
            $table->date('month')->primary();
            $table->timestamp('created_at')->useCurrent();
        });

        // The month we are in had already begun. The first overview comes on the next 1st.
        DB::table('invoice_overviews')->insert(['month' => now(config('product.timezone'))->startOfMonth()->toDateString()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_overviews');
        Schema::dropIfExists('invoice_plans');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
