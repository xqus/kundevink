<?php

namespace App\Stats;

class Totals
{
    public function __construct(
        public int $visitors = 0,
        public int $visits = 0,
        public int $converted = 0,
        public int $pageviews = 0,
        public int $kundevink = 0,
        public int $seconds = 0,
    ) {}

    public static function from(?object $row): self
    {
        return new self(...array_map(
            fn ($key) => (int) ($row->$key ?? 0),
            ['visitors', 'visits', 'converted', 'pageviews', 'kundevink', 'seconds'],
        ));
    }

    public function plus(?self $other): self
    {
        return $other === null ? $this : new self(
            $this->visitors + $other->visitors,
            $this->visits + $other->visits,
            $this->converted + $other->converted,
            $this->pageviews + $other->pageviews,
            $this->kundevink + $other->kundevink,
            $this->seconds + $other->seconds,
        );
    }

    /** Share of visits where someone got in touch. */
    public function rate(): float
    {
        return $this->visits ? $this->converted / $this->visits : 0;
    }

    public function averageSeconds(): float
    {
        return $this->visits ? $this->seconds / $this->visits : 0;
    }
}
