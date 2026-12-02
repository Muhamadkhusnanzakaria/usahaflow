<?php

namespace App\Mail;

use App\Enums\InvoiceReminderKind;
use App\Models\Invoice;
use App\Support\Formatter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice, public InvoiceReminderKind $kind) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengingat: invoice '.$this->invoice->invoice_number.' '.match ($this->kind) {
                InvoiceReminderKind::Upcoming => 'akan jatuh tempo',
                InvoiceReminderKind::Due => 'jatuh tempo hari ini',
                InvoiceReminderKind::Overdue => 'telah jatuh tempo',
            },
        );
    }

    public function content(): Content
    {
        $dueDate = $this->invoice->due_date?->translatedFormat('d F Y') ?? '—';

        [$headline, $intro] = match ($this->kind) {
            InvoiceReminderKind::Upcoming => [
                'Invoice akan segera jatuh tempo',
                'Invoice '.$this->invoice->invoice_number.' akan jatuh tempo pada '.$dueDate.'. Mohon siapkan pembayaran.',
            ],
            InvoiceReminderKind::Due => [
                'Invoice jatuh tempo hari ini',
                'Invoice '.$this->invoice->invoice_number.' jatuh tempo hari ini. Mohon segera lakukan pembayaran.',
            ],
            InvoiceReminderKind::Overdue => [
                'Invoice telah jatuh tempo',
                'Invoice '.$this->invoice->invoice_number.' telah melewati tanggal jatuh tempo '.$dueDate.'. Mohon segera lakukan pembayaran.',
            ],
        };

        return new Content(
            view: 'emails.invoice-reminder',
            with: [
                'workspaceName' => $this->invoice->workspace->name,
                'clientName' => $this->invoice->client_name,
                'invoiceNumber' => $this->invoice->invoice_number,
                'kindLabel' => $this->kind->label(),
                'headline' => $headline,
                'intro' => $intro,
                'dueDate' => $dueDate,
                'total' => Formatter::rupiah($this->invoice->total),
                'balanceDue' => Formatter::rupiah($this->invoice->balanceDue()),
                'publicUrl' => $this->invoice->publicUrl(),
                'pdfUrl' => $this->invoice->publicPdfUrl(),
            ],
        );
    }
}
