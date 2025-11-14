<?php

namespace App\Clients;

use App\DTOs\Auth\SendEmailDTO;

class NotificationServiceClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('services.notification_service_url');
        // $this->baseUrl = 'http://127.0.0.1:8001';
    }

    public function sendEmail(SendEmailDTO $sendEmailDTO): bool
    {
        $response = $this->request(
            'POST',
            '/api/sibling-server/send-email',
            $sendEmailDTO->toSnakeCaseArray()
        );

        return $response['status'] === 200;
    }
}

