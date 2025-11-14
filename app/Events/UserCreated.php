<?php

namespace App\Events;

use App\Events\AbstractAuditableEvent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserCreated extends AbstractAuditableEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public array $user,
        array $actorData,
        array $metadata = []
    ) {
        parent::__construct(
            actorData: $actorData, 
            oldValues: null, 
            newValues: $user, 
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
        return 'CREATE';
    }

    public function getResourceId(): string
    {
        return (string)($this->user['id'] ?? '');
    }

    public function getOldValues(): ?array
    {
        return [];
    }
}
