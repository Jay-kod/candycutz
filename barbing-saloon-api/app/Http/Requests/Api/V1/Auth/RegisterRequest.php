<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use App\Domain\Identity\Services\ConsentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('email') && is_string($this->email)) {
            $merge['email'] = strtolower(trim($this->email));
        }
        if ($this->has('phone') && is_string($this->phone)) {
            $merge['phone'] = preg_replace('/[\s\-\(\)]+/', '', $this->phone);
        }
        if ($this->has('username') && is_string($this->username)) {
            $merge['username'] = ltrim(strtolower(trim($this->username)), '@');
        }
        if (! empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:7', 'max:20', 'regex:/^\+?[0-9]{7,18}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:50'],
            'terms_accepted' => ['required', 'accepted'],
            'terms_version' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Full name is required.',
            'name.min' => 'Full name must be at least 2 characters.',
            'name.max' => 'Full name must not exceed 100 characters.',
            'username.min' => 'Username must be at least 3 characters.',
            'username.max' => 'Username must not exceed 30 characters.',
            'username.regex' => 'Username may only contain letters, numbers, dashes, and underscores.',
            'username.unique' => 'This username is already taken. Please choose another.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Invalid email address. Please enter a valid email (e.g. name@example.com).',
            'email.regex' => 'Invalid email address. Please include a valid domain (e.g. name@example.com).',
            'email.max' => 'Email address must not exceed 150 characters.',
            'email.unique' => 'This email address is already registered. Please sign in instead.',
            'phone.required' => 'Phone number is required.',
            'phone.min' => 'Invalid phone number. Please enter at least 7 digits.',
            'phone.max' => 'Invalid phone number. Must not exceed 20 digits.',
            'phone.regex' => 'Invalid phone number. Please enter digits only (e.g. +2348012345678).',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
            'terms_accepted.required' => 'Please accept the Terms of Service and Privacy Policy.',
            'terms_accepted.accepted' => 'Please accept the Terms of Service and Privacy Policy.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $submitted = $this->input('terms_version');
                $current = app(ConsentService::class)->currentTermsVersion();

                if (is_string($submitted) && $submitted !== '' && $submitted !== $current) {
                    $validator->errors()->add(
                        'terms_version',
                        'The Terms of Service have changed. Please review and accept the current version.'
                    );
                }
            },
        ];
    }
}
