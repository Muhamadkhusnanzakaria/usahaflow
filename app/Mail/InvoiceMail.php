<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Support\Formatter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invoice '.$this->invoice->invoice_number.' dari '.$this->invoice->workspace->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice',
            with: [
                'workspaceName' => $this->invoice->workspace->name,
                'clientName' => $this->invoice->client_name,
                'invoiceNumber' => $this->invoice->invoice_number,
                'total' => Formatter::rupiah($this->invoice->total),
                'balanceDue' => Formatter::rupiah($this->invoice->balanceDue()),
                'issueDate' => $this->invoice->issue_date?->translatedFormat('d F Y') ?? '—',
                'dueDate' => $this->invoice->due_date?->translatedFormat('d F Y') ?? '—',
                'publicUrl' => $this->invoice->publicUrl(),
                'pdfUrl' => $this->invoice->publicPdfUrl(),
            ],
        );
    }
}
