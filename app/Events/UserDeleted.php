<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserDeleted extends AbstractAuditableEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $userId,
        public array $deletedUserData,
        array $actorData,
        array $metadata = []
    ) {
        parent::__construct(
            actorData: $actorData, 
            oldValues: $deletedUserData, 
            newValues: null, 
            metadata: $metadata,
            screen: 'Dashboard Users',
            screenAr: 'لوحة تحكم المستخدمين',
            section: 'Users Table',
            sectionAr: 'جدول المستخدمين'
        );
    }


    public function getResourceType(): string
    {
        return 'user_management';
    }

    public function getAction(): string
    {
        return 'DELETE';
    }

    public function getResourceId(): string
    {
        return (string)$this->userId;
    }

    public function getNewValues(): ?array
    {
        return [];
    }

}
