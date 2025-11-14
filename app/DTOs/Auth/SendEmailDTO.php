<?php

namespace App\DTOs\Auth;

use App\DTOs\BaseDTO;

class SendEmailDTO extends BaseDTO
{
    /**
     * @property string $to
     * @property string $subject
     * @property string $message
     * @property string $recipient_name
     * @property string $template_type
     * @property array $template_data
     * @property string $reference_id

     */
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly ?string $message = null,
        public readonly ?string $recipient_name = null,
        public readonly ?string $template_type = null,
        public readonly ?array $template_data = null,
        public readonly ?string $reference_id = null
    ) {
    }

    public static function getValidationRules(): array
    {
        return [
            'email' => 'required|email'
        ];
    }
}

