<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\BlockRate;
use App\Models\Milestone;
use App\Models\Release;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReleaseRequest extends PreviewReleaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        return [
            ...$rules,
            'version' => [...(array) $rules['version'], Rule::unique('releases', 'version')->ignore($this->publishedDraft())],
            'milestone_heights.*' => [...(array) $rules['milestone_heights.*'], 'distinct', $this->availableMilestone(...)],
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
            ...parent::after(),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'version.unique' => __('A release with this version already exists'),
        ];
    }

    /**
     * The draft being published, whose own version and milestones don't
     * count as taken.
     */
    protected function publishedDraft(): ?Release
    {
        return null;
    }

    private function availableMilestone(string $attribute, mixed $height, Closure $fail): void
    {
        $blockRate = BlockRate::current();

        if ($blockRate === null) {
            return;
        }

        $isAvailable = Milestone::query()
            ->availableAbove($blockRate->height, $this->publishedDraft())
            ->where('height', $height)
            ->exists();

        if (! $isAvailable) {
            $fail(__('This milestone is no longer available'));
        }
    }
}
