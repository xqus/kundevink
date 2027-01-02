<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One step in a funnel: a page, a page that is a goal, or an event. */
class FunnelStep extends Model
{
    public const PAGE = 'page';

    public const EVENT = 'event';

    public $timestamps = false;

    protected $fillable = ['funnel_id', 'position', 'kind', 'value', 'goal_id'];

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function pattern(): string
    {
        return $this->goal->pattern ?? $this->value;
    }

    public function label(): string
    {
        return match (true) {
            $this->goal !== null => $this->goal->name,
            $this->kind === self::EVENT => Format::action($this->value),
            $this->value === '/' => 'Forsiden',
            default => $this->value,
        };
    }
}
