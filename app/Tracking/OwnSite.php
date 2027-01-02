<?php

namespace App\Tracking;

use App\Http\Controllers\TrackController;
use Illuminate\Http\Request;

/**
 * Counts on our own website. Only the server knows that a login, a registration or a place on the waiting list succeeded,
 * so it sends the event itself, as the script on the page would have done.
 */
class OwnSite
{
    /**
     * Nothing tells who it was. People whose browser stopped the script are not counted here either.
     * `page` is where the form is, when it is sent to another address.
     */
    public static function lead(Request $request, string $name, ?string $page = null): void
    {
        $id = config('product.own_site');
        if (! $id || ! $request->boolean('counted')) {
            return;
        }

        $hit = Request::create('/h', 'POST', server: [
            'REMOTE_ADDR' => (string) $request->ip(),
            'HTTP_USER_AGENT' => (string) $request->userAgent(),
            'HTTP_ACCEPT_LANGUAGE' => (string) $request->header('Accept-Language'),
        ], content: json_encode(['site' => $id, 'type' => 'event', 'url' => $page ?? $request->url(), 'name' => $name, 'lead' => true]));

        // Counting must never stand in the way of signing in.
        rescue(fn () => app()->call(TrackController::class, ['request' => $hit]));
    }
}
