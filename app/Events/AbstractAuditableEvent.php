<?php

namespace App\Events;

use App\Contracts\AuditableEventInterface;

abstract class AbstractAuditableEvent implements AuditableEventInterface
{
    public function __construct(
        protected array $actorData,
        protected ?array $oldValues = null,
        protected ?array $newValues = null,
        protected array $metadata = [],
        protected ?string $screen = null,
        protected ?string $screenAr = null,
        protected ?string $section = null,
        protected ?string $sectionAr = null
    ) {}

    public function getActorData(): array
    {
        return $this->actorData;
    }

    public function getOldValues(): ?array
    {
        return $this->oldValues;
    }

    public function getNewValues(): ?array
    {
        return $this->newValues;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getScreen(): ?string
    {
        return $this->screen;
    }

    public function getScreenAr(): ?string
    {
        return $this->screenAr;
    }

    public function getSection(): ?string
    {
        return $this->section;
    }

    public function getSectionAr(): ?string
    {
        return $this->sectionAr;
    }

    abstract public function getResourceType(): string;
    abstract public function getAction(): string;
    abstract public function getResourceId(): string;
}


