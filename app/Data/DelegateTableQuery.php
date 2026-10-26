<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Delegate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

readonly class DelegateTableQuery
{
    /**
     * @var list<int>
     */
    public const array PER_PAGE_OPTIONS = [10, 25, 50];

    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_SEARCH_LENGTH = 100;

    /**
     * @param  'asc'|'desc'  $direction
     */
    private function __construct(
        public int $perPage,
        public string $direction,
        public string $search,
    ) {}

    /**
     * Read the page size, rank sort direction, and search term from the query
     * string. Unsupported page sizes or sort directions fall back to the
     * defaults instead of failing validation.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            perPage: in_array($request->integer('per_page'), self::PER_PAGE_OPTIONS, true)
                ? $request->integer('per_page')
                : self::DEFAULT_PER_PAGE,
            direction: $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc',
            search: $request->string('search')->trim()->limit(self::MAX_SEARCH_LENGTH, '')->toString(),
        );
    }

    /**
     * Paginate the delegates matching the search, ranked, with unranked
     * delegates last.
     *
     * @param  Builder<Delegate>  $query
     * @return LengthAwarePaginator<int, Delegate>
     */
    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $query
            ->when($this->search !== '', fn (Builder $query) => $query->search($this->search))
            ->orderByRaw('rank is null')
            ->orderBy('rank', $this->direction)
            ->orderBy('username')
            ->paginate($this->perPage)
            ->withQueryString();
    }
}
