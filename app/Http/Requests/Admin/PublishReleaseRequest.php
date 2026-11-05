<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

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
                if ($this->editedRelease()?->published_at !== null) {
                    $validator->errors()->add('release', __('This release is already published'));
                }
            },
            ...parent::after(),
        ];
    }
}
