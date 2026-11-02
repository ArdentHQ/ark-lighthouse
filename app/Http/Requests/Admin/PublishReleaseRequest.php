<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Release;
use Illuminate\Validation\Validator;

class PublishReleaseRequest extends StoreReleaseRequest
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            '*.required' => __('Complete the release details before publishing'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->publishedDraft()->published_at !== null) {
                    $validator->errors()->add('release', __('This release is already published'));
                }
            },
            ...parent::after(),
        ];
    }

    protected function publishedDraft(): Release
    {
        /** @var Release */
        return $this->route('release');
    }

    /**
     * Validate the stored draft, since publishing sends no form data.
     */
    protected function prepareForValidation(): void
    {
        $release = $this->publishedDraft();

        $this->replace([
            'github_url' => $release->github_url,
            'version' => $release->version,
            'title' => $release->title,
            'type' => $release->type->value,
            'milestone_heights' => $release->milestones()->pluck('height')->all(),
            'notes' => $release->notes,
            'notify_delegates' => $release->notify_delegates,
        ]);
    }
}
