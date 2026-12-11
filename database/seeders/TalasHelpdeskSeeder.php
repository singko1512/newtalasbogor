<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Rating;
use App\Models\Role;
use App\Models\SlaPolicy;
use App\Models\Subcategory;
use App\Models\SystemSetting;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketHistory;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\TalasDatabaseService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TalasHelpdeskSeeder extends Seeder
{
    public function run(): void
    {
        $pegawaiRole = Role::query()->updateOrCreate(
            ['slug' => Role::PEGAWAI],
            ['name' => 'Operator Instansi', 'description' => 'Operator SKPD, Kecamatan, dan Desa pemohon layanan TALAS BOGOR.']
        );

        $petugasRole = Role::query()->updateOrCreate(
            ['slug' => Role::PETUGAS],
            ['name' => 'Admin Bidang Diskominfo', 'description' => 'Tim teknis pengelola bidang APTIKA, Infrastruktur, dan Persandian.']
        );

        $supervisorRole = Role::query()->updateOrCreate(
            ['slug' => Role::SUPERVISOR],
            ['name' => 'Supervisor Diskominfo', 'description' => 'Koordinator Diskominfo dengan akses penuh penugasan, SLA, katalog, & laporan.']
        );

        $passwordHash = Hash::make('password');

        /** @var array<string, array{options: array<int, array{value: string, label: string}>}> $loginGroups */
        $loginGroups = config('talas_login', []);

        // Seed Admin Bidang Pengelola Diskominfo terlebih dahulu
        $adminDept = Department::query()->updateOrCreate(
            ['code' => 'ADMIN-DISKOMINFO'],
            ['name' => 'DISKOMINFO KABUPATEN BOGOR', 'location' => 'Jl. Tegar Beriman, Cibinong', 'is_active' => true]
        );

        $adminUnits = [
            'ADMIN-APTIKA' => ['label' => 'APLIKASI INFORMATIKA', 'role' => $supervisorRole, 'specialty' => 'Aplikasi Informatika', 'nip' => '198801012015031001'],
            'ADMIN-INFRA' => ['label' => 'INFRASTRUKTUR TEKNOLOGI', 'role' => $petugasRole, 'specialty' => 'Infrastruktur & Jaringan', 'nip' => '199002142018031002'],
            'ADMIN-SANDI' => ['label' => 'PERSANDIAN', 'role' => $petugasRole, 'specialty' => 'Keamanan Informasi & Persandian', 'nip' => '199205202019032003'],
        ];

        $technicians = [];
        foreach ($adminUnits as $code => $meta) {
            $adminUser = User::query()->updateOrCreate(
                ['email' => Str::lower($code).'@diskominfo.bogorkab.go.id'],
                [
                    'role_id' => $meta['role']->id,
                    'department_id' => $adminDept->id,
                    'nip' => $meta['nip'],
                    'name' => $meta['label'],
                    'phone' => '0218758605',
                    'position' => 'Pengelola '.$meta['label'],
                    'account_status' => User::STATUS_ACTIVE,
                    'verified_at' => now(),
                    'password' => $passwordHash,
                ]
            );

            $technicians[$code] = Technician::query()->updateOrCreate(
                ['user_id' => $adminUser->id],
                [
                    'specialty' => $meta['specialty'],
                    'skill_notes' => 'Bidang pengelola resmi '.$meta['label'].' Diskominfo Kab. Bogor',
                    'max_concurrent_tickets' => 25,
                    'is_available' => true,
                ]
            );
        }

        // Seed seluruh SKPD, Kecamatan, dan Desa dari config/talas_login.php agar dapat login langsung
        $seqNip = 1;
        foreach (['skpd', 'kec', 'desa'] as $groupKey) {
            $options = $loginGroups[$groupKey]['options'] ?? [];
            foreach ($options as $idx => $option) {
                $label = trim((string) $option['label']);
                $value = trim((string) $option['value']);
                $deptCode = strtoupper($groupKey).'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT);
                $emailSlug = Str::slug($value ?: $label);
                $email = $emailSlug.'@'.$groupKey.'.bogorkab.go.id';

                $dept = Department::query()->updateOrCreate(
                    ['code' => $deptCode],
                    [
                        'name' => $label,
                        'location' => match ($groupKey) {
                            'kec' => 'Wilayah '.$label,
                            'desa' => 'Pemerintah '.$label,
                            default => 'Pemkab Bogor',
                        },
                        'is_active' => true,
                    ]
                );

                User::query()->updateOrCreate(
                    ['email' => $email],
                    [
                        'role_id' => $pegawaiRole->id,
                        'department_id' => $dept->id,
                        'nip' => '1995'.str_pad((string) $seqNip, 14, '0', STR_PAD_LEFT),
                        'name' => $label,
                        'phone' => '08120000'.str_pad((string) $seqNip, 4, '0', STR_PAD_LEFT),
                        'position' => 'Operator '.strtoupper($groupKey),
                        'account_status' => User::STATUS_ACTIVE,
                        'verified_at' => now(),
                        'password' => $passwordHash,
                    ]
                );

                $seqNip++;
            }
        }

        // Lengkapi metadata instansi & tambahan PEMKAB/KELURAHAN/LAINNYA bila tabel talasdb tersedia
        app(TalasDatabaseService::class)->syncMasterData();

        // Seed Katalog 10 Layanan TALAS BOGOR (Judul sesuai 10 SOP Resmi tanpa prefiks SOP)
        $catalog = [
            [
                'name' => 'Standar Teknis Siklus Pengembangan Aplikasi',
                'slug' => 'siklus-pengembangan-aplikasi',
                'description' => 'Acuan standar dokumentasi SKPL, Design System, pengujian fungsional/keamanan, dan User Manual aplikasi daerah.',
                'icon' => 'file-text',
                'sort_order' => 1,
                'subs' => [
                    ['name' => 'Konsultasi Dokumen SKPL & Design System', 'slug' => 'konsultasi-skpl', 'specialty' => 'Aplikasi Informatika'],
                    ['name' => 'Penilaian Kelaikan Rilis Aplikasi', 'slug' => 'penilaian-kelaikan-rilis', 'specialty' => 'Aplikasi Informatika'],
                ],
            ],
            [
                'name' => 'Permohonan Layanan Website dan Aplikasi',
                'slug' => 'permohonan-website-aplikasi',
                'description' => 'Pengajuan pembuatan website/aplikasi baru beserta penyediaan domain dan alokasi server hosting Pusat Data.',
                'icon' => 'server',
                'sort_order' => 2,
                'subs' => [
                    ['name' => 'Website & Alokasi Hosting Pusat Data', 'slug' => 'alokasi-hosting', 'specialty' => 'Infrastruktur & Jaringan'],
                    ['name' => 'Pengembangan Aplikasi Baru OPD', 'slug' => 'pengembangan-aplikasi-baru', 'specialty' => 'Aplikasi Informatika'],
                    ['name' => 'Pengujian Keamanan Aplikasi (VA / Pentest)', 'slug' => 'permohonan-va-pentest', 'specialty' => 'Keamanan Informasi & Persandian'],
                ],
            ],
            [
                'name' => 'Pengembangan dan Perubahan Layanan Website dan Aplikasi',
                'slug' => 'perubahan-website-aplikasi',
                'description' => 'Pengembangan lanjutan, perubahan fitur, akses source code Pusat Data, dan peningkatan kapasitas layanan.',
                'icon' => 'sliders-horizontal',
                'sort_order' => 3,
                'subs' => [
                    ['name' => 'Perubahan Fitur & Akses Source Code', 'slug' => 'perubahan-fitur', 'specialty' => 'Aplikasi Informatika'],
                    ['name' => 'Upgrade Kapasitas Hosting / VPS', 'slug' => 'upgrade-vps', 'specialty' => 'Infrastruktur & Jaringan'],
                ],
            ],
            [
                'name' => 'Penanganan Gangguan dan Pemulihan Layanan Website dan Aplikasi',
                'slug' => 'pemulihan-website',
                'description' => 'Penanganan gangguan akses website, error aplikasi, atau pemulihan akibat insiden keamanan siber.',
                'icon' => 'wrench',
                'sort_order' => 4,
                'subs' => [
                    ['name' => 'Website Down / Error Aplikasi', 'slug' => 'website-down', 'specialty' => 'Infrastruktur & Jaringan'],
                    ['name' => 'Pemulihan Konten / Insiden Siber', 'slug' => 'pemulihan-insiden', 'specialty' => 'Keamanan Informasi & Persandian'],
                ],
            ],
            [
                'name' => 'Pendaftaran dan Perubahan Domain Bogorkab',
                'slug' => 'domain-bogorkab',
                'description' => 'Pendaftaran subdomain baru maupun perubahan konfigurasi DNS resmi *.bogorkab.go.id.',
                'icon' => 'globe',
                'sort_order' => 5,
                'subs' => [
                    ['name' => 'Pendaftaran Subdomain Baru (*.bogorkab.go.id)', 'slug' => 'domain-baru-skpd', 'specialty' => 'Infrastruktur & Jaringan'],
                    ['name' => 'Perubahan Setting DNS / IP / SSL', 'slug' => 'pengaturan-dns-ssl', 'specialty' => 'Infrastruktur & Jaringan'],
                ],
            ],
            [
                'name' => 'Pendaftaran Domain Desa.id',
                'slug' => 'domain-desa-id',
                'description' => 'Fasilitasi pendaftaran dan aktivasi domain resmi *.desa.id untuk Pemerintah Desa se-Kabupaten Bogor.',
                'icon' => 'landmark',
                'sort_order' => 6,
                'subs' => [
                    ['name' => 'Registrasi Domain desa.id Baru', 'slug' => 'registrasi-desa-id', 'specialty' => 'Infrastruktur & Jaringan'],
                    ['name' => 'Perpanjangan & Sinkronisasi SIDEKA-NG', 'slug' => 'perpanjangan-desa-id', 'specialty' => 'Infrastruktur & Jaringan'],
                ],
            ],
            [
                'name' => 'Pendaftaran dan Perubahan Operator Website',
                'slug' => 'perubahan-operator',
                'description' => 'Penetapan operator baru, mutasi penanggung jawab, serta pemulihan akses akun operator website dan portal.',
                'icon' => 'users',
                'sort_order' => 7,
                'subs' => [
                    ['name' => 'Pendaftaran / Pergantian Operator Resmi', 'slug' => 'pergantian-operator', 'specialty' => 'Aplikasi Informatika'],
                    ['name' => 'Reset Password Akun Operator / Portal', 'slug' => 'reset-portal', 'specialty' => 'Aplikasi Informatika'],
                ],
            ],
            [
                'name' => 'Pendaftaran dan Perubahan Email Bogorkab',
                'slug' => 'email-bogorkab',
                'description' => 'Pembuatan dan pengelolaan akun surat elektronik resmi Pemerintah Kabupaten Bogor (@bogorkab.go.id).',
                'icon' => 'mail',
                'sort_order' => 8,
                'subs' => [
                    ['name' => 'Pembuatan Email Dinas Baru', 'slug' => 'email-baru', 'specialty' => 'Aplikasi Informatika'],
                    ['name' => 'Pemulihan / Perubahan Email Dinas', 'slug' => 'pemulihan-email', 'specialty' => 'Aplikasi Informatika'],
                ],
            ],
            [
                'name' => 'Penutupan Domain Bogorkab',
                'slug' => 'penutupan-domain',
                'description' => 'Penutupan sementara (suspend) atau penonaktifan domain bogorkab.go.id sesuai permohonan OPD atau hasil CSIRT.',
                'icon' => 'key-round',
                'sort_order' => 9,
                'subs' => [
                    ['name' => 'Penutupan Atas Permohonan OPD', 'slug' => 'penutupan-opd', 'specialty' => 'Infrastruktur & Jaringan'],
                    ['name' => 'Suspend / Penutupan Kerentanan CSIRT', 'slug' => 'suspend-csirt', 'specialty' => 'Keamanan Informasi & Persandian'],
                ],
            ],
            [
                'name' => 'Pengaktifan Domain Bogorkab',
                'slug' => 'pengaktifan-domain',
                'description' => 'Pengaktifan ulang (unsuspend) domain bogorkab.go.id setelah perbaikan celah keamanan lolos uji Pentest CSIRT.',
                'icon' => 'shield-check',
                'sort_order' => 10,
                'subs' => [
                    ['name' => 'Pengaktifan Ulang Domain & Uji Pentest CSIRT', 'slug' => 'reaktivasi-domain-pentest', 'specialty' => 'Keamanan Informasi & Persandian'],
                ],
            ],
        ];

        $categoryMap = [];
        foreach ($catalog as $item) {
            $cat = Category::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'icon' => $item['icon'],
                    'sort_order' => $item['sort_order'],
                    'is_active' => true,
                ]
            );
            $categoryMap[$item['slug']] = $cat;

            foreach ($item['subs'] as $sub) {
                Subcategory::query()->updateOrCreate(
                    ['category_id' => $cat->id, 'slug' => $sub['slug']],
                    [
                        'name' => $sub['name'],
                        'default_specialty' => $sub['specialty'],
                        'is_active' => true,
                    ]
                );
            }
        }

        // Nonaktifkan slug kategori lama di luar 10 judul katalog resmi tanpa memutus riwayat tiket lama
        Category::query()->whereNotIn('slug', array_keys($categoryMap))->update(['is_active' => false]);

        // Seed SLA Policies
        $slaData = [
            ['priority' => Ticket::PRIORITY_CRITICAL, 'label' => 'Kritis / Darurat', 'response' => 30, 'resolution' => 240, 'warn' => 75],
            ['priority' => Ticket::PRIORITY_HIGH, 'label' => 'Prioritas / Tinggi', 'response' => 60, 'resolution' => 480, 'warn' => 80],
            ['priority' => Ticket::PRIORITY_MEDIUM, 'label' => 'Sedang', 'response' => 120, 'resolution' => 1440, 'warn' => 80],
            ['priority' => Ticket::PRIORITY_LOW, 'label' => 'Normal', 'response' => 240, 'resolution' => 2880, 'warn' => 85],
        ];

        foreach ($slaData as $row) {
            SlaPolicy::query()->updateOrCreate(
                ['priority' => $row['priority']],
                [
                    'label' => $row['label'],
                    'response_time_minutes' => $row['response'],
                    'resolution_time_minutes' => $row['resolution'],
                    'warning_threshold_percent' => $row['warn'],
                    'is_active' => true,
                ]
            );
        }

        // Seed Pengaturan Sistem
        $settings = [
            ['key' => 'agency_name', 'value' => 'Dinas Komunikasi dan Informatika Kabupaten Bogor', 'group' => 'general', 'description' => 'Nama instansi pengelola portal'],
            ['key' => 'sla_warning_threshold', 'value' => '80', 'group' => 'sla', 'description' => 'Ambang batas persentase peringatan SLA'],
            ['key' => 'working_hours', 'value' => 'Senin - Jumat, 08:00 - 16:00 WIB', 'group' => 'general', 'description' => 'Jam operasional layanan'],
        ];
        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(['key' => $setting['key']], $setting);
        }

        // Seed FAQs
        $faqs = [
            [
                'category_id' => $categoryMap['domain-bogorkab']->id,
                'question' => 'Apa saja syarat pengajuan domain *.bogorkab.go.id?',
                'answer' => 'Lampirkan Surat Permohonan Resmi dari Kepala SKPD/Camat serta rincian nama subdomain dan IP/server tujuan.',
                'sort_order' => 1,
            ],
            [
                'category_id' => $categoryMap['pengaktifan-domain']->id,
                'question' => 'Kapan pengajuan VA/Pentest dilakukan sebelum aplikasi live atau domain diaktifkan?',
                'answer' => 'Ajukan minimal 5 hari kerja sebelum peluncuran resmi dengan menyertakan URL staging serta akun uji coba atau bukti perbaikan celah.',
                'sort_order' => 2,
            ],
            [
                'category_id' => $categoryMap['perubahan-operator']->id,
                'question' => 'Bagaimana prosedur pergantian operator resmi SKPD/Desa?',
                'answer' => 'Unggah Surat Tugas operator baru yang ditandatangani pimpinan unit kerja pada formulir e-tiket.',
                'sort_order' => 3,
            ],
        ];
        foreach ($faqs as $faq) {
            Faq::query()->updateOrCreate(
                ['question' => $faq['question']],
                array_merge($faq, ['is_published' => true])
            );
        }

        // Seed Sample Tickets untuk DINKES & DISKOMINFO & KECAMATAN CIBINONG jika belum ada tiket
        if (Ticket::query()->count() === 0) {
            $dinkesUser = User::query()->where('name', 'DINKES')->first();
            $diskominfoUser = User::query()->where('name', 'DISKOMINFO')->first();
            $cibinongUser = User::query()->where('name', 'KECAMATAN CIBINONG')->first();
            $aptikaUser = User::query()->where('name', 'APLIKASI INFORMATIKA')->first();

            if ($dinkesUser && $diskominfoUser && $aptikaUser) {
                $t1 = Ticket::query()->create([
                    'ticket_number' => 'HD-'.now()->format('Y').'-00001',
                    'user_id' => $dinkesUser->id,
                    'department_id' => $dinkesUser->department_id,
                    'category_id' => $categoryMap['domain-bogorkab']->id,
                    'subcategory_id' => $categoryMap['domain-bogorkab']->subcategories()->first()?->id,
                    'assigned_technician_id' => $technicians['ADMIN-INFRA']->id,
                    'verified_by' => $aptikaUser->id,
                    'closed_by' => $dinkesUser->id,
                    'title' => 'Permohonan Subdomain simkes.bogorkab.go.id',
                    'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
                    'location_detail' => 'simkes.bogorkab.go.id',
                    'urgency' => Ticket::PRIORITY_HIGH,
                    'priority' => Ticket::PRIORITY_HIGH,
                    'status' => Ticket::STATUS_CLOSED,
                    'description' => 'Mohon aktivasi subdomain simkes.bogorkab.go.id untuk integrasi layanan puskesmas Kabupaten Bogor.',
                    'resolution_summary' => 'Subdomain dan SSL sudah aktif dan diarahkan ke server aplikasi Dinkes.',
                    'is_verified' => true,
                    'verified_at' => now()->subDays(2),
                    'first_response_at' => now()->subDays(2)->addMinutes(20),
                    'response_due_at' => now()->subDays(2)->addHour(),
                    'resolution_due_at' => now()->subDays(1),
                    'resolved_at' => now()->subDay()->subHours(2),
                    'closed_at' => now()->subDay(),
                ]);

                TicketAssignment::query()->create([
                    'ticket_id' => $t1->id,
                    'technician_id' => $technicians['ADMIN-INFRA']->id,
                    'assigned_by' => $aptikaUser->id,
                    'assignment_type' => 'initial',
                    'assigned_at' => now()->subDays(2),
                    'is_current' => true,
                ]);

                Rating::query()->create([
                    'ticket_id' => $t1->id,
                    'user_id' => $dinkesUser->id,
                    'technician_id' => $technicians['ADMIN-INFRA']->id,
                    'score' => 5,
                    'feedback' => 'Proses pengajuan domain sangat cepat dan responsif.',
                ]);

                $t2 = Ticket::query()->create([
                    'ticket_number' => 'HD-'.now()->format('Y').'-00002',
                    'user_id' => $diskominfoUser->id,
                    'department_id' => $diskominfoUser->department_id,
                    'category_id' => $categoryMap['permohonan-website-aplikasi']->id,
                    'subcategory_id' => $categoryMap['permohonan-website-aplikasi']->subcategories()->where('slug', 'permohonan-va-pentest')->value('id'),
                    'assigned_technician_id' => $technicians['ADMIN-SANDI']->id,
                    'verified_by' => $aptikaUser->id,
                    'title' => 'Pengujian Keamanan Aplikasi TALAS BOGOR v2',
                    'ticket_type' => Ticket::TYPE_SERVICE_REQUEST,
                    'location_detail' => 'talas.bogorkab.go.id',
                    'urgency' => Ticket::PRIORITY_HIGH,
                    'priority' => Ticket::PRIORITY_HIGH,
                    'status' => Ticket::STATUS_IN_PROGRESS,
                    'description' => 'Pengajuan Vulnerability Assessment sebelum rilis portal terpadu.',
                    'is_verified' => true,
                    'verified_at' => now()->subHours(4),
                    'first_response_at' => now()->subHours(3),
                    'response_due_at' => now()->subHours(3),
                    'resolution_due_at' => now()->addHours(4),
                ]);

                TicketReply::query()->create([
                    'ticket_id' => $t2->id,
                    'user_id' => $technicians['ADMIN-SANDI']->user_id,
                    'message' => 'Tim Persandian sedang menjalankan pemindaian keamanan pada endpoint staging.',
                    'is_internal_note' => false,
                ]);

                TicketHistory::query()->create([
                    'ticket_id' => $t2->id,
                    'user_id' => $diskominfoUser->id,
                    'action' => 'created',
                    'description' => 'Tiket dibuat oleh operator instansi.',
                    'created_at' => now()->subHours(5),
                ]);

                if ($cibinongUser) {
                    Ticket::query()->create([
                        'ticket_number' => 'HD-'.now()->format('Y').'-00003',
                        'user_id' => $cibinongUser->id,
                        'department_id' => $cibinongUser->department_id,
                        'category_id' => $categoryMap['pemulihan-website']->id,
                        'subcategory_id' => $categoryMap['pemulihan-website']->subcategories()->first()?->id,
                        'title' => 'Website Kecamatan Cibinong Lambat Diakses',
                        'ticket_type' => Ticket::TYPE_INCIDENT,
                        'location_detail' => 'kecamatancibinong.bogorkab.go.id',
                        'urgency' => Ticket::PRIORITY_MEDIUM,
                        'priority' => Ticket::PRIORITY_MEDIUM,
                        'status' => Ticket::STATUS_OPEN,
                        'description' => 'Halaman publik kecamatan mengalami timeout sejak pagi hari.',
                        'response_due_at' => now()->addHours(2),
                        'resolution_due_at' => now()->addHours(24),
                    ]);
                }
            }
        }
    }
}
