<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NewsSource;
use Database\Factories\NewsPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A post from ARK's X account or blog.
 *
 * @property int $id
 * @property NewsSource $source
 * @property string $external_id
 * @property string|null $title
 * @property string $body
 * @property string $url
 * @property string|null $image_url
 * @property int|null $reading_minutes
 * @property Carbon $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['source', 'external_id', 'title', 'body', 'url', 'image_url', 'reading_minutes', 'published_at'])]
class NewsPost extends Model
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

    /**
     * @return Collection<int, self>
     */
    public static function latestFrom(NewsSource $source, int $limit): Collection
    {
        return self::query()->from($source)->latest('published_at')->limit($limit)->get();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function from(Builder $query, NewsSource $source): void
    {
        $query->where('source', $source);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => NewsSource::class,
            'reading_minutes' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}
