<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('public_id', 16)->unique();
            $table->string('name');
            $table->string('domain');
            $table->string('report_frequency', 10)->default('weekly'); // weekly, monthly or off
            $table->timestamp('first_hit_at')->nullable();
            // Daily totals are complete up to and including this day.
            $table->date('rolled_through')->nullable();
            $table->timestamps();
        });

        Schema::create('site_user', function (Blueprint $table) {
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['site_id', 'user_id']);
        });

        Schema::create('daily_salts', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->string('salt', 64);
        });

        // Cleaned hits waiting to be processed. The payload never holds an IP address.
        Schema::create('incoming_hits', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->json('payload');
            $table->timestamp('failed_at')->nullable();
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('site_id');
            $table->date('day');
            $table->unsignedTinyInteger('hour');
            $table->char('visitor', 32)->charset('ascii')->collation('ascii_bin');
            $table->dateTime('started_at');
            $table->dateTime('last_seen_at');
            $table->unsignedInteger('seconds')->default(0);
            $table->unsignedInteger('pageviews')->default(0);
            $table->unsignedInteger('kundevink')->default(0);
            foreach (['entry_path', 'exit_path', 'source', 'utm_source', 'utm_medium', 'utm_campaign', 'city'] as $column) {
                $table->string($column)->collation('utf8mb4_bin')->default('');
            }
            foreach (['channel', 'country', 'language', 'device', 'browser', 'system'] as $column) {
                $table->string($column, 40)->collation('utf8mb4_bin')->default('');
            }
            $table->index(['site_id', 'day', 'visitor']);
            $table->index(['site_id', 'last_seen_at']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true);
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('visit_id');
            $table->date('day');
            $table->unsignedTinyInteger('hour');
            $table->dateTime('occurred_at');
            $table->string('kind', 10); // pageview or action
            $table->string('name', 100)->collation('utf8mb4_bin')->default('');
            $table->boolean('is_kundevink')->default(false);
            $table->string('path')->collation('utf8mb4_bin')->default('');
            $table->index(['site_id', 'day', 'kind']);
            $table->index(['visit_id']);
        });

        // MySQL requires the partition column in every unique key.
        foreach (['visits', 'events'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP PRIMARY KEY, ADD PRIMARY KEY (id, day)");
            DB::statement("ALTER TABLE {$table} PARTITION BY RANGE COLUMNS(day) (PARTITION pfuture VALUES LESS THAN (MAXVALUE))");
        }

        Schema::create('daily_stats', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id');
            $table->string('dimension', 20);
            $table->date('day');
            $table->string('value')->collation('utf8mb4_bin')->default('');
            foreach (['visitors', 'visits', 'converted', 'pageviews', 'kundevink', 'seconds', 'actions'] as $column) {
                $table->unsignedBigInteger($column)->default(0);
            }
            $table->primary(['site_id', 'dimension', 'day', 'value']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('path')->collation('utf8mb4_bin');
            $table->string('title');
            $table->unique(['site_id', 'path']);
        });

        // The owner's choice of whether an action counts as a kundevink.
        Schema::create('action_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->collation('utf8mb4_bin');
            $table->boolean('is_kundevink');
            $table->unique(['site_id', 'name']);
        });

        Schema::create('saved_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->json('query');
            $table->timestamps();
        });

        Schema::create('report_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('email');
            $table->string('token', 40)->unique();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
            $table->unique(['site_id', 'email']);
        });

        Schema::create('sent_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_recipient_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->timestamp('sent_at')->nullable();
            $table->unique(['report_recipient_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        foreach (['sent_reports', 'report_recipients', 'saved_views', 'action_rules', 'pages', 'daily_stats', 'events', 'visits', 'incoming_hits', 'daily_salts', 'site_user', 'sites'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
