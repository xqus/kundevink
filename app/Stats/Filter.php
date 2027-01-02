<?php

namespace App\Stats;

use App\Support\Format;
use App\Tracking\Meta;

/**
 * One filter, such as "page is /prices". In an address "is" is left out: filter[page]=/prices, and
 * the others are written as filter[page][not]=/prices. A filter picks visits, so "not" means the
 * visits where it never happened.
 */
readonly class Filter
{
    public const IS = 'is';

    public const NOT = 'not';

    public const CONTAINS = 'contains';

    public const EXCLUDES = 'excludes';

    /** What the choices are called, in order. */
    public const OPERATORS = [self::IS => 'er', self::NOT => 'er ikke', self::CONTAINS => 'inneholder', self::EXCLUDES => 'inneholder ikke'];

    /** These have a few fixed values, so a part of one says nothing more. */
    private const FIXED = ['channel', 'country', 'language', 'device', 'browser', 'system'];

    public function __construct(public string $dimension, public string $value, public string $operator = self::IS) {}

    /** @param string|array<string, string> $given as in an address */
    public static function from(string $dimension, string|array $given): self
    {
        return is_array($given) ? new self($dimension, (string) current($given), (string) key($given)) : new self($dimension, $given);
    }

    /**
     * The filters in an address that we understand.
     *
     * @return array<string, string|array<string, string>>
     */
    public static function read(mixed $input): array
    {
        $filters = [];
        foreach (is_array($input) ? $input : [] as $dimension => $given) {
            $operator = is_array($given) ? (string) key($given) : self::IS;
            // Laravel turns an empty value into null. Empty means "Ukjent" here.
            $value = (is_array($given) ? current($given) : $given) ?? '';
            if (! Dimension::exists((string) $dimension) || ! is_string($value) || ! isset(self::OPERATORS[$operator])) {
                continue;
            }
            $filter = new self($dimension, mb_substr($value, 0, 255), $operator);
            if (! $filter->isPart() || ($filter->takesPart() && $filter->searched() !== '')) {
                $filters[$dimension] = $filter->given();
            }
        }

        return $filters;
    }

    /**
     * Null falls out of an address, so an empty value has to be text.
     *
     * @param  array<array-key, mixed>  $filters
     * @return array<array-key, mixed>
     */
    public static function keepEmpty(array $filters): array
    {
        array_walk_recursive($filters, fn (mixed &$value) => $value ??= '');

        return $filters;
    }

    /** @return string|array<string, string> as in an address */
    public function given(?string $operator = null): string|array
    {
        $operator ??= $this->operator;

        return $operator === self::IS ? $this->value : [$operator => $this->value];
    }

    /** @return array<string, string> the choices that make sense for this filter */
    public function operators(): array
    {
        return $this->takesPart() ? self::OPERATORS : array_slice(self::OPERATORS, 0, 2);
    }

    public static function hasFixedValues(string $dimension): bool
    {
        return in_array($dimension, self::FIXED, true);
    }

    public function takesPart(): bool
    {
        if ($this->dimension === 'meta') {
            [$key, $value] = Meta::split($this->value) ?? [Meta::PLACE, ''];

            return $key !== Meta::PLACE && ! in_array($value, ['', 'true', 'false'], true);
        }

        return ! self::hasFixedValues($this->dimension) && $this->value !== '';
    }

    public function isPart(): bool
    {
        return in_array($this->operator, [self::CONTAINS, self::EXCLUDES], true);
    }

    public function isNegative(): bool
    {
        return in_array($this->operator, [self::NOT, self::EXCLUDES], true);
    }

    public function label(): string
    {
        return $this->dimension === 'meta' && ($pair = Meta::split($this->value)) ? Meta::label($pair[0]) : self::dimensionLabel($this->dimension);
    }

    /** In a list of leads it is enough to say "Type", but not here. */
    public static function dimensionLabel(string $dimension): string
    {
        return $dimension === 'lead' ? 'Kundevink' : Dimension::label($dimension);
    }

    /** The value in words. A part of one is shown as it was written. */
    public function text(): string
    {
        return match (true) {
            $this->isPart() => $this->searched(),
            $this->dimension === 'meta' && ($pair = Meta::split($this->value)) !== null => $pair[1] === '' ? 'Ukjent' : Meta::text(...$pair),
            default => Format::value($this->dimension, $this->value),
        };
    }

    /** "Side inneholder /help" */
    public function summary(): string
    {
        return "{$this->label()} {$this->operatorText()} {$this->text()}";
    }

    public function operatorText(): string
    {
        return self::OPERATORS[$this->operator];
    }

    /**
     * SQL for values this filter names, whether it then wants them or not.
     *
     * @return array{string, list<string>} SQL and bindings
     */
    public function names(string $column): array
    {
        if (! $this->isPart()) {
            return ["{$column} = ?", [$this->value]];
        }
        // People write what they see, and some values are stored as another word.
        $words = Format::valuesWith($this->dimension, $this->searched());

        return [
            "(locate(?, {$column} collate utf8mb4_0900_as_ci) > 0".($words ? " or {$column} in (".implode(', ', array_fill(0, count($words), '?')).')' : '').')',
            [$this->searched(), ...$words],
        ];
    }

    /** The text to look for. Meta has its key in front. */
    private function searched(): string
    {
        return trim($this->dimension === 'meta' ? Meta::split($this->value)[1] ?? '' : $this->value);
    }
}
