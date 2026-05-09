<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends FormRequest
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
        $couponId = $this->route('coupon');

        return [
            'code' => [
                'required',
                'string',
                'min:4',
                'max:20',
                'regex:/^[a-zA-Z0-9]+$/',
                Rule::unique('coupons', 'code')->ignore($couponId)
            ],
            'discount_percent' => [
                'required',
                'integer',
                'min:1',
                'max:100'
            ],
            'expires_at' => [
                'nullable',
                'date',
                'after:today'
            ],
            'is_active' => [
                'boolean'
            ],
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
            'code.required' => 'Discount code is required.',
            'code.string' => 'Discount code must be a valid text string.',
            'code.min' => 'Discount code must be at least 4 characters.',
            'code.max' => 'Discount code must not exceed 20 characters.',
            'code.regex' => 'Discount code must be alphanumeric (letters and numbers only).',
            'code.unique' => 'A discount code with this code already exists.',
            'discount_percent.required' => 'Discount percentage is required.',
            'discount_percent.integer' => 'Discount percentage must be a whole number.',
            'discount_percent.min' => 'Discount percentage must be at least 1.',
            'discount_percent.max' => 'Discount percentage must not exceed 100.',
            'expires_at.date' => 'Expiration date must be a valid date.',
            'expires_at.after' => 'Expiration date must be in the future.',
            'is_active.boolean' => 'Active status must be true or false.',
        ];
    }
}
