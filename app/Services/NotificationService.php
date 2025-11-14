<?php

namespace App\Services;

use App\Clients\NotificationServiceClient;
use App\DTOs\Auth\SendEmailDTO;
class NotificationService
{
    public function __construct(
        private NotificationServiceClient $notificationClient
    ) {
    }

    public function sendEmail(SendEmailDTO $sendEmailDTO): bool
    {
        return $this->notificationClient->sendEmail($sendEmailDTO);
    }
}

