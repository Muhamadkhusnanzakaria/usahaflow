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

    /**
     * Sharing a client's invoice history exposes financial data, so it follows
     * the same owner/admin rule as invoices.
     */
    public function canShareClientPortal(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Bulk client imports write many records at once, so only owner and admin
     * may run them.
     */
    public function canImportClients(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Bulk project imports write many records at once, so only owner and admin
     * may run them.
     */
    public function canImportProjects(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Bulk invoice imports create financial documents in one action, so only
     * owner and admin may run them.
     */
    public function canImportInvoices(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Products are master data, but removing them is owner/admin only like
     * projects and clients.
     */
    public function canDeleteProducts(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Expenses are financial records, so mutations follow the invoice rule:
     * every member can view them, but only owner and admin can change them.
     */
    public function canManageExpenses(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Report downloads expose the same financial figures as the report page,
     * but bulk export follows the other workspace export routes and is limited
     * to owner and admin.
     */
    public function canExportReports(): bool
    {
        return $this !== self::Member;
    }

    /**
     * Voiding an uninvoiced sale is a financial correction, so it follows the
     * invoice rule: owner and admin only.
     */
    public function canVoidSales(): bool
    {
        return $this !== self::Member;
    }
}
