<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ReleaseType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReleaseRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'github_url' => ['required', 'url', 'max:255', 'regex:#^https://github\.com/[\w.-]+/[\w.-]+/releases/tag/[\w.+-]+$#'],
            'version' => ['required', 'string', 'max:50', 'regex:/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', Rule::unique('releases', 'version')],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ReleaseType::class)],
            'notes' => ['required', 'string', 'max:10000'],
            'notify_delegates' => ['required', 'boolean'],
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
            'github_url.regex' => __('Enter a GitHub release URL, e.g. https://github.com/org/repo/releases/tag/1.0.0'),
            'version.regex' => __('Enter a version in the format X.Y.Z'),
            'version.unique' => __('A release with this version already exists'),
        ];
    }
}
