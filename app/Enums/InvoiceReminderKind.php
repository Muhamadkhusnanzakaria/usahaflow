<?php

namespace App\Enums;

enum InvoiceReminderKind: string
{
    case Upcoming = 'upcoming';
    case Due = 'due';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Akan jatuh tempo',
            self::Due => 'Jatuh tempo hari ini',
            self::Overdue => 'Telah jatuh tempo',
        };
    }
}
