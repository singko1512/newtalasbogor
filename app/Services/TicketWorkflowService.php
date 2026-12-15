<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Rating;
use App\Models\Subcategory;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketHistory;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketWorkflowService
{
    public function __construct(
        private readonly TicketNumberGeneratorService $numberGenerator,
        private readonly SlaCalculatorService $slaCalculator,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function createTicket(User $requester, array $data, array $uploadedFiles = [], ?string $ipAddress = null): Ticket
    {
        $categoryId = ! empty($data['category_id']) ? (int) $data['category_id'] : null;
        $subcategoryId = ($categoryId !== null && isset($data['subcategory_id']) && $data['subcategory_id'] !== '')
            ? (int) $data['subcategory_id']
            : null;

        $targetTechnician = $categoryId !== null
            ? $this->resolveTargetTechnician($categoryId, $subcategoryId)
            : null;

        $ticket = DB::transaction(function () use ($requester, $data, $uploadedFiles, $ipAddress, $targetTechnician, $categoryId, $subcategoryId): Ticket {
            $now = now();
            $priority = ! empty($data['urgency']) ? (string) $data['urgency'] : Ticket::PRIORITY_MEDIUM;
            $dueDates = $this->slaCalculator->calculateDueDates($priority, $now);

            $ticket = Ticket::query()->create([
                'ticket_number' => $this->numberGenerator->generate(),
                'user_id' => $requester->id,
                'department_id' => $requester->department_id ?? $data['department_id'],
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'assigned_technician_id' => $targetTechnician?->id,
                'title' => $data['title'],
                'ticket_type' => $data['ticket_type'],
                'location_detail' => $data['location_detail'] ?? null,
                'urgency' => $priority,
                'priority' => $priority,
                'status' => $targetTechnician ? Ticket::STATUS_ASSIGNED : Ticket::STATUS_OPEN,
                'description' => $data['description'],
                'is_verified' => false,
                'response_due_at' => $dueDates['response_due_at'],
                'resolution_due_at' => $dueDates['resolution_due_at'],
            ]);

            $this->storeAttachments($ticket, $requester, $uploadedFiles);

            $this->recordHistory(
                $ticket,
                $requester,
                'created',
                'status',
                null,
                Ticket::STATUS_OPEN,
                "Tiket {$ticket->ticket_number} diajukan oleh {$requester->name}.",
                $ipAddress
            );

            if ($targetTechnician) {
                TicketAssignment::query()->create([
                    'ticket_id' => $ticket->id,
                    'technician_id' => $targetTechnician->id,
                    'assigned_by' => $requester->id,
                    'assignment_type' => 'auto',
                    'notes' => "Penugasan otomatis sesuai kategori layanan ({$targetTechnician->specialty}).",
                    'assigned_at' => $now,
                    'is_current' => true,
                ]);

                $this->recordHistory(
                    $ticket,
                    $requester,
                    'assigned',
                    'assigned_technician_id',
                    null,
                    (string) $targetTechnician->id,
                    "Tiket otomatis ditugaskan ke {$targetTechnician->user->name} ({$targetTechnician->specialty}).",
                    $ipAddress
                );
            }

            return $ticket;
        });

        $this->notifications->notifyUser(
            $requester,
            'ticket_created',
            "Tiket {$ticket->ticket_number} Berhasil Dibuat",
            $targetTechnician
                ? "Laporan \"{$ticket->title}\" telah otomatis diteruskan ke bidang {$targetTechnician->user->name}."
                : "Laporan \"{$ticket->title}\" telah masuk ke antrean Helpdesk Kominfo.",
            $ticket,
            route('pegawai.tickets.show', $ticket)
        );

        if ($targetTechnician?->user) {
            $this->notifications->notifyUser(
                $targetTechnician->user,
                'ticket_assigned',
                "Tugas Baru Bidang: {$ticket->ticket_number}",
                "{$requester->name} mengajukan tiket \"{$ticket->title}\" yang otomatis masuk ke bidang Anda.",
                $ticket,
                route('staff.tickets.show', $ticket)
            );
        }

        $this->notifications->notifyStaff(
            'new_ticket',
            "Tiket Baru: {$ticket->ticket_number}",
            "{$requester->name} mengajukan tiket \"{$ticket->title}\".",
            $ticket,
            route('staff.tickets.show', $ticket),
            excludeUserId: $targetTechnician?->user_id
        );

        if (in_array($ticket->priority, [Ticket::PRIORITY_HIGH, Ticket::PRIORITY_CRITICAL], true)) {
            $this->notifications->notifyStaff(
                'high_priority_ticket',
                "Prioritas Tinggi: {$ticket->ticket_number}",
                "Tiket \"{$ticket->title}\" memiliki urgensi {$ticket->urgencyLabel()} dan membutuhkan perhatian segera.",
                $ticket,
                route('staff.tickets.show', $ticket)
            );
        }

        return $ticket;
    }

    /**
     * Tentukan admin bidang pengelola otomatis berdasarkan subkategori atau kategori layanan.
     */
    private function resolveTargetTechnician(int $categoryId, ?int $subcategoryId = null): ?Technician
    {
        $specialty = null;

        if ($subcategoryId !== null) {
            $specialty = Subcategory::query()->find($subcategoryId)?->default_specialty;
        }

        if (! $specialty) {
            $category = Category::query()->with(['subcategories' => fn ($q) => $q->active()->orderBy('id')])->find($categoryId);
            if ($category) {
                $specialty = match ($category->slug) {
                    'siklus-pengembangan-aplikasi',
                    'perubahan-website-aplikasi',
                    'perubahan-operator',
                    'email-bogorkab' => 'Aplikasi Informatika',
                    'permohonan-website-aplikasi',
                    'pemulihan-website',
                    'domain-bogorkab',
                    'domain-desa-id' => 'Infrastruktur & Jaringan',
                    'penutupan-domain',
                    'pengaktifan-domain' => 'Keamanan Informasi & Persandian',
                    default => $category->subcategories->first()?->default_specialty,
                };
            }
        }

        if (! $specialty) {
            return null;
        }

        return Technician::query()
            ->available()
            ->with('user')
            ->where('specialty', $specialty)
            ->withCount('activeTickets')
            ->orderBy('active_tickets_count')
            ->orderBy('id')
            ->first();
    }

    public function verifyTicket(Ticket $ticket, User $staff, ?string $priority = null, ?string $notes = null, ?string $ipAddress = null): Ticket
    {
        DB::transaction(function () use ($ticket, $staff, $priority, $notes, $ipAddress): void {
            $oldPriority = $ticket->priority;
            $targetPriority = $priority ?: $ticket->priority;

            $updates = [
                'is_verified' => true,
                'verified_by' => $staff->id,
                'verified_at' => now(),
                'first_response_at' => $ticket->first_response_at ?? now(),
            ];

            if ($targetPriority !== $oldPriority) {
                $dueDates = $this->slaCalculator->calculateDueDates(
                    $targetPriority,
                    $ticket->created_at,
                    $ticket->sla_paused_minutes
                );
                $updates['priority'] = $targetPriority;
                $updates['response_due_at'] = $dueDates['response_due_at'];
                $updates['resolution_due_at'] = $dueDates['resolution_due_at'];
            }

            $ticket->update($updates);

            $desc = "Tiket diverifikasi oleh {$staff->name}".($notes ? " ({$notes})" : '.');
            $this->recordHistory($ticket, $staff, 'verified', 'is_verified', '0', '1', $desc, $ipAddress);

            if ($targetPriority !== $oldPriority) {
                $this->recordHistory(
                    $ticket,
                    $staff,
                    'priority_changed',
                    'priority',
                    $oldPriority,
                    $targetPriority,
                    "Prioritas diubah dari {$oldPriority} menjadi {$targetPriority} saat verifikasi.",
                    $ipAddress
                );
            }
        });

        $ticket->refresh();

        $this->notifications->notifyUser(
            $ticket->requester,
            'ticket_verified',
            "Tiket {$ticket->ticket_number} Diverifikasi",
            "Laporan Anda telah diverifikasi oleh petugas {$staff->name}.",
            $ticket,
            route('pegawai.tickets.show', $ticket)
        );

        return $ticket;
    }

    public function updatePriority(Ticket $ticket, User $staff, string $newPriority, ?string $ipAddress = null): Ticket
    {
        $oldPriority = $ticket->priority;
        if ($oldPriority === $newPriority) {
            return $ticket;
        }

        DB::transaction(function () use ($ticket, $staff, $oldPriority, $newPriority, $ipAddress): void {
            $dueDates = $this->slaCalculator->calculateDueDates(
                $newPriority,
                $ticket->created_at,
                $ticket->sla_paused_minutes
            );

            $ticket->update([
                'priority' => $newPriority,
                'response_due_at' => $dueDates['response_due_at'],
                'resolution_due_at' => $dueDates['resolution_due_at'],
                'sla_warning_notified_at' => null,
                'sla_breach_notified_at' => null,
            ]);

            $this->recordHistory(
                $ticket,
                $staff,
                'priority_changed',
                'priority',
                $oldPriority,
                $newPriority,
                "Prioritas diubah dari {$oldPriority} menjadi {$newPriority} oleh {$staff->name}.",
                $ipAddress
            );
        });

        $ticket->refresh();

        if (in_array($newPriority, [Ticket::PRIORITY_HIGH, Ticket::PRIORITY_CRITICAL], true)) {
            $this->notifications->notifyStaff(
                'high_priority_ticket',
                "Eskalasi Prioritas: {$ticket->ticket_number}",
                "Prioritas tiket \"{$ticket->title}\" dinaikkan menjadi ".strtoupper($newPriority).'.',
                $ticket,
                route('staff.tickets.show', $ticket),
                excludeUserId: $staff->id
            );
        }

        return $ticket;
    }

    public function assignTechnician(Ticket $ticket, Technician $technician, User $assignedBy, ?string $notes = null, ?string $ipAddress = null): Ticket
    {
        $previousTechnicianId = $ticket->assigned_technician_id;
        $isReassignment = ! is_null($previousTechnicianId) && $previousTechnicianId !== $technician->id;

        DB::transaction(function () use ($ticket, $technician, $assignedBy, $notes, $ipAddress, $previousTechnicianId, $isReassignment): void {
            TicketAssignment::query()
                ->where('ticket_id', $ticket->id)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'unassigned_at' => now(),
                ]);

            TicketAssignment::query()->create([
                'ticket_id' => $ticket->id,
                'technician_id' => $technician->id,
                'assigned_by' => $assignedBy->id,
                'assignment_type' => $isReassignment ? 'reassigned' : 'initial',
                'notes' => $notes,
                'assigned_at' => now(),
                'is_current' => true,
            ]);

            $updates = [
                'assigned_technician_id' => $technician->id,
                'first_response_at' => $ticket->first_response_at ?? now(),
            ];

            if (! $ticket->is_verified) {
                $updates['is_verified'] = true;
                $updates['verified_by'] = $assignedBy->id;
                $updates['verified_at'] = now();
            }

            if ($ticket->status === Ticket::STATUS_OPEN) {
                $updates['status'] = Ticket::STATUS_ASSIGNED;
            }

            $ticket->update($updates);

            $techName = $technician->user->name;
            $action = $isReassignment ? 'reassigned' : 'assigned';
            $desc = ($isReassignment ? "Tiket dialihkan ke teknisi {$techName}" : "Tiket ditugaskan kepada {$techName}")
                ." ({$technician->specialty}) oleh {$assignedBy->name}."
                .($notes ? " Catatan: {$notes}" : '');

            $this->recordHistory(
                $ticket,
                $assignedBy,
                $action,
                'assigned_technician_id',
                $previousTechnicianId ? (string) $previousTechnicianId : null,
                (string) $technician->id,
                $desc,
                $ipAddress
            );
        });

        $ticket->refresh()->load(['requester', 'assignedTechnician.user']);

        $this->notifications->notifyUser(
            $ticket->requester,
            'ticket_assigned',
            "Tiket {$ticket->ticket_number} Telah Ditugaskan",
            "Tiket Anda kini ditangani oleh {$technician->user->name} ({$technician->specialty}).",
            $ticket,
            route('pegawai.tickets.show', $ticket)
        );

        if ($technician->user_id !== $assignedBy->id) {
            $this->notifications->notifyUser(
                $technician->user,
                'assigned_to_technician',
                "Penugasan Baru: {$ticket->ticket_number}",
                "Anda ditugaskan menangani tiket \"{$ticket->title}\" oleh {$assignedBy->name}.",
                $ticket,
                route('staff.tickets.show', $ticket)
            );
        }

        return $ticket;
    }

    public function updateStatus(Ticket $ticket, User $actor, string $newStatus, ?string $summaryOrNote = null, ?string $ipAddress = null): Ticket
    {
        $oldStatus = $ticket->status;
        if ($oldStatus === $newStatus) {
            return $ticket;
        }

        DB::transaction(function () use ($ticket, $actor, $oldStatus, $newStatus, $summaryOrNote, $ipAddress): void {
            $now = now();
            $updates = ['status' => $newStatus];

            if ($actor->isStaff() && is_null($ticket->first_response_at)) {
                $updates['first_response_at'] = $now;
            }

            if ($oldStatus !== Ticket::STATUS_PENDING && $newStatus === Ticket::STATUS_PENDING) {
                $updates['pending_started_at'] = $now;
            }

            if ($oldStatus === Ticket::STATUS_PENDING && $newStatus !== Ticket::STATUS_PENDING && $ticket->pending_started_at) {
                $pausedMinutes = max(0, (int) $ticket->pending_started_at->diffInMinutes($now));
                $updates['sla_paused_minutes'] = $ticket->sla_paused_minutes + $pausedMinutes;
                $updates['pending_started_at'] = null;
                if ($ticket->resolution_due_at) {
                    $updates['resolution_due_at'] = $ticket->resolution_due_at->copy()->addMinutes($pausedMinutes);
                }
            }

            if ($newStatus === Ticket::STATUS_RESOLVED) {
                $updates['resolved_at'] = $ticket->resolved_at ?? $now;
                if ($summaryOrNote) {
                    $updates['resolution_summary'] = $summaryOrNote;
                }
            }

            if ($newStatus === Ticket::STATUS_CLOSED) {
                $updates['resolved_at'] = $ticket->resolved_at ?? $now;
                $updates['closed_at'] = $now;
                $updates['closed_by'] = $actor->id;
                if ($summaryOrNote && ! $ticket->resolution_summary) {
                    $updates['resolution_summary'] = $summaryOrNote;
                }
            }

            if (in_array($newStatus, [Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_ASSIGNED], true) && $ticket->resolved_at) {
                $updates['resolved_at'] = null;
                $updates['closed_at'] = null;
                $updates['closed_by'] = null;
            }

            $ticket->update($updates);

            $statusLabel = Ticket::STATUSES[$newStatus] ?? $newStatus;
            $desc = "Status diubah menjadi {$statusLabel} oleh {$actor->name}.".($summaryOrNote ? " Catatan: {$summaryOrNote}" : '');
            $this->recordHistory($ticket, $actor, 'status_changed', 'status', $oldStatus, $newStatus, $desc, $ipAddress);
        });

        $ticket->refresh()->load('requester');

        if ($actor->id !== $ticket->user_id) {
            [$notifType, $notifTitle, $notifMsg] = match ($newStatus) {
                Ticket::STATUS_IN_PROGRESS => [
                    'ticket_in_progress',
                    "Tiket {$ticket->ticket_number} Sedang Diproses",
                    "Teknisi sedang mengerjakan laporan \"{$ticket->title}\".",
                ],
                Ticket::STATUS_PENDING => [
                    'ticket_pending',
                    "Tiket {$ticket->ticket_number} Berstatus Pending",
                    'Penanganan tiket sementara ditunda menunggu konfirmasi/tindak lanjut'.($summaryOrNote ? ": {$summaryOrNote}" : '.'),
                ],
                Ticket::STATUS_RESOLVED => [
                    'ticket_resolved',
                    "Tiket {$ticket->ticket_number} Selesai Ditangani",
                    'Laporan Anda telah diselesaikan. Silakan periksa hasilnya, tutup tiket, dan berikan penilaian layanan.',
                ],
                Ticket::STATUS_CLOSED => [
                    'ticket_closed',
                    "Tiket {$ticket->ticket_number} Ditutup",
                    "Tiket Anda telah ditutup oleh {$actor->name}. Anda masih dapat memberikan penilaian kepuasan layanan.",
                ],
                default => [
                    'ticket_updated',
                    "Pembaruan Status {$ticket->ticket_number}",
                    'Status tiket diperbarui menjadi '.(Ticket::STATUSES[$newStatus] ?? $newStatus).'.',
                ],
            };

            $this->notifications->notifyUser(
                $ticket->requester,
                $notifType,
                $notifTitle,
                $notifMsg,
                $ticket,
                route('pegawai.tickets.show', $ticket)
            );
        }

        return $ticket;
    }

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function addReply(
        Ticket $ticket,
        User $author,
        string $message,
        bool $isInternalNote = false,
        array $uploadedFiles = [],
        ?string $ipAddress = null
    ): TicketReply {
        // Strict security guard: only staff can post internal notes.
        $isInternal = $author->isStaff() && $isInternalNote;

        $reply = DB::transaction(function () use ($ticket, $author, $message, $isInternal, $uploadedFiles, $ipAddress): TicketReply {
            $reply = TicketReply::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $author->id,
                'message' => $message,
                'is_internal_note' => $isInternal,
            ]);

            if (! $isInternal && $author->isStaff() && is_null($ticket->first_response_at)) {
                $ticket->update(['first_response_at' => now()]);
            }

            $this->storeAttachments($ticket, $author, $uploadedFiles, $reply);

            $this->recordHistory(
                $ticket,
                $author,
                $isInternal ? 'internal_note_added' : 'replied',
                'reply',
                null,
                $isInternal ? 'internal' : 'public',
                $isInternal
                    ? "Catatan internal ditambahkan oleh {$author->name}."
                    : "{$author->name} mengirim tanggapan pada percakapan tiket.",
                $ipAddress
            );

            return $reply;
        });

        $ticket->load(['requester', 'assignedTechnician.user']);

        if (! $isInternal) {
            if ($author->isStaff() && $author->id !== $ticket->user_id) {
                $this->notifications->notifyUser(
                    $ticket->requester,
                    'staff_replied',
                    "Tanggapan Baru pada {$ticket->ticket_number}",
                    "{$author->name} membalas tiket \"{$ticket->title}\".",
                    $ticket,
                    route('pegawai.tickets.show', $ticket)
                );
            } elseif (! $author->isStaff()) {
                if ($ticket->assignedTechnician?->user) {
                    $this->notifications->notifyUser(
                        $ticket->assignedTechnician->user,
                        'requester_replied',
                        "Balasan Pegawai: {$ticket->ticket_number}",
                        "{$author->name} mengirim balasan baru pada tiket \"{$ticket->title}\".",
                        $ticket,
                        route('staff.tickets.show', $ticket)
                    );
                } else {
                    $this->notifications->notifyStaff(
                        'requester_replied',
                        "Balasan Pegawai: {$ticket->ticket_number}",
                        "{$author->name} mengirim balasan baru pada tiket \"{$ticket->title}\".",
                        $ticket,
                        route('staff.tickets.show', $ticket)
                    );
                }
            }
        }

        return $reply;
    }

    public function submitRating(
        Ticket $ticket,
        User $requester,
        int $score,
        ?string $feedback = null,
        bool $confirmClose = true,
        ?string $ipAddress = null
    ): Rating {
        return DB::transaction(function () use ($ticket, $requester, $score, $feedback, $confirmClose, $ipAddress): Rating {
            $rating = Rating::query()->updateOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'user_id' => $requester->id,
                    'technician_id' => $ticket->assigned_technician_id,
                    'score' => $score,
                    'feedback' => $feedback,
                ]
            );

            $this->recordHistory(
                $ticket,
                $requester,
                'rated',
                'rating',
                null,
                (string) $score,
                "Pegawai memberikan penilaian {$score}/5 bintang".($feedback ? ' dengan ulasan.' : '.'),
                $ipAddress
            );

            if ($confirmClose && $ticket->status === Ticket::STATUS_RESOLVED) {
                $ticket->update([
                    'status' => Ticket::STATUS_CLOSED,
                    'closed_at' => now(),
                    'closed_by' => $requester->id,
                ]);

                $this->recordHistory(
                    $ticket,
                    $requester,
                    'status_changed',
                    'status',
                    Ticket::STATUS_RESOLVED,
                    Ticket::STATUS_CLOSED,
                    'Pegawai mengonfirmasi penyelesaian dan menutup tiket.',
                    $ipAddress
                );
            }

            return $rating;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(Ticket $ticket, User $uploader, array $files, ?TicketReply $reply = null): void
    {
        if (empty($files)) {
            return;
        }

        $directory = 'ticket_attachments/'.now()->format('Y/m');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $filename = Str::uuid()->toString().'.'.$extension;
            $storedPath = $file->storeAs($directory, $filename, 'local');

            TicketAttachment::query()->create([
                'ticket_id' => $ticket->id,
                'ticket_reply_id' => $reply?->id,
                'uploaded_by' => $uploader->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_path' => $storedPath,
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'file_size' => $file->getSize() ?: 0,
            ]);
        }
    }

    public function recordHistory(
        Ticket $ticket,
        ?User $actor,
        string $action,
        ?string $fieldName,
        ?string $oldValue,
        ?string $newValue,
        string $description,
        ?string $ipAddress = null
    ): TicketHistory {
        return TicketHistory::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'field_name' => $fieldName,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'description' => $description,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
