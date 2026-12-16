<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LegalPageController extends Controller
{
    public function terms(): Response
    {
        return $this->render(
            title: 'Terms of Service',
            description: 'The terms that govern your use of the hosted ARK Lighthouse service.',
            file: 'terms.md',
        );
    }

    public function privacy(): Response
    {
        return $this->render(
            title: 'Privacy Policy',
            description: 'What personal information ARK Lighthouse collects, how it is used and the rights you have over it.',
            file: 'privacy.md',
        );
    }

    private function render(string $title, string $description, string $file): Response
    {
        $markdown = str_replace(
            '[DOMAIN]',
            (string) parse_url((string) config('app.url'), PHP_URL_HOST),
            File::get(resource_path('markdown/'.$file)),
        );

        return Inertia::render('legal', [
            'title' => $title,
            'description' => $description,
            'contentHtml' => str_replace(
                ['<table>', '</table>'],
                ['<div class="table-wrapper"><table>', '</table></div>'],
                Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            ),
        ]);
    }
}
