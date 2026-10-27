<?php

declare(strict_types=1);

namespace App\Enums;

enum DelegateFilter: string
{
    case Standby = 'standby';
    case NotConfirmed = 'not_confirmed';
    case Unclaimed = 'unclaimed';

    /**
     * Parse the given values into filters, dropping unknown values and duplicates.
     *
     * @param  array<mixed>  $values
     * @return list<self>
     */
    public static function fromValues(array $values): array
    {
        $filters = [];

        foreach ($values as $value) {
            $filter = is_string($value) ? self::tryFrom($value) : null;

            if ($filter !== null && ! in_array($filter, $filters, true)) {
                $filters[] = $filter;
            }
        }

        return $filters;
    }
}
