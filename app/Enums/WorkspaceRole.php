<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Admin',
            self::Member => 'Anggota',
        };
    }

    public function canManageWorkspace(): bool
    {
        return $this !== self::Member;
    }

    public function canDeleteClients(): bool
    {
        return $this !== self::Member;
    }

    public function canDeleteProjects(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Financial mutations (invoices, payments) are limited to owner and admin.
     */
    public function canManageInvoices(): bool
    {
        return $this !== self::Member;
    }
}
