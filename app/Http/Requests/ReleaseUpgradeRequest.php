<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ReleaseStatus;
use App\Models\Delegate;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReleaseUpgradeRequest extends FormRequest
{
    /**
     * Only published releases can be confirmed.
     */
    public function authorize(): bool
    {
        /** @var Release $release */
        $release = $this->route('release');

        return $release->status() === ReleaseStatus::Published;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delegates' => ['required', 'array', 'min:1'],
            'delegates.*' => ['required', 'string', 'distinct', Rule::in($this->user()?->delegates()->pluck('username')->all() ?? [])],
        ];
    }

    /**
     * The user's delegates named in the request.
     *
     * @return Collection<int, Delegate>
     */
    public function delegates(): Collection
    {
        /** @var User $user */
        $user = $this->user();

        return $user->delegates()->whereIn('username', $this->validated('delegates'))->get();
    }
}
