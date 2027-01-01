<?php

namespace App\Support;

use Illuminate\Support\Collection;

class Trail
{
    /**
     * One line about a session. The same page several times in a row becomes "/demo × 9".
     *
     * @param  Collection<int, object>  $events  everything that happened, in order
     * @return array{pages: string, kundevink: Collection<int, object>}
     */
    public static function summary(Collection $events): array
    {
        $pages = $events->where('kind', 'pageview')->values()
            ->chunkWhile(fn (object $event, int $key, Collection $chunk) => $event->path === $chunk->last()->path)
            ->map(fn (Collection $chunk) => $chunk->first()->path.($chunk->count() > 1 ? ' × '.$chunk->count() : ''));

        return ['pages' => $pages->implode(' → '), 'kundevink' => $events->where('is_kundevink', 1)->values()];
    }
}
