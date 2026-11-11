<?php

declare(strict_types=1);

namespace App\Mail\Concerns;

use App\Networks\Network;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Facades\File;
use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

trait RendersMailLayout
{
    /**
     * Media queries can't be inlined and are dropped from the stylesheet, so
     * they live in the layout's <style> tag instead.
     *
     * @param  view-string  $view
     * @param  view-string  $textView
     * @param  array<string, mixed>  $data
     */
    private function layoutContent(string $view, string $textView, array $data): Content
    {
        [$appNamePrefix, $appNameSuffix] = array_pad(explode(' ', config()->string('app.name'), 2), 2, '');

        $network = app(Network::class);

        $data = [
            ...$data,
            'appNamePrefix' => $appNamePrefix,
            'appNameSuffix' => $appNameSuffix,
            'delegateTermSingular' => $network->delegateTermSingular(),
            'delegateTermPlural' => $network->delegateTermPlural(),
        ];

        return new Content(
            text: $textView,
            with: $data,
            htmlString: (new CssToInlineStyles)->convert(
                view($view, $data)->render(),
                File::get(resource_path('css/mail/mail.css')),
            ),
        );
    }
}
