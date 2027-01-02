<?php

namespace App\Stats;

use App\Models\ActionRule;
use App\Models\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Lets the owner decide whether the actions we count by ourselves are leads. The code on the site decides for the rest. */
class ActionRules
{
    /** Counted without any code from the owner. */
    public const AUTOMATIC = ['phone', 'email', 'form'];

    public function __construct(private readonly Rollup $rollup) {}

    /** @return Collection<int, object{name: string, is_lead: bool, total: int}> every action the site has sent lately, as the last one was counted. Pages that are goals are not here. */
    public function known(Site $site): Collection
    {
        $rules = $site->actionRules()->pluck('is_lead', 'name');

        $known = DB::table('events')->where('site_id', $site->id)->whereIn('kind', ['action', 'repeat'])->whereNull('goal_id')
            ->where('day', '>=', $site->rawSince()->toDateString())
            ->selectRaw("name, max(id) as last, sum(kind = 'action') as total")
            ->groupBy('name')->orderByDesc('total')->get();
        // A repeat is a lead that had already been counted in the visit.
        $leads = DB::table('events')->whereIn('id', $known->pluck('last'))->where('day', '>=', $site->rawSince()->toDateString())
            ->selectRaw("name, (is_lead = 1 or kind = 'repeat') as is_lead")->pluck('is_lead', 'name');

        return $known->map(fn (object $row) => (object) ['name' => $row->name, 'is_lead' => (bool) ($rules[$row->name] ?? $leads[$row->name]), 'total' => (int) $row->total]);
    }

    /** @return Collection<int, object{name: string, is_lead: bool, total: int}> the actions the owner decides for, also before the first one */
    public function automatic(Site $site): Collection
    {
        $known = $this->known($site)->keyBy('name');
        $rules = $site->actionRules()->pluck('is_lead', 'name');

        return collect(self::AUTOMATIC)->map(fn (string $name) => $known[$name] ?? (object) ['name' => $name, 'is_lead' => (bool) ($rules[$name] ?? true), 'total' => 0]);
    }

    public function set(Site $site, string $name, bool $isLead): void
    {
        ActionRule::updateOrCreate(['site_id' => $site->id, 'name' => $name], ['is_lead' => $isLead]);

        DB::transaction(function () use ($site, $name, $isLead) {
            $mine = fn () => DB::table('events')->where(['site_id' => $site->id, 'name' => $name])->whereIn('kind', ['action', 'repeat']);
            $visits = $mine()->distinct()->pluck('visit_id');

            $mine()->update(['is_lead' => false, 'kind' => $isLead ? 'repeat' : 'action']);
            foreach ($visits->chunk(1000) as $chunk) {
                if ($isLead) {
                    // Only the first one in each visit counts.
                    $first = $mine()->whereIn('visit_id', $chunk)->groupBy('visit_id')->selectRaw('min(id) as id')->pluck('id');
                    $mine()->whereIn('id', $first)->update(['is_lead' => true, 'kind' => 'action']);
                }
                Leads::recount($site, $chunk);
            }
        });

        $this->rollup->redo($site);
    }
}
