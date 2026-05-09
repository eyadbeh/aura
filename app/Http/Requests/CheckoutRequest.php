<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Guest checkout - no authentication required
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fullName' => ['required', 'string', 'min:3', 'max:255'],
            'phone' => ['required', 'regex:/^01[0-9]{9}$/'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'city' => ['required', 'string', 'in:' . implode(',', $this->getEgyptianCities())],
            'notes' => ['nullable', 'string', 'max:1000'],
            'paymentMethod' => ['required', 'string', 'in:cod,online'],
            'discountCode' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fullName.required' => 'Full name is required.',
            'fullName.min' => 'Full name must be at least 3 characters.',
            'fullName.max' => 'Full name must not exceed 255 characters.',
            'phone.required' => 'Phone number is required.',
            'phone.regex' => 'Phone number must be 11 digits starting with 01 (Egyptian format).',
            'address.required' => 'Address is required.',
            'address.min' => 'Address must be at least 10 characters.',
            'address.max' => 'Address must not exceed 500 characters.',
            'city.required' => 'City is required.',
            'city.in' => 'Please select a valid Egyptian city.',
            'paymentMethod.required' => 'Payment method is required.',
            'paymentMethod.in' => 'Invalid payment method selected.',
        ];
    }

    /**
     * Get the list of Egyptian cities.
     *
     * @return array<int, string>
     */
    protected function getEgyptianCities(): array
    {
        return [
            'Cairo',
            'Alexandria',
            'Giza',
            'Shubra El Kheima',
            'Port Said',
            'Suez',
            'Luxor',
            'Mansoura',
            'El-Mahalla El-Kubra',
            'Tanta',
            'Asyut',
            'Ismailia',
            'Faiyum',
            'Zagazig',
            'Aswan',
            'Damietta',
            'Damanhur',
            'Minya',
            'Beni Suef',
            'Qena',
            'Sohag',
            'Hurghada',
            'Shibin El Kom',
            'Banha',
            'Kafr El Sheikh',
            'Arish',
            'Mallawi',
            '10th of Ramadan City',
            '6th of October City',
            'New Cairo',
        ];
    }
}
