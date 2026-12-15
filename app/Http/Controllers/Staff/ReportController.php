<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Services\ReportAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportAnalyticsService $analytics): View
    {
        $report = $analytics->buildReport($request->only(['start_date', 'end_date', 'department_id', 'category_id']));
        $departments = Department::query()->orderBy('name')->get();
        $categories = Category::query()->orderBy('sort_order')->get();

        return view('staff.reports.index', compact('report', 'departments', 'categories'));
    }

    public function exportPdf(Request $request, ReportAnalyticsService $analytics): Response
    {
        $report = $analytics->buildReport($request->only(['start_date', 'end_date', 'department_id', 'category_id']));
        $agencyName = SystemSetting::getValue('agency_name', 'Dinas Komunikasi dan Informatika Kabupaten Bogor');
        $generatedBy = $request->user()->name;

        return response()->view('staff.reports.pdf', compact('report', 'agencyName', 'generatedBy'));
    }

    public function exportExcel(Request $request, ReportAnalyticsService $analytics): StreamedResponse
    {
        $report = $analytics->buildReport($request->only(['start_date', 'end_date', 'department_id', 'category_id']));
        $filename = 'laporan-talas-helpdesk-'.$report['filters']['start_date'].'-sd-'.$report['filters']['end_date'].'.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM agar Excel membaca karakter Indonesia & pemisah kolom dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN LAYANAN & HELPDESK TALAS BOGOR']);
            fputcsv($out, ['Periode', $report['filters']['start_date'].' s.d. '.$report['filters']['end_date']]);
            fputcsv($out, []);

            fputcsv($out, ['Metrik Utama', 'Nilai']);
            fputcsv($out, ['Total Tiket Masuk', $report['summary']['total_tickets']]);
            fputcsv($out, ['Tiket Selesai (Resolved/Closed)', $report['summary']['completed_tickets']]);
            fputcsv($out, ['Tiket Aktif', $report['summary']['active_tickets']]);
            fputcsv($out, ['Rata-rata Waktu Respon (Menit)', $report['summary']['avg_response_minutes']]);
            fputcsv($out, ['Rata-rata Waktu Penyelesaian (Jam)', $report['summary']['avg_resolution_hours']]);
            fputcsv($out, ['Kepatuhan SLA (%)', $report['summary']['sla_compliance_rate'].'%']);
            fputcsv($out, ['Tiket Melewati SLA', $report['summary']['sla_breached_count']]);
            fputcsv($out, []);

            fputcsv($out, ['PERFORMA PENANGANAN PETUGAS / TEKNISI']);
            fputcsv($out, ['Nama Teknisi', 'Bidang Keahlian', 'Total Ditugaskan', 'Selesai', 'Rata-rata Selesai (Jam)', 'Kepatuhan SLA (%)', 'Rating Rata-rata']);
            foreach ($report['technician_performance'] as $tech) {
                fputcsv($out, [
                    $tech['name'],
                    $tech['specialty'],
                    $tech['assigned_count'],
                    $tech['resolved_count'],
                    $tech['avg_resolution_hours'] ?? '-',
                    $tech['sla_compliance'] !== null ? $tech['sla_compliance'].'%' : '-',
                    $tech['avg_rating'] ?? '-',
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['DAFTAR DETAIL TIKET']);
            fputcsv($out, [
                'Nomor Tiket',
                'Tanggal Pengajuan',
                'Pemohon',
                'Instansi / Unit Kerja',
                'Judul Laporan',
                'Jenis',
                'Kategori',
                'Prioritas',
                'Status',
                'Petugas Penanggung Jawab',
                'Status SLA',
                'Rating',
            ]);

            foreach ($report['tickets'] as $ticket) {
                fputcsv($out, [
                    $ticket->ticket_number,
                    $ticket->created_at?->format('Y-m-d H:i'),
                    $ticket->requester?->name,
                    $ticket->department?->name,
                    $ticket->title,
                    $ticket->typeLabel(),
                    $ticket->category?->name ?? 'Pertanyaan / Konsultasi',
                    Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority,
                    Ticket::STATUSES[$ticket->status] ?? $ticket->status,
                    $ticket->assignedTechnician?->user?->name ?? 'Belum ditugaskan',
                    $ticket->slaBadge()['label'],
                    $ticket->rating?->score ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
