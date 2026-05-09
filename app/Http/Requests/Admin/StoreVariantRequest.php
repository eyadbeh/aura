<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVariantRequest extends FormRequest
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
        $productId = $this->route('product') ?? $this->input('product_id');

        return [
            'product_id' => ['required', 'exists:products,id'],
            'size' => [
                'required',
                'string',
                Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL']),
            ],
            'color' => ['required', 'string', 'max:50'],
            'stock' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Product ID is required.',
            'product_id.exists' => 'The selected product does not exist.',
            'size.required' => 'Variant size is required.',
            'size.in' => 'Variant size must be one of: XS, S, M, L, XL, XXL.',
            'color.required' => 'Variant color is required.',
            'color.max' => 'Variant color must not exceed 50 characters.',
            'stock.required' => 'Variant stock is required.',
            'stock.integer' => 'Variant stock must be an integer.',
            'stock.min' => 'Variant stock must be a non-negative value.',
        ];
    }
}
