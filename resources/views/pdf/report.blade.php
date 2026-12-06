<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan {{ $workspace->name }}</title>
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

        .doc-title { text-align: right; }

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

        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }

        table.data th {
            background: #f1f5f9;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #475569;
            padding: 7px 8px;
            text-align: left;
            border-bottom: 1px solid #cbd5e1;
        }

        table.data th.num, table.data td.num { text-align: right; }

        table.data td {
            padding: 7px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        table.data tr.total td {
            border-top: 1.5px solid #0f172a;
            border-bottom: none;
            font-weight: 700;
        }

        .section-title {
            margin-top: 22px;
            font-size: 12px;
            font-weight: 700;
        }

        .section-note {
            margin-top: 3px;
            font-size: 9px;
            color: #64748b;
        }

        .disclosures {
            margin-top: 22px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .disclosures .label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #64748b;
            margin-bottom: 5px;
        }

        .disclosures ul { padding-left: 14px; }

        .disclosures li { font-size: 9.5px; color: #475569; margin-bottom: 3px; }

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
                        {{ $workspace->name }}
                        <small>Laporan keuangan — dibuat melalui UsahaFlow</small>
                    </div>
                </td>
                <td class="doc-title">
                    <h1>LABA &amp; PENGELUARAN</h1>
                    <p>{{ $period->label() }}</p>
                    <p>{{ $period->rangeLabel() }}</p>
                </td>
            </tr>
        </table>

        <table class="meta">
            <tr>
                <td>
                    <div class="label">Workspace</div>
                    <div class="value">{{ $workspace->name }}</div>
                    <div class="label" style="margin-top:8px;">Periode</div>
                    <div class="value">{{ $period->label() }}</div>
                </td>
                <td>
                    <div class="label">Rentang tanggal</div>
                    <div class="value">{{ $period->rangeLabel() }}</div>
                    <div class="label" style="margin-top:8px;">Dibuat</div>
                    <div class="value">{{ $generatedAt->translatedFormat('d M Y H:i') }}</div>
                </td>
            </tr>
        </table>

        <div class="section-title">Ringkasan laba (basis kas)</div>
        <p class="section-note">
            Pendapatan diakui saat invoice lunas pada tanggal pembayaran terakhir, dikurangi retur pada
            invoice lunas, pengeluaran, dan harga pokok penjualan yang tertaut ke invoice tersebut.
        </p>

        <table class="data">
            <thead>
                <tr>
                    <th style="width: 60%;">Komponen</th>
                    <th class="num" style="width: 40%;">Nilai</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Pendapatan invoice lunas</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['paid_revenue']) }}</td>
                </tr>
                <tr>
                    <td>Retur pada invoice lunas ({{ $profit['returns_count'] }} retur)</td>
                    <td class="num">−{{ \App\Support\Formatter::rupiah($profit['returns']) }}</td>
                </tr>
                <tr>
                    <td>Pendapatan bersih</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['revenue']) }}</td>
                </tr>
                <tr>
                    <td>Harga pokok penjualan (neto)</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['cogs']) }}</td>
                </tr>
                <tr>
                    <td>Laba kotor</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['gross_profit']) }}</td>
                </tr>
                <tr>
                    <td>Margin kotor</td>
                    <td class="num">{{ $profit['gross_margin'] }}%</td>
                </tr>
                <tr>
                    <td>Pengeluaran</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['expenses']) }}</td>
                </tr>
                <tr class="total">
                    <td>Laba bersih</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['net_profit']) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="section-title">Pengeluaran per kategori</div>

        <table class="data">
            <thead>
                <tr>
                    <th style="width: 50%;">Kategori</th>
                    <th class="num" style="width: 20%;">Transaksi</th>
                    <th class="num" style="width: 30%;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse (collect($expenses)->filter(fn (array $row): bool => $row['count'] > 0) as $row)
                    <tr>
                        <td>{{ $row['category']->label() }}</td>
                        <td class="num">{{ $row['count'] }}</td>
                        <td class="num">{{ \App\Support\Formatter::rupiah($row['total']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="color: #64748b;">Belum ada pengeluaran pada periode ini.</td>
                    </tr>
                @endforelse
                <tr class="total">
                    <td colspan="2">Total pengeluaran</td>
                    <td class="num">{{ \App\Support\Formatter::rupiah($profit['expenses']) }}</td>
                </tr>
            </tbody>
        </table>

        @if ($profit['missing_cost_items'] > 0 || $profit['missing_return_cost_items'] > 0 || $profit['excluded_returns_count'] > 0)
            <div class="disclosures">
                <div class="label">Catatan dan keterbatasan</div>
                <ul>
                    @if ($profit['missing_cost_items'] > 0)
                        <li>
                            {{ $profit['missing_cost_items'] }} item penjualan tertaut invoice lunas belum memiliki
                            snapshot harga modal. HPP dihitung Rp 0 untuk item tersebut, sehingga margin kotor dapat
                            terlihat lebih tinggi dari sebenarnya.
                        </li>
                    @endif

                    @if ($profit['missing_return_cost_items'] > 0)
                        <li>
                            {{ $profit['missing_return_cost_items'] }} item retur belum memiliki snapshot harga modal.
                            Pengurangan HPP untuk item tersebut dihitung Rp 0, sehingga HPP neto dapat terlihat lebih
                            tinggi dari sebenarnya.
                        </li>
                    @endif

                    @if ($profit['excluded_returns_count'] > 0)
                        <li>
                            {{ $profit['excluded_returns_count'] }} retur senilai
                            {{ \App\Support\Formatter::rupiah($profit['excluded_returns_value']) }} tidak mengurangi
                            pendapatan karena invoice terkait belum lunas. Stok sudah dikembalikan, tetapi pendapatan
                            kasnya belum pernah diakui.
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <div class="footer">
            Laporan ini dihitung langsung dari data workspace aktif pada saat unduhan dibuat. Angka dapat
            berubah bila ada pembayaran, retur, atau pengeluaran baru pada periode yang sama.
        </div>
    </div>
</body>
</html>
