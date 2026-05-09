<?php

namespace App\DTOs;

class CheckoutDTO
{
    public function __construct(
        public string $fullName,
        public string $phone,
        public string $address,
        public string $city,
        public ?string $notes,
        public string $paymentMethod,
        public ?string $discountCode = null
    ) {}
}
