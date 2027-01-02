<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Sentry\Dsn;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\Logs\Log;
use Sentry\Tracing\SamplingContext;
use Throwable;

/** Decides what Sentry gets to see. Removes what can tell who a visitor or a user is. */
class ErrorReport
{
    private const TRACE_DATA = ['http.request.method', 'http.response.status_code'];

    private const HIDDEN = [
        // Laravel and MySQL quote the values in the message. Keep what kind of error it was.
        '/(SQLSTATE\[\w+\](?:(?!\(Connection:)[^\'"])*).*$/s' => '$1',
        '/[^\s@<>"\'=:,;(]+@[^\s@<>"\'(),;]+\.[^\s@<>"\'(),;]+/u' => '[email]',
        '/\b(?:Mozilla|Opera)\/\d.*$/s' => '[browser]',
        '/\b(?:\d{1,3}\.){3}\d{1,3}\b/' => '[ip]',
        '/(?<![\w:])(?:[0-9a-f]{1,4}:){7}[0-9a-f]{1,4}(?![\w:])|(?<![\w:])(?:[0-9a-f]{1,4}:)+(?::[0-9a-f]{1,4})+(?![\w:])/i' => '[ip]',
        // Links for sharing, unsubscribing and choosing a password, and the visitor code.
        '/(?<![A-Za-z0-9])(?=[A-Za-z]*\d)[A-Za-z0-9]{32,}(?![A-Za-z0-9])/' => '[secret]',
    ];

    /** A mistyped address only turns the reports off, and never gets in the way of the site. */
    public static function europeanDsn(?string $dsn): ?string
    {
        try {
            $address = Dsn::createFromString(trim((string) $dsn));
        } catch (InvalidArgumentException) {
            return null;
        }

        return str_ends_with($address->getHost(), '.de.sentry.io') && ctype_digit($address->getProjectId()) ? (string) $address : null;
    }

    public static function error(Event $event, ?EventHint $hint = null): Event
    {
        foreach ($event->getExceptions() as $exception) {
            $exception->setValue(self::clean($exception->getValue()));
        }
        if ($event->getMessage() !== null) {
            $event->setMessage(self::clean($event->getMessage()));
        }

        // Has question marks where the values were.
        $query = self::failedQuery($hint?->exception);
        $event->setExtra($query === null ? [] : ['sql' => self::clean($query->getSql())]);

        return self::withoutVisitor($event);
    }

    public static function trace(Event $event): Event
    {
        foreach ($event->getSpans() as $span) {
            $span->setDescription($span->getDescription() === null ? null : self::clean($span->getDescription()));
            $span->setData(array_map(self::clean(...), array_filter($span->getData(), is_string(...))));
        }

        return self::withoutVisitor($event);
    }

    public static function log(Log $log): Log
    {
        $log->setBody(self::clean($log->getBody()));
        // Laravel adds who was signed in.
        $log->attributes()->forget('userId');
        foreach ($log->attributes()->toSimpleArray() as $key => $value) {
            if (is_string($value)) {
                $log->setAttribute($key, self::clean($value));
            }
        }

        return $log;
    }

    public static function sampleRate(SamplingContext $context): float
    {
        return $context->getTransactionContext()?->getName() === '/h' ? 0.0 : (float) config('sentry.traces_sample_rate');
    }

    public static function clean(string $text): string
    {
        // Text that is not valid UTF-8 makes the patterns fail, and must not slip through.
        return preg_replace(array_keys(self::HIDDEN), array_values(self::HIDDEN), mb_scrub($text)) ?? '[removed]';
    }

    /** The address becomes the name of the route, such as "/shared/{token}", because the real one can be a secret link. */
    private static function withoutVisitor(Event $event): Event
    {
        $event->setUser(null);
        if ($trace = $event->getContexts()['trace'] ?? null) {
            // The address is also here, as it was typed.
            $event->setContext('trace', ['data' => array_intersect_key($trace['data'] ?? [], array_flip(self::TRACE_DATA))] + $trace);
        }
        if ($request = $event->getRequest()) {
            $event->setRequest(['method' => $request['method'] ?? null, 'url' => rtrim(config('app.url'), '/').($event->getTransaction() ?? '')]);
        }

        return $event;
    }

    private static function failedQuery(?Throwable $exception): ?QueryException
    {
        while ($exception && ! $exception instanceof QueryException) {
            $exception = $exception->getPrevious();
        }

        return $exception;
    }
}
