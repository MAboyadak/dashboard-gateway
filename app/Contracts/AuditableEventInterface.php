<?php

namespace App\Contracts;

interface AuditableEventInterface
{
    public function getResourceType(): string;   // must match config('audit.resources')
    public function getAction(): string;         // must match defined actions for resource
    public function getResourceId(): string;

    public function getActorData(): array;       // ['id','role','store_id','branch_ids'...]
    public function getOldValues(): ?array;
    public function getNewValues(): ?array;
    public function getMetadata(): array;        // event-specific context
    
    public function getScreen(): ?string;          // page where the action occurred
    public function getScreenAr(): ?string;        // Arabic page name
    public function getSection(): ?string;       // section within the screen
    public function getSectionAr(): ?string;     // Arabic section name within the screen
}