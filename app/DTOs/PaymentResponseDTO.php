<?php

namespace App\DTOs;

class PaymentResponseDTO
{
    public function __construct(
        public bool $success,
        public string $redirectUrl,
        public ?string $transactionId = null,
        public ?string $errorMessage = null
    ) {}
}
