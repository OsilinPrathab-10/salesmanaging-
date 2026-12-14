<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[+]?[0-9\s\-\(\)]{7,20}$/', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'source_platform' => [
                'required',
                Rule::in(['facebook', 'instagram', 'google', 'whatsapp', 'landing_page', 'manual']),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'campaign_name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'device_type' => ['nullable', 'string', 'max:100'],
            'ip' => ['nullable', 'string', 'max:45'],
            'utm_source' => ['nullable', 'string', 'max:255'],
            'utm_medium' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'utm_content' => ['nullable', 'string', 'max:255'],
            'fbclid' => ['nullable', 'string', 'max:255'],
            'lead_source' => ['nullable', 'string', 'max:255'],
            'is_outsource' => ['nullable', 'boolean'],
            'team_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Full name is required',
            'full_name.string' => 'Full name must be a string',
            'phone.required' => 'Phone number is required',
            'phone.regex' => 'Phone number format is invalid',
            'source_platform.required' => 'Source platform is required',
            'source_platform.in' => 'Invalid source platform. Allowed values: facebook, instagram, google, whatsapp, landing_page, manual',
            'description.max' => 'Description cannot exceed 1000 characters',
            'email.email' => 'Email format is invalid',
        ];
    }
}
