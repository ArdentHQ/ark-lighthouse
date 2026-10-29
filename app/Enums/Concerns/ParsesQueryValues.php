<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

trait ParsesQueryValues
{
    /**
     * Parse the given values into cases, dropping unknown values and duplicates.
     *
     * @param  array<mixed>  $values
     * @return list<self>
     */
    public static function fromValues(array $values): array
    {
        $cases = [];

        foreach ($values as $value) {
            $case = is_string($value) ? self::tryFrom($value) : null;

            if ($case !== null && ! in_array($case, $cases, true)) {
                $cases[] = $case;
            }
        }

        return $cases;
    }
}
