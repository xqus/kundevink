<?php

namespace App\Support;

use Illuminate\Support\Collection;

class Trail
{
    /**
     * One line about a session. The same page several times in a row becomes "/demo × 9".
     *
     * @param  Collection<int, object>  $events  everything that happened, in order
     * @return array{pages: string, steps: Collection<int, array{path: string, times: int}>, leads: Collection<int, object>}
     */
    public static function summary(Collection $events): array
    {
        $steps = $events->where('kind', 'pageview')->values()
            ->chunkWhile(fn (object $event, int $key, Collection $chunk) => $event->path === $chunk->last()->path)
            ->map(fn (Collection $chunk) => ['path' => $chunk->first()->path, 'times' => $chunk->count()])->values();
        $pages = $steps->map(fn (array $step) => $step['path'].($step['times'] > 1 ? ' × '.$step['times'] : ''));

        return ['pages' => $pages->implode(' → '), 'steps' => $steps, 'leads' => $events->where('is_lead', 1)->values()];
    }

    /** The icon for something a visitor did, other than opening a page. */
    public static function icon(object $event): string
    {
        return match (true) {
            $event->goal_id !== null => 'target',
            $event->name === 'phone' => 'phone',
            $event->name === 'email' => 'mail',
            $event->name === 'form' => 'form',
            default => 'press',
        };
    }
}
