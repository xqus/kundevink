<?php

use App\Support\ErrorReport;

/*
 * What reaches Sentry is promised in the data processing agreement, on the privacy page and in the help: no IP
 * addresses, and nothing about who the visitor or the user is. Change those texts before anything is switched on here.
 */
return [
    // Nothing is sent without this. Only a project in the EU region is accepted, because the agreement says EU.
    'dsn' => ErrorReport::europeanDsn(env('SENTRY_LARAVEL_DSN')),

    'release' => env('SENTRY_RELEASE'),
    'environment' => env('SENTRY_ENVIRONMENT'),

    // Everything off but the surrounding lines of our own code.
    'data_collection' => [
        'user_info' => false,
        'cookies' => ['mode' => 'off'],
        'http_headers' => ['mode' => 'off'],
        'http_bodies' => [],
        'url_query_params' => ['mode' => 'off'],
        'database_query_data' => false,
        'queues' => false,
        'gen_ai' => ['inputs' => false, 'outputs' => false],
        'stack_frame_variables' => false,
        'frame_context_lines' => 5,
    ],
    'send_default_pii' => false,
    'max_request_body_size' => 'never',

    // The last check before something is sent. Needed because error messages can quote what was being stored.
    'before_send' => [ErrorReport::class, 'error'],
    'before_send_transaction' => [ErrorReport::class, 'trace'],
    'before_send_log' => [ErrorReport::class, 'log'],

    // Share of page views that are timed. Hits from customers' sites never are.
    'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', env('APP_ENV', 'production') === 'production' ? 0.1 : 1.0),
    'traces_sampler' => [ErrorReport::class, 'sampleRate'],

    'enable_logs' => true,
    'logs_channel_level' => env('SENTRY_LOG_LEVEL', 'warning'),
    'enable_metrics' => false,

    // What happened before the error. Cache keys hold visitor codes, and commands can hold email addresses.
    'breadcrumbs' => [
        'logs' => false,
        'cache' => false,
        'livewire' => false,
        'sql_queries' => true,
        'sql_bindings' => false,
        'queue_info' => false,
        'command_info' => false,
        'http_client_requests' => true,
        'notifications' => false,
    ],

    'tracing' => [
        'sql_queries' => true,
        'sql_bindings' => false,
        'views' => true,
        'http_client_requests' => true,
        'cache' => false,
        'redis_commands' => false,
        'notifications' => false,
        'missing_routes' => false,
        'default_integrations' => true,
    ],

    'agent_setup_complete' => true,
];
