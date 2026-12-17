<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessSettingsRequest extends FormRequest
{
    /**
     * Only a logged-in user can change settings, and only their own (the controller
     * always works on the logged-in user, never on an id from the request).
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['nullable', 'string', 'max:255'],
            'business_address' => ['nullable', 'string', 'max:1000'],
            'payment_notes' => ['nullable', 'string', 'max:2000'],
            // JPG or PNG only, checked on the real file content. SVG is refused. max is in KB (1 MB).
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.image' => 'The logo must be a JPG or PNG image.',
            'logo.mimes' => 'The logo must be a JPG or PNG image.',
            'logo.max' => 'The logo must not be larger than 1 MB.',
            'logo.uploaded' => 'The logo could not be uploaded. Please try a file up to 1 MB.',
        ];
    }
}
