<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

trait SearchesColumns
{
    /**
     * @return list<literal-string>
     */
    abstract protected function searchableColumns(): array;

    /**
     * Match rows where any searchable column contains the term, ignoring
     * case. LIKE wildcards in the term are escaped so characters such as the
     * underscore common in usernames match literally.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        $query->where(function (Builder $query) use ($pattern): void {
            foreach ($this->searchableColumns() as $column) {
                $query->orWhereRaw("lower({$column}) like ? escape ?", [$pattern, '\\']);
            }
        });
    }
}
