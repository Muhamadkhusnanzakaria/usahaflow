<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Planning = 'planning';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'Perencanaan',
            self::Active => 'Berjalan',
            self::OnHold => 'Ditunda',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Badge tone used by the Blade status badge component.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Planning => 'neutral',
            self::Active => 'brand',
            self::OnHold => 'warning',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Projects in these states are considered open work.
     *
     * @return list<self>
     */
    public static function openStates(): array
    {
        return [self::Planning, self::Active, self::OnHold];
    }
}
