<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\TalasHelpdeskSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PortalHelpdeskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TalasHelpdeskSeeder::class);
    }

    public function test_operator_and_admin_can_login_simultaneously_and_view_dashboards(): void
    {
        $this->get(route('portal.captcha'));
        $pegawaiResponse = $this->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'DISKOMINFO',
            'password' => 'password',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $pegawaiResponse->assertRedirect(route('pegawai.dashboard'));

        $this->get(route('portal.captcha'));
        $adminResponse = $this->post(route('portal.login'), [
            'role' => 'admin',
            'instansi' => 'ADMIN-APTIKA',
            'password' => 'password',
            'captcha' => (string) session('portal_captcha'),
        ]);
        $adminResponse->assertRedirect(route('staff.dashboard'));

        $this->assertTrue(Auth::guard('pegawai')->check());
        $this->assertTrue(Auth::guard('staff')->check());

        $this->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Layanan &amp; Tiket TALAS BOGOR', false);

        $this->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pengelolaan Layanan TALAS BOGOR');
    }

    public function test_operator_can_submit_ticket_and_supervisor_can_manage_and_export_reports(): void
    {
        Storage::fake('local');
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $supervisor = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();
        $category = Category::query()->where('slug', 'domain-bogorkab')->firstOrFail();
        $department = Department::query()->findOrFail($operator->department_id);

        $this->actingAs($operator, 'pegawai');

        $storeResponse = $this->post(route('pegawai.tickets.store'), [
            'title' => 'Permohonan Domain Baru puskesmas-cibinong.bogorkab.go.id',
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'category_id' => $category->id,
            'department_id' => $department->id,
            'location_detail' => 'puskesmas-cibinong.bogorkab.go.id',
            'urgency' => Ticket::PRIORITY_HIGH,
            'description' => 'Mohon aktivasi subdomain resmi untuk sistem antrean Puskesmas Cibinong.',
            'attachments' => [
                UploadedFile::fake()->create('surat-permohonan.pdf', 120, 'application/pdf'),
            ],
        ]);

        $ticket = Ticket::query()->where('title', 'Permohonan Domain Baru puskesmas-cibinong.bogorkab.go.id')->firstOrFail();
        $storeResponse->assertRedirect(route('pegawai.tickets.show', $ticket));

        $attachment = $ticket->initialAttachments()->firstOrFail();
        $pegawaiAttachmentPreviewUrl = route('pegawai.attachments.download', [
            'attachment' => $attachment,
            'preview' => 1,
        ]);
        $pegawaiAttachmentDownloadUrl = route('pegawai.attachments.download', $attachment);
        $pegawaiAttachmentDownloadPath = route('pegawai.attachments.download', $attachment, false);

        $this->get(route('pegawai.tickets.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee($pegawaiAttachmentDownloadPath, false)
            ->assertDontSee($pegawaiAttachmentPreviewUrl, false);

        $this->get($pegawaiAttachmentPreviewUrl)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="surat-permohonan.pdf"');
        $this->get($pegawaiAttachmentDownloadUrl)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="surat-permohonan.pdf"');

        $this->actingAs($supervisor, 'staff');

        $staffAttachmentPreviewUrl = route('staff.attachments.download', [
            'attachment' => $attachment,
            'preview' => 1,
        ]);
        $staffAttachmentDownloadUrl = route('staff.attachments.download', $attachment);
        $staffAttachmentDownloadPath = route('staff.attachments.download', $attachment, false);

        $this->get(route('staff.tickets.show', $ticket))
            ->assertOk()
            ->assertSee($staffAttachmentDownloadPath, false)
            ->assertDontSee($staffAttachmentPreviewUrl, false);
        $this->get($staffAttachmentPreviewUrl)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="surat-permohonan.pdf"');
        $this->get($staffAttachmentDownloadUrl)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="surat-permohonan.pdf"');

        $this->post(route('staff.tickets.verify', $ticket))
            ->assertRedirect();

        $this->get(route('staff.reports.index'))
            ->assertOk()
            ->assertSee('Laporan &amp; Analitik Penanganan Layanan', false);

        $this->get(route('staff.reports.export.pdf'))
            ->assertOk()
            ->assertSee('LAPORAN LAYANAN &amp; HELPDESK TALAS BOGOR', false);

        $this->get(route('staff.reports.export.excel'))
            ->assertOk();

        $request = Request::create(
            'https://devlop.bogorkab.go.id/talasbogor/public/staff/tickets/'.$ticket->getRouteKey(),
            'GET',
            [],
            [],
            [],
            [
                'SCRIPT_FILENAME' => base_path('public/index.php'),
                'SCRIPT_NAME' => '/talasbogor/public/index.php',
            ],
        );
        URL::setRequest($request);
        $response = app(Kernel::class)->handle($request);
        $html = $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertIsString($html);
        $this->assertStringContainsString(
            'href="/talasbogor/public/staff/attachments/'.$attachment->getRouteKey().'"',
            $html,
        );
    }

    public function test_creating_ticket_auto_assigns_to_matching_diskominfo_admin_by_category_and_subcategory(): void
    {
        Storage::fake('local');
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $department = Department::query()->findOrFail($operator->department_id);

        $this->actingAs($operator, 'pegawai');

        $cases = [
            ['slug' => 'domain-bogorkab', 'sub' => null, 'expected_admin' => 'INFRASTRUKTUR TEKNOLOGI'],
            ['slug' => 'email-bogorkab', 'sub' => null, 'expected_admin' => 'APLIKASI INFORMATIKA'],
            ['slug' => 'pengaktifan-domain', 'sub' => null, 'expected_admin' => 'PERSANDIAN'],
            ['slug' => 'permohonan-website-aplikasi', 'sub' => 'permohonan-va-pentest', 'expected_admin' => 'PERSANDIAN'],
            ['slug' => 'pemulihan-website', 'sub' => 'pemulihan-insiden', 'expected_admin' => 'PERSANDIAN'],
        ];

        foreach ($cases as $idx => $case) {
            $category = Category::query()->where('slug', $case['slug'])->firstOrFail();
            $subId = $case['sub']
                ? $category->subcategories()->where('slug', $case['sub'])->value('id')
                : null;

            $title = "Uji Auto Routing #{$idx} {$case['slug']}";

            $this->post(route('pegawai.tickets.store'), [
                'title' => $title,
                'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
                'category_id' => $category->id,
                'subcategory_id' => $subId,
                'department_id' => $department->id,
                'urgency' => Ticket::PRIORITY_MEDIUM,
                'description' => 'Pengujian penugasan otomatis ke admin bidang.',
                'attachments' => [
                    UploadedFile::fake()->create("lampiran-{$idx}.pdf", 80, 'application/pdf'),
                ],
            ])->assertRedirect();

            $ticket = Ticket::query()->where('title', $title)->with('assignedTechnician.user')->firstOrFail();

            $this->assertSame(Ticket::STATUS_ASSIGNED, $ticket->status);
            $this->assertSame($case['expected_admin'], $ticket->assignedTechnician?->user?->name);
            $this->assertDatabaseHas('ticket_assignments', [
                'ticket_id' => $ticket->id,
                'technician_id' => $ticket->assigned_technician_id,
                'assignment_type' => 'auto',
                'is_current' => true,
            ]);
        }
    }

    public function test_assigned_admin_can_handover_ticket_and_dropdown_excludes_logged_in_admin(): void
    {
        Storage::fake('local');
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $infraUser = User::query()->where('name', 'INFRASTRUKTUR TEKNOLOGI')->firstOrFail();
        $sandiUser = User::query()->where('name', 'PERSANDIAN')->firstOrFail();
        $aptikaUser = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();
        $category = Category::query()->where('slug', 'domain-bogorkab')->firstOrFail();

        $this->actingAs($operator, 'pegawai');
        $this->post(route('pegawai.tickets.store'), [
            'title' => 'Uji Handover Salah Kategori',
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'category_id' => $category->id,
            'department_id' => $operator->department_id,
            'urgency' => Ticket::PRIORITY_MEDIUM,
            'description' => 'Tiket masuk ke Infra padahal harusnya ke Persandian.',
            'attachments' => [
                UploadedFile::fake()->create('lampiran-handover.pdf', 80, 'application/pdf'),
            ],
        ])->assertRedirect();

        $ticket = Ticket::query()->where('title', 'Uji Handover Salah Kategori')->firstOrFail();
        $this->assertSame($infraUser->technician->id, $ticket->assigned_technician_id);

        // Login sebagai INFRASTRUKTUR TEKNOLOGI: dropdown hanya menampilkan 2 bidang lain (APTIKA & PERSANDIAN)
        $this->actingAs($infraUser, 'staff');
        $showHtml = $this->get(route('staff.tickets.show', $ticket))->assertOk()->getContent();
        $this->assertIsString($showHtml);
        $this->assertStringContainsString('<option value="'.$aptikaUser->technician->id.'">', $showHtml);
        $this->assertStringContainsString('<option value="'.$sandiUser->technician->id.'">', $showHtml);
        $this->assertStringNotContainsString('<option value="'.$infraUser->technician->id.'">', $showHtml);

        // INFRASTRUKTUR TEKNOLOGI mengalihkan (handover) tiket ke PERSANDIAN
        $this->post(route('staff.tickets.assign', $ticket), [
            'technician_id' => $sandiUser->technician->id,
            'notes' => 'Pemohon salah pilih kategori, diteruskan ke Persandian.',
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertSame($sandiUser->technician->id, $ticket->assigned_technician_id);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $sandiUser->technician->id,
            'assignment_type' => 'reassigned',
            'is_current' => true,
        ]);
    }

    public function test_ticket_create_locks_requester_department_to_authenticated_user_and_ignores_spoofed_department_id(): void
    {
        Storage::fake('local');
        $bappendaUser = User::query()->where('name', 'BAPPENDA')->firstOrFail();
        $otherDepartment = Department::query()->where('id', '!=', $bappendaUser->department_id)->firstOrFail();
        $category = Category::query()->where('slug', 'domain-bogorkab')->firstOrFail();

        $this->actingAs($bappendaUser, 'pegawai');

        $createPage = $this->get(route('pegawai.tickets.create'));
        $createPage->assertOk();
        $createPage->assertSee('data-locked-department', false);
        $createPage->assertSee('BAPPENDA');
        $createPage->assertDontSee('name="department_id"', false);

        $storeResponse = $this->post(route('pegawai.tickets.store'), [
            'title' => 'Pengajuan Subdomain pajak.bogorkab.go.id',
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'category_id' => $category->id,
            'department_id' => $otherDepartment->id,
            'urgency' => Ticket::PRIORITY_MEDIUM,
            'description' => 'Memastikan instansi pemohon tetap terkunci ke akun BAPPENDA yang login.',
            'attachments' => [
                UploadedFile::fake()->create('sk-bappenda.pdf', 100, 'application/pdf'),
            ],
        ]);

        $ticket = Ticket::query()->where('title', 'Pengajuan Subdomain pajak.bogorkab.go.id')->firstOrFail();
        $storeResponse->assertRedirect(route('pegawai.tickets.show', $ticket));
        $this->assertSame($bappendaUser->department_id, $ticket->department_id);
        $this->assertNotSame($otherDepartment->id, $ticket->department_id);
    }

    public function test_ticket_create_requires_at_least_one_supporting_attachment(): void
    {
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $category = Category::query()->where('slug', 'domain-bogorkab')->firstOrFail();

        $this->actingAs($operator, 'pegawai');

        $response = $this->from(route('pegawai.tickets.create'))->post(route('pegawai.tickets.store'), [
            'title' => 'Pengajuan Tanpa Lampiran Dokumen',
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'category_id' => $category->id,
            'urgency' => Ticket::PRIORITY_MEDIUM,
            'description' => 'Mencoba kirim tiket tanpa melampirkan dokumen pendukung sama sekali.',
        ]);

        $response->assertRedirect(route('pegawai.tickets.create'));
        $response->assertSessionHasErrors(['attachments']);
    }

    public function test_ticket_create_separates_penjelasan_detail_and_question_mode(): void
    {
        $operator = User::query()->where('name', 'DINKES')->firstOrFail();
        $staff = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();

        $this->actingAs($operator, 'pegawai');

        // Mode Pengajuan Layanan: menampilkan blok Kategori Layanan, metadata OPD/Domain/Kebutuhan, & Penjelasan Detail
        $serviceCreate = $this->get(route('pegawai.tickets.create'));
        $serviceCreate->assertOk();
        $serviceCreate->assertSee('<div data-service-category-group class="space-y-5 ">', false);
        $serviceCreate->assertSee('<div data-service-metadata-group class="grid grid-cols-1 gap-4 sm:grid-cols-3 ">', false);
        $serviceCreate->assertSee('<span data-description-label-text>Penjelasan Detail</span>', false);
        $serviceCreate->assertDontSee('Penjelasan Detail atau Pertanyaan ke Pegawai Diskominfo');

        // Mode Bertanya (?type=incident): blok Kategori/Subkategori & baris OPD/Target Domain/Tingkat Kebutuhan disembunyikan
        $questionCreate = $this->get(route('pegawai.tickets.create', ['type' => Ticket::TYPE_INCIDENT]));
        $questionCreate->assertOk();
        $questionCreate->assertSee('<div data-service-category-group class="space-y-5 hidden">', false);
        $questionCreate->assertSee('<div data-service-metadata-group class="grid grid-cols-1 gap-4 sm:grid-cols-3 hidden">', false);
        $questionCreate->assertSee('Tanyakan Langsung ke Petugas Diskominfo');
        $questionCreate->assertSee('<span data-description-label-text>Pertanyaan ke Pegawai Diskominfo</span>', false);
        $questionCreate->assertSee('Kirim Pertanyaan ke Diskominfo');

        // Pengajuan layanan baru tetap wajib memilih kategori layanan
        $missingCategoryService = $this->from(route('pegawai.tickets.create'))->post(route('pegawai.tickets.store'), [
            'title' => 'Pengajuan Layanan Tanpa Kategori',
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'urgency' => Ticket::PRIORITY_MEDIUM,
            'description' => 'Mencoba kirim pengajuan layanan tanpa memilih kategori layanan.',
        ]);
        $missingCategoryService->assertRedirect(route('pegawai.tickets.create'));
        $missingCategoryService->assertSessionHasErrors(['category_id']);

        // Mengirim pertanyaan (ticket_type=incident) berhasil tanpa kategori, target domain, tingkat kebutuhan, dan lampiran
        $storeQuestion = $this->post(route('pegawai.tickets.store'), [
            'title' => 'Tanya syarat teknis subdomain instansi baru',
            'ticket_type' => Ticket::TYPE_INCIDENT,
            'description' => 'Mohon informasi syarat surat tugas dan konfigurasi IP DNS sebelum pengajuan.',
        ]);

        $ticket = Ticket::query()->where('title', 'Tanya syarat teknis subdomain instansi baru')->firstOrFail();
        $storeQuestion->assertRedirect(route('pegawai.tickets.show', $ticket));
        $this->assertSame(Ticket::TYPE_INCIDENT, $ticket->ticket_type);
        $this->assertNull($ticket->category_id);
        $this->assertNull($ticket->subcategory_id);
        $this->assertNull($ticket->location_detail);
        $this->assertSame(Ticket::PRIORITY_MEDIUM, $ticket->urgency);
        $this->assertSame($operator->department_id, $ticket->department_id);

        $this->get(route('pegawai.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Pertanyaan / Konsultasi');

        $this->actingAs($staff, 'staff');
        $this->get(route('staff.tickets.incoming'))
            ->assertOk()
            ->assertSee('Tanya syarat teknis subdomain instansi baru')
            ->assertSee('Pertanyaan / Konsultasi');
    }

    public function test_staff_can_permanently_delete_ticket_and_clean_up_attachments(): void
    {
        Storage::fake('local');

        $pegawai = User::query()->where('name', 'DINKES')->firstOrFail();
        $staff = User::query()->where('name', 'APLIKASI INFORMATIKA')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $this->actingAs($pegawai, 'pegawai');
        $this->post(route('pegawai.tickets.store'), [
            'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
            'category_id' => $category->id,
            'title' => 'Tiket Uji Hapus Permanen',
            'location_detail' => 'hapus.bogorkab.go.id',
            'urgency' => Ticket::PRIORITY_MEDIUM,
            'description' => 'Permohonan uji untuk penghapusan permanen e-tiket.',
            'attachments' => [UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf')],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $ticket = Ticket::query()->where('title', 'Tiket Uji Hapus Permanen')->firstOrFail();
        $storedPath = (string) $ticket->attachments()->value('stored_path');
        $this->assertNotSame('', $storedPath);
        Storage::disk('local')->assertExists($storedPath);

        // Pegawai tidak boleh menghapus tiket via endpoint staff
        $this->delete(route('staff.tickets.destroy', $ticket))->assertRedirect(route('login'));
        $this->actingAs($pegawai, 'web');
        $this->delete(route('staff.tickets.destroy', $ticket))->assertForbidden();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);

        // Staff melihat tombol Hapus di daftar Semua E-Tiket dan menghapus permanen beserta lampiran
        $this->actingAs($staff, 'staff');
        $this->get(route('staff.tickets.index', ['search' => 'Tiket Uji Hapus Permanen']))
            ->assertOk()
            ->assertSee('Tiket Uji Hapus Permanen')
            ->assertSee('Hapus');

        $deleteResponse = $this->delete(route('staff.tickets.destroy', $ticket), [
            '_redirect' => route('staff.tickets.index', ['status' => 'open']),
        ]);
        $deleteResponse->assertRedirect('/staff/tickets?status=open');
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
        $this->assertDatabaseMissing('ticket_attachments', ['ticket_id' => $ticket->id]);
        $this->assertDatabaseMissing('ticket_histories', ['ticket_id' => $ticket->id]);
        $this->assertDatabaseMissing('notifications', ['ticket_id' => $ticket->id]);
        Storage::disk('local')->assertMissing($storedPath);
    }
}
