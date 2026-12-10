<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\DelegateTableQuery;
use App\Http\Resources\DelegateResource;
use App\Models\Delegate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * List every registered delegate, ranked, with resigned delegates last,
     * optionally narrowed down by a search term.
     */
    public function __invoke(Request $request): Response
    {
        $table = DelegateTableQuery::fromRequest($request);

        return Inertia::render('welcome', [
            'delegates' => DelegateResource::collection($table->paginate(Delegate::query()->withExists('users'))),
            'perPageOptions' => DelegateTableQuery::PER_PAGE_OPTIONS,
            'defaultPerPage' => DelegateTableQuery::DEFAULT_PER_PAGE,
            'direction' => $table->direction,
            'search' => $table->search,
        ]);
    }
}
