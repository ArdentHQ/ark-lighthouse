<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\BlockRate;
use App\Data\GitHubRelease;
use App\Enums\ReleaseType;
use App\Models\Milestone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

class StoreReleaseRequest extends FormRequest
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
            'version' => ['required', 'string', 'max:50', 'regex:/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', Rule::unique('releases', 'version')],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ReleaseType::class)],
            'milestone_heights' => ['present', 'array'],
            'milestone_heights.*' => ['integer:strict', 'distinct', $this->availableMilestone(...)],
            'notes' => ['required', 'string', 'max:10000'],
            'notify_delegates' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->array('milestone_heights') !== [] && BlockRate::current() === null) {
                    $validator->errors()->add('milestones', __("Couldn't reach the network to check milestones."));
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $release = GitHubRelease::fromUrl($this->string('github_url')->value());

                if ($release === null) {
                    $validator->errors()->add('github_url', __('This release could not be found on GitHub'));

                    return;
                }

                if ($release->version !== $this->string('version')->value()) {
                    $validator->errors()->add('version', __('Version does not match the GitHub release (:version)', ['version' => $release->version]));

                    return;
                }

                $this->gitHubRelease = $release;
            },
        ];
    }

    private function availableMilestone(string $attribute, mixed $height, Closure $fail): void
    {
        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return;
        }

        $isAvailable = Milestone::query()
            ->availableAbove($blockRate->height)
            ->where('height', $height)
            ->exists();

        if (! $isAvailable) {
            $fail(__('This milestone is no longer available'));
        }
    }

    public function gitHubRelease(): GitHubRelease
    {
        return $this->gitHubRelease ?? throw new LogicException('The GitHub release is only available after validation.');
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'github_url.regex' => __('Enter a GitHub release URL, e.g. https://github.com/org/repo/releases/tag/1.0.0'),
            'version.regex' => __('Enter a version in the format X.Y.Z'),
            'version.unique' => __('A release with this version already exists'),
        ];
    }
}
