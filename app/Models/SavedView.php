<?php

namespace App\Models;

use App\Stats\Filter;
use App\Support\Address;
use App\Support\Period;
use App\Support\ViewChoices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class SavedView extends Model
{
    public const MAX_NAME = 80;

    /** What makes two views the same. The rest is only how the chart is drawn. */
    private const CONTENT = ['period', 'from', 'to', 'compare', 'filter'];

    protected $fillable = ['site_id', 'name', 'query'];

    protected function casts(): array
    {
        return ['query' => 'array'];
    }

    /** @param array<string, string|array<string, string>> $filters as in an address */
    public static function suggestedName(array $filters): string
    {
        return Str::limit(implode(', ', array_map(fn (string $dimension, string|array $given) => Filter::from($dimension, $given)->summary(), array_keys($filters), $filters)), self::MAX_NAME - 1, '…');
    }

    /** @return array<string, mixed> the query that opens the view */
    public function address(): array
    {
        return ViewChoices::complete(Address::query(Filter::keepEmpty($this->query)));
    }

    /** "Siste 4 uker, Kanal er Søk". The filters are left out when the name already says them. */
    public function description(Site $site): string
    {
        $query = $this->address();
        $period = Period::fromRequest(new Request($query), $site);
        $filters = self::suggestedName(Filter::read($query['filter'] ?? null));

        return implode(', ', array_filter([
            $period->label(),
            $period->comparison === 'last-year' ? 'mot samme tid i fjor' : '',
            self::parts($filters) === self::parts($this->name) ? '' : $filters,
        ]));
    }

    /**
     * MySQL does not keep the order of the filters, so the name can have them in another.
     *
     * @return list<string>
     */
    private static function parts(string $text): array
    {
        $parts = explode(', ', $text);
        sort($parts);

        return $parts;
    }

    /** @param array<string, mixed> $query what the page shows now */
    public function isShown(array $query): bool
    {
        return Arr::only($this->address(), self::CONTENT) == Arr::only(ViewChoices::complete($query), self::CONTENT);
    }
}
