<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Due-date reminders
    |--------------------------------------------------------------------------
    |
    | Issued and partially paid invoices can be reminded automatically. A
    | reminder is sent shortly before the due date, on the due date itself, and
    | then every N days while the invoice stays overdue.
    |
    */

    'reminders' => [

        'enabled' => (bool) env('INVOICE_REMINDERS_ENABLED', true),

        'days_before' => max(0, (int) env('INVOICE_REMINDER_DAYS_BEFORE', 3)),

        'overdue_interval_days' => max(1, (int) env('INVOICE_REMINDER_OVERDUE_INTERVAL_DAYS', 7)),

    ],

];
