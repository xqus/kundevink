<?php

namespace App\Stats;

use App\Models\Site;
use Illuminate\Support\Facades\DB;

class PageTitles
{
    /** @param iterable<string> $paths @return array<string, string> readable names by path */
    public static function for(Site $site, iterable $paths): array
    {
        $paths = collect($paths)->unique()->values();
        $titles = DB::table('pages')->where('site_id', $site->id)->whereIn('path', $paths)->pluck('title', 'path');

        return $paths->mapWithKeys(fn ($path) => [$path => self::name($path, $titles[$path] ?? '')])->all();
    }

    private static function name(string $path, string $title): string
    {
        if ($path === '/') {
            return 'Forsiden';
        }
        // "Bytte bereder | Eksempel Rørlegger" becomes "Bytte bereder".
        $short = trim(preg_split('/\s+[|–—\-·]\s+|\s*｜\s*/u', $title)[0] ?? '');

        return $short !== '' ? $short : $path;
    }
}
