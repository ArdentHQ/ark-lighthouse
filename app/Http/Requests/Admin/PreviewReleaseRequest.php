<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\GitHubRelease;
use App\Enums\ReleaseType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

class PreviewReleaseRequest extends FormRequest
{
    private ?GitHubRelease $gitHubRelease = null;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'github_url' => ['required', 'url', 'max:255', 'regex:'.GitHubRelease::URL_PATTERN],
            'version' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ReleaseType::class)],
            'milestone_heights' => ['present', 'array'],
            'milestone_heights.*' => ['integer:strict'],
            'notes' => ['required', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->gitHubRelease = GitHubRelease::fromUrl($this->string('github_url')->value());

                if ($this->gitHubRelease === null) {
                    $validator->errors()->add('github_url', __('This release could not be found on GitHub'));
                }
            },
        ];
    }

    public function gitHubRelease(): GitHubRelease
    {
        return $this->gitHubRelease ?? throw new LogicException('The GitHub release is only available after validation.');
    }
}
