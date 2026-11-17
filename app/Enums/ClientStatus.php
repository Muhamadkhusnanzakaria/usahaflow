<?php

namespace App\Enums;

enum ClientStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Archived => 'Diarsipkan',
        };
    }

    public function isArchived(): bool
    {
        return $this === self::Archived;
    }
}
