<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #0f172a;
            line-height: 1.45;
        }

        .doc { padding: 24px 28px; }

        .header {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
        }

        .brand {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .brand small {
            display: block;
            font-size: 9px;
            font-weight: 400;
            color: #64748b;
            margin-top: 2px;
        }

        .doc-title {
            text-align: right;
        }

        .doc-title h1 {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        .doc-title p { color: #64748b; font-size: 10px; margin-top: 3px; }

        .meta { width: 100%; margin-top: 16px; }

        .meta td { vertical-align: top; width: 50%; padding-bottom: 12px; }

        .meta .label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #64748b;
            margin-bottom: 3px;
        }

        .meta .value { font-size: 11px; }

        .status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .status-draft { background: #e2e8f0; color: #475569; }
        .status-issued { background: #dbeafe; color: #1d4ed8; }
        .status-partially_paid { background: #fef3c7; color: #b45309; }
        .status-paid { background: #dcfce7; color: #15803d; }

        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }

        table.items th {
            background: #f1f5f9;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #475569;
            padding: 7px 8px;
            text-align: left;
            border-bottom: 1px solid #cbd5e1;
        }

        table.items th.num, table.items td.num { text-align: right; }

        table.items td {
            padding: 7px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .totals { width: 45%; margin-top: 10px; margin-left: auto; }

        .totals td { padding: 4px 0; font-size: 11px; }

        .totals .row-label { color: #64748b; }
        .totals .row-value { text-align: right; font-weight: 600; }

        .totals tr.grand td {
            border-top: 1.5px solid #0f172a;
            padding-top: 7px;
            font-size: 13px;
            font-weight: 700;
        }

        .notes {
            margin-top: 18px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .notes .label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #64748b;
            margin-bottom: 3px;
        }

        .footer {
            margin-top: 26px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            font-size: 8.5px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="doc">
        <table class="header">
            <tr>
                <td>
                    <div class="brand">
                        {{ $invoice->workspace->name }}
                        <small>Invoice — dibuat melalui UsahaFlow</small>
                    </div>
                </td>
                <td class="doc-title">
                    <h1>INVOICE</h1>
                    <p>{{ $invoice->invoice_number }}</p>
                    <p><span class="status status-{{ $invoice->status->value }}">{{ $invoice->status->label() }}</span></p>
                </td>
            </tr>
        </table>

        <table class="meta">
            <tr>
                <td>
                    <div class="label">Ditagihkan kepada</div>
                    <div class="value">
                        <strong>{{ $invoice->client_name }}</strong><br>
                        @if ($invoice->client_address) {{ $invoice->client_address }}<br> @endif
                        @if ($invoice->client_email) {{ $invoice->client_email }}<br> @endif
                        @if ($invoice->client_phone) {{ $invoice->client_phone }} @endif
                    </div>
                </td>
                <td>
                    <div class="label">Tanggal penerbitan</div>
                    <div class="value">{{ $invoice->issue_date ? \Illuminate\Support\Carbon::parse($invoice->issue_date)->translatedFormat('d M Y') : '—' }}</div>
                    <div class="label" style="margin-top:8px;">Jatuh tempo</div>
                    <div class="value">{{ $invoice->due_date ? \Illuminate\Support\Carbon::parse($invoice->due_date)->translatedFormat('d M Y') : '—' }}</div>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 50%;">Deskripsi</th>
                    <th class="num" style="width: 12%;">Jumlah</th>
                    <th class="num" style="width: 19%;">Harga satuan</th>
                    <th class="num" style="width: 19%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="num">{{ \App\Support\Money::trim((string) $item->quantity) }}</td>
                        <td class="num">Rp {{ \App\Support\Formatter::money($item->unit_price) }}</td>
                        <td class="num"><strong>Rp {{ \App\Support\Formatter::money($item->line_total) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td class="row-label">Subtotal</td>
                <td class="row-value">Rp {{ \App\Support\Formatter::money($invoice->subtotal) }}</td>
            </tr>
            <tr>
                <td class="row-label">Pajak ({{ \App\Support\Money::trim((string) $invoice->tax_rate) }}%)</td>
                <td class="row-value">Rp {{ \App\Support\Formatter::money($invoice->tax_amount) }}</td>
            </tr>
            <tr class="grand">
                <td>Total</td>
                <td>Rp {{ \App\Support\Formatter::money($invoice->total) }}</td>
            </tr>
            @if ($invoice->status !== \App\Enums\InvoiceStatus::Draft)
                <tr>
                    <td class="row-label">Sudah dibayar</td>
                    <td class="row-value">Rp {{ \App\Support\Formatter::money($invoice->paid_amount) }}</td>
                </tr>
                <tr class="grand">
                    <td>Sisa tagihan</td>
                    <td>Rp {{ \App\Support\Formatter::money($invoice->balanceDue()) }}</td>
                </tr>
            @endif
        </table>

        @if ($invoice->notes)
            <div class="notes">
                <div class="label">Catatan</div>
                {{ $invoice->notes }}
            </div>
        @endif

        <div class="footer">
            Dokumen ini dihasilkan otomatis pada {{ now()->translatedFormat('d M Y, H:i') }} dari workspace
            {{ $invoice->workspace->name }} (UsahaFlow). Nomor invoice {{ $invoice->invoice_number }} bersifat unik
            dan tidak dapat digunakan ulang.
        </div>
    </div>
</body>
</html>
