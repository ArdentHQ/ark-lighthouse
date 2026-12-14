<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReleaseDraftRequest extends PreviewReleaseRequest
{
    /**
     * Only the version is required; the other details are fully validated on
     * publish.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        return [
            ...$rules,
            'github_url' => $this->optional($rules['github_url']),
            'version' => [...(array) $rules['version'], Rule::unique('releases', 'version')->ignore($this->editedRelease())],
            'title' => $this->optional($rules['title']),
            'milestone_heights.*' => [...(array) $rules['milestone_heights.*'], 'distinct', Rule::exists('milestones', 'height')->whereNull('removed_at'), Rule::unique('milestone_release', 'milestone_height')->ignore($this->editedRelease()?->id, 'release_id')],
            'notes' => $this->optional($rules['notes']),
            'notify_delegates' => ['required', 'boolean'],
        ];
    }

    /**
     * Drafts aren't checked against GitHub until they are published.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'version.unique' => __('A release with this version already exists'),
            'milestone_heights.*.unique' => __('This milestone is no longer available'),
        ];
    }

    /**
     * @param  ValidationRule|array<mixed>|string  $rules
     * @return array<mixed>
     */
    private function optional(ValidationRule|array|string $rules): array
    {
        return ['nullable', ...array_values(array_filter((array) $rules, fn (mixed $rule): bool => $rule !== 'required'))];
    }
}
