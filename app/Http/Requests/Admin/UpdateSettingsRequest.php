<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_phone' => [
                'nullable',
                'string',
                'regex:/^01[0-9]{9}$/'
            ],
            'contact_email' => [
                'nullable',
                'email:rfc',
                'regex:/^[^\s@]+@[^\s@]+\.[^\s@]+$/',
                'max:255'
            ],
            'facebook_url' => [
                'nullable',
                'url',
                'max:500'
            ],
            'instagram_url' => [
                'nullable',
                'url',
                'max:500'
            ],
            'tiktok_url' => [
                'nullable',
                'url',
                'max:500'
            ],
            'shipping_fee' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999.99'
            ],
            'free_shipping_threshold' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999.99'
            ],
            'cod_enabled' => [
                'boolean'
            ],
            'online_payment_enabled' => [
                'boolean'
            ],
            // City-specific fees are validated manually in the controller
            'city_fees' => ['nullable', 'array'],
            'city_fees.*' => ['nullable', 'string', 'max:100'],
            'city_costs' => ['nullable', 'array'],
            'city_costs.*' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_phone.regex' => 'Contact phone must be a valid Egyptian phone number (11 digits starting with 01).',
            'contact_email.email' => 'Contact email must be a valid email address.',
            'contact_email.regex' => 'Contact email must include a valid domain name.',
            'contact_email.max' => 'Contact email must not exceed 255 characters.',
            'facebook_url.url' => 'Facebook URL must be a valid URL.',
            'facebook_url.max' => 'Facebook URL must not exceed 500 characters.',
            'instagram_url.url' => 'Instagram URL must be a valid URL.',
            'instagram_url.max' => 'Instagram URL must not exceed 500 characters.',
            'tiktok_url.url' => 'TikTok URL must be a valid URL.',
            'tiktok_url.max' => 'TikTok URL must not exceed 500 characters.',
            'shipping_fee.numeric' => 'Shipping fee must be a valid number.',
            'shipping_fee.min' => 'Shipping fee must be at least 0.',
            'shipping_fee.max' => 'Shipping fee must not exceed 9999.99.',
            'free_shipping_threshold.numeric' => 'Free shipping threshold must be a valid number.',
            'free_shipping_threshold.min' => 'Free shipping threshold must be at least 0.',
            'free_shipping_threshold.max' => 'Free shipping threshold must not exceed 999999.99.',
            'cod_enabled.boolean' => 'COD enabled must be true or false.',
            'online_payment_enabled.boolean' => 'Online payment enabled must be true or false.',
            'city_costs.*.numeric' => 'City shipping fee must be a valid number.',
            'city_costs.*.min' => 'City shipping fee must be at least 0.',
        ];
    }
}
