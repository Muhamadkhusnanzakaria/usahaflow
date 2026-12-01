<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Canceled = 'canceled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Masa Coba',
            self::Active => 'Aktif',
            self::PastDue => 'Menunggu Pembayaran',
            self::Canceled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Trialing => 'warning',
            self::Active => 'success',
            self::PastDue => 'warning',
            self::Canceled => 'neutral',
            self::Expired => 'danger',
        };
    }

    /**
     * Statuses that still grant the plan's entitlements.
     *
     * @return list<self>
     */
    public static function accessGranting(): array
    {
        return [self::Trialing, self::Active];
    }

    public function grantsAccess(): bool
    {
        return in_array($this, self::accessGranting(), true);
    }
}
