<?php

declare(strict_types=1);

namespace App\Rules;

use App\Data\GitHubRelease;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class AllowedReleaseRepository implements ValidationRule
{
    private const string QA_REPOSITORY = 'ArdentHQ/lighthouse-qa-releases';

    /**
     * Only checks the repository of a well-formed release URL; the format is
     * left to the URL pattern rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(GitHubRelease::URL_PATTERN, $value, $matches) !== 1) {
            return;
        }

        $repository = "{$matches['owner']}/{$matches['repository']}";
        $allowedRepositories = $this->allowedRepositories();

        if (array_any($allowedRepositories, fn (string $allowedRepository): bool => strcasecmp($allowedRepository, $repository) === 0)) {
            return;
        }

        $fail(__('Enter a release from the :repositories repository', [
            'repositories' => implode(' or ', $allowedRepositories),
        ]));
    }

    /**
     * @return list<string>
     */
    private function allowedRepositories(): array
    {
        $repositories = [config()->string('services.ark.release_repository')];

        if (config()->boolean('services.ark.allow_qa_releases')) {
            $repositories[] = self::QA_REPOSITORY;
        }

        return $repositories;
    }
}
