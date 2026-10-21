<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\DelegateResource;
use App\Models\Delegate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * @var list<int>
     */
    private const array PER_PAGE_OPTIONS = [10, 25, 50];

    private const int DEFAULT_PER_PAGE = 25;

    /**
     * List every registered delegate, ranked, with resigned delegates last.
     *
     * Unsupported page sizes or sort directions fall back to the defaults
     * instead of failing validation, since they only come from the query string.
     */
    public function __invoke(Request $request): Response
    {
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE_OPTIONS, true)
            ? $request->integer('per_page')
            : self::DEFAULT_PER_PAGE;

        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        $delegates = Delegate::query()
            ->orderByRaw('rank is null')
            ->orderBy('rank', $direction)
            ->orderBy('username')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('welcome', [
            'delegates' => DelegateResource::collection($delegates),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'direction' => $direction,
        ]);
    }
}
