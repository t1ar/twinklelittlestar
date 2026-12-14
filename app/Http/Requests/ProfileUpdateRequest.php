<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\ProfileMediaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('username') && is_string($this->input('username'))) {
            $cleaned = preg_replace('/^(?:u\/|@)+/i', '', trim($this->input('username'))) ?? '';
            $this->merge(['username' => $cleaned]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currentUsername = $this->user()?->username;
        $submittedUsername = $this->input('username');
        $usernameRules = ['sometimes', 'required', 'string', 'max:50'];

        if ($submittedUsername !== $currentUsername) {
            $usernameRules = [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:'.User::USERNAME_REGEX,
            ];
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => $usernameRules,
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'bio' => ['nullable', 'string', 'max:300'],
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'User tag must start with a letter or number and contain only letters, numbers, underscores, and hyphens (e.g., star_gazer).',
        ];
    }
}
