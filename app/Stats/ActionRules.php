<?php

namespace App\Stats;

use App\Models\ActionRule;
use App\Models\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Lets the owner decide which actions count as a kundevink. */
class ActionRules
{
    public function __construct(private readonly Rollup $rollup) {}

    /** @return Collection<int, object> name, is_kundevink and count for every action seen lately */
    public function known(Site $site): Collection
    {
        $rules = $site->actionRules()->pluck('is_kundevink', 'name');

        return DB::table('events')->where(['site_id' => $site->id, 'kind' => 'action'])
            ->selectRaw('name, max(is_kundevink) as is_kundevink, count(*) as total')
            ->groupBy('name')->orderByDesc('total')->get()
            ->each(fn ($row) => $row->is_kundevink = (bool) ($rules[$row->name] ?? $row->is_kundevink));
    }

    public function set(Site $site, string $name, bool $isKundevink): void
    {
        ActionRule::updateOrCreate(['site_id' => $site->id, 'name' => $name], ['is_kundevink' => $isKundevink]);

        DB::transaction(function () use ($site, $name, $isKundevink) {
            $mine = fn () => DB::table('events')->where(['site_id' => $site->id, 'kind' => 'action', 'name' => $name]);
            $visits = $mine()->distinct()->pluck('visit_id');

            $mine()->update(['is_kundevink' => false]);
            foreach ($visits->chunk(1000) as $chunk) {
                if ($isKundevink) {
                    // Only the first one in each visit counts.
                    $first = $mine()->whereIn('visit_id', $chunk)->groupBy('visit_id')->selectRaw('min(id) as id')->pluck('id');
                    $mine()->whereIn('id', $first)->update(['is_kundevink' => true]);
                }
                DB::table('visits')->where('site_id', $site->id)->whereIn('id', $chunk)->update([
                    'kundevink' => DB::raw('(select count(*) from events where events.visit_id = visits.id and events.day = visits.day and events.is_kundevink = 1)'),
                ]);
            }
        });

        $this->rollup->redo($site);
    }
}
