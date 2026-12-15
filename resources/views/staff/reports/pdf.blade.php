<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Layanan &amp; Helpdesk TALAS BOGOR</title>
    <style>
        body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-size: 11px; color: #10231b; background: #f6f5f0; margin: 0; padding: 20px; }
        .page { max-width: 1100px; margin: 0 auto; background: #ffffff; border: 1px solid #d6ded7; border-top: 4px solid #1b4332; padding: 24px; border-radius: 8px; }
        .actions { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 16px; }
        .btn { padding: 8px 14px; font-size: 12px; font-weight: 700; border-radius: 6px; text-decoration: none; cursor: pointer; border: 1px solid #1b4332; }
        .btn-primary { background: #1b4332; color: #ffffff; }
        .btn-outline { background: #ffffff; color: #1b4332; }
        .header { border-bottom: 2px solid #1b4332; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 16px; color: #10231b; }
        .header p { margin: 4px 0 0; font-size: 11px; color: #3f5249; }
        .kpi-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .kpi-grid td { border: 1px solid #d6ded7; padding: 10px; width: 20%; background: #f8faf8; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #3f5249; font-weight: bold; }
        .kpi-val { font-size: 16px; font-weight: bold; color: #1b4332; margin-top: 3px; }
        h2 { font-size: 12px; color: #10231b; margin: 16px 0 8px; border-left: 3px solid #784f14; padding-left: 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #1b4332; color: #ffffff; text-align: left; padding: 7px; font-size: 10px; }
        table.data td { border: 1px solid #e5ebe6; padding: 6px 7px; font-size: 10px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8faf8; }
        .footer { margin-top: 16px; font-size: 9px; color: #3f5249; text-align: right; border-top: 1px solid #e5ebe6; padding-top: 8px; }
        @media print {
            body { background: #ffffff; padding: 0; }
            .page { border: none; padding: 0; max-width: 100%; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="actions">
            <a href="{{ route('staff.reports.index', request()->query()) }}" class="btn btn-outline">&larr; Kembali ke Laporan</a>
            <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
        </div>

        <div class="header">
            <h1>LAPORAN LAYANAN &amp; HELPDESK TALAS BOGOR</h1>
            <p>{{ $agencyName }} &middot; Periode: {{ $report['filters']['start_date'] }} s.d. {{ $report['filters']['end_date'] }}</p>
        </div>

        <table class="kpi-grid">
            <tr>
                <td><div class="kpi-label">Total Tiket</div><div class="kpi-val">{{ $report['summary']['total_tickets'] }}</div></td>
                <td><div class="kpi-label">Tiket Selesai</div><div class="kpi-val">{{ $report['summary']['completed_tickets'] }}</div></td>
                <td><div class="kpi-label">Rata-rata Respon</div><div class="kpi-val">{{ $report['summary']['avg_response_minutes'] }} mnt</div></td>
                <td><div class="kpi-label">Rata-rata Selesai</div><div class="kpi-val">{{ $report['summary']['avg_resolution_hours'] }} jam</div></td>
                <td><div class="kpi-label">Kepatuhan SLA</div><div class="kpi-val">{{ $report['summary']['sla_compliance_rate'] }}%</div></td>
            </tr>
        </table>

        <h2>Performa Penanganan Bidang / Teknisi</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Nama Bidang / Teknisi</th>
                    <th>Bidang Keahlian</th>
                    <th>Ditugaskan</th>
                    <th>Selesai</th>
                    <th>Rata-rata Selesai</th>
                    <th>Kepatuhan SLA</th>
                    <th>Rating</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['technician_performance'] as $tech)
                    <tr>
                        <td>{{ $tech['name'] }}</td>
                        <td>{{ $tech['specialty'] }}</td>
                        <td>{{ $tech['assigned_count'] }}</td>
                        <td>{{ $tech['resolved_count'] }}</td>
                        <td>{{ $tech['avg_resolution_hours'] !== null ? $tech['avg_resolution_hours'] . ' jam' : '-' }}</td>
                        <td>{{ $tech['sla_compliance'] !== null ? $tech['sla_compliance'] . '%' : '-' }}</td>
                        <td>{{ $tech['avg_rating'] !== null ? $tech['avg_rating'] . '/5' : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Rekapitulasi Daftar Tiket</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>No. Tiket</th>
                    <th>Tanggal</th>
                    <th>Pemohon</th>
                    <th>Unit Kerja</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Pengelola</th>
                    <th>SLA</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['tickets'] as $ticket)
                    <tr>
                        <td>{{ $ticket->ticket_number }}</td>
                        <td>{{ $ticket->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $ticket->requester?->name }}</td>
                        <td>{{ $ticket->department?->code }}</td>
                        <td>{{ $ticket->title }}</td>
                        <td>{{ $ticket->category?->name ?? 'Pertanyaan / Konsultasi' }}</td>
                        <td>{{ strtoupper($ticket->priority) }}</td>
                        <td>{{ \App\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status }}</td>
                        <td>{{ $ticket->assignedTechnician?->user?->name ?? '-' }}</td>
                        <td>{{ $ticket->slaBadge()['label'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="footer">
            Dicetak oleh {{ $generatedBy }} pada {{ now()->format('d/m/Y H:i') }} WIB
        </div>
    </div>
</body>
</html>
