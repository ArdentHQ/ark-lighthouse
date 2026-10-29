<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Release;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

readonly class ReleaseTableQuery
{
    /**
     * @var list<int>
     */
    public const array PER_PAGE_OPTIONS = [10, 25, 50];

    private const int DEFAULT_PER_PAGE = 10;

    private const int MAX_SEARCH_LENGTH = 100;

    private function __construct(
        public int $perPage,
        public string $search,
    ) {}

    /**
     * Read the page size and search term from the query string. Unsupported
     * page sizes fall back to the default instead of failing validation.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            perPage: in_array($request->integer('per_page'), self::PER_PAGE_OPTIONS, true)
                ? $request->integer('per_page')
                : self::DEFAULT_PER_PAGE,
            search: $request->string('search')->trim()->limit(self::MAX_SEARCH_LENGTH, '')->toString(),
        );
    }

    /**
     * Paginate the releases matching the search: drafts first, then the most
     * recently published.
     *
     * @param  Builder<Release>  $query
     * @return LengthAwarePaginator<int, Release>
     */
    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $query
            ->when($this->search !== '', fn (Builder $query) => $query->search($this->search))
            ->orderByRaw('published_at is null desc')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($this->perPage)
            ->withQueryString();
    }
}
