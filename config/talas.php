<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Snapshot Data Publik TALAS BOGOR
    |--------------------------------------------------------------------------
    | Sumber: https://talas.bogorkab.go.id/ (observasi langsung 13 Nov 2026).
    | Seluruh angka dan daftar layanan berasal dari data terverifikasi publik;
    | rincian kontak dan syarat teknis yang belum dipublikasikan ditandai
    | secara jujur tanpa klaim buatan.
    */
    'meta' => [
        'nama_portal' => 'TALAS BOGOR',
        'judul_brand' => 'Talas Bogor',
        'kepanjangan' => 'Portal Layanan & Aplikasi Kabupaten Bogor',
        'instansi' => 'Dinas Komunikasi dan Informatika Kabupaten Bogor',
        'sumber_url' => 'https://talas.bogorkab.go.id/',
        'login_url' => 'https://talas.bogorkab.go.id/?slogin=1',
        'admin_login_url' => 'https://talas.bogorkab.go.id/index.php?pgtype=admin',
        'sop_archive_url' => 'https://talas.bogorkab.go.id/index.php?pgtype=soplayanan',
        'sop_base_url' => '/upl/soplayanan/',
        'dashboard_layanan_url' => '/dashboardlayanan',
        'assesment_url' => '/dashboardlayanan?xpage=assesment&cdx=3cc5f84b04af9e19e8eeaeb6b1b8321a',
        'skm_url' => '/skm',
        'skm_embed_url' => 'https://devlop.bogorkab.go.id/index-skp/dashboard.php?page_code=D13k0m1nf0',
        'spbe_url' => 'https://talas.bogorkab.go.id/index.php?pgtype=spbe',
        'smartcity_url' => 'https://talas.bogorkab.go.id/index.php?pgtype=smartcity',
        'chikiber_url' => '/chikiber',
        'scoreweb_kec_url' => '/dashboardlayanan?xpage=website_kec&cdx=fafaa4fef83c98a87caac05610503698',
        'scoreweb_kel_url' => '/dashboardlayanan?xpage=website_kel&cdx=ce45724ccb893d1c73a8ae197d1bce8b',
        'tanggal_observasi' => '13 November 2026',
        'hak_cipta' => '2022 - 2026',
        'kontak' => [
            'alamat' => 'Jalan Tegar Beriman, Cibinong, Kabupaten Bogor',
            'telepon' => '(021) 8758605',
            'email' => 'diskominfo@bogorkab.go.id',
            'saluran' => 'Layanan daring & tiket operator melalui Portal Login resmi TALAS BOGOR',
            'jam_layanan' => 'Mengikuti jam kerja Pemerintah Kabupaten Bogor',
        ],
    ],

    'hero' => [
        'judul' => 'Portal Layanan & Aplikasi Digital',
        'ringkasan' => 'Pusat layanan domain, hosting, email dinas, audit keamanan aplikasi, serta tiket penanganan gangguan resmi Pemerintah Kabupaten Bogor.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rekapitulasi Jumlah Layanan (#rekap)
    |--------------------------------------------------------------------------
    */
    'rekap' => [
        [
            'kode' => 'aplikasi',
            'label' => 'Aplikasi',
            'judul_lengkap' => 'Aplikasi Perangkat Daerah',
            'jumlah' => 239,
            'max_referensi' => 416,
            'bar_color' => '#1e40af',
            'keterangan' => 'Tersebar pada 42 instansi dan perangkat daerah',
            'sumber' => 'Direktori Aplikasi',
        ],
        [
            'kode' => 'website',
            'label' => 'Website bogorkab.go.id',
            'judul_lengkap' => 'Website Resmi bogorkab.go.id',
            'jumlah' => 100,
            'max_referensi' => 416,
            'bar_color' => '#1d4ed8',
            'keterangan' => '1 Pemkab, 38 OPD/SKPD, 40 Kecamatan, 19 Kelurahan, 2 Lainnya',
            'sumber' => 'Direktori Website',
        ],
        [
            'kode' => 'desaid',
            'label' => 'Website desa.id',
            'judul_lengkap' => 'Website Desa (desa.id)',
            'jumlah' => 416,
            'max_referensi' => 416,
            'bar_color' => '#0e7490',
            'keterangan' => '416 desa aktif pada platform SIDEKA-NG',
            'sumber' => 'Direktori Desa.id',
        ],
        [
            'kode' => 'total',
            'label' => 'Total Layanan Tercatat',
            'judul_lengkap' => 'Total Layanan di Kabupaten Bogor',
            'jumlah' => 755,
            'max_referensi' => 755,
            'bar_color' => '#b45309',
            'keterangan' => 'Akumulasi aplikasi perangkat daerah, website bogorkab.go.id, dan website desa.id',
            'sumber' => 'Rekapitulasi Publik',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 10 Layanan Utama TALAS BOGOR (Sesuai Judul 10 SOP Resmi Diskominfo)
    |--------------------------------------------------------------------------
    */
    'layanan_utama' => [
        [
            'slug' => 'siklus-pengembangan-aplikasi',
            'nama' => 'Standar Teknis Siklus Pengembangan Aplikasi',
            'kategori' => 'Tata Kelola Aplikasi',
            'filter_group' => 'aplikasi',
            'sasaran' => 'Perangkat Daerah & Pengembang Aplikasi',
            'ikon' => 'file-text',
            'icon_path' => 'images/icons/layanan/sop-document.svg',
            'kode_sop' => 'SOP 01',
            'sop_refs' => ['SOP 01'],
            'has_dedicated_sop' => true,
            'mutu_baku' => 'Standar SDLC · SKPL, Design System, Pengujian, & User Manual',
            'pelaksana' => 'Bidang Aplikasi Informatika & Tim CSIRT Diskominfo',
            'ringkasan' => 'Acuan baku siklus pengembangan perangkat lunak pemerintah daerah mulai dari perencanaan kebutuhan, perancangan sistem, pengujian fungsional/keamanan, hingga dokumentasi pengguna.',
            'rujukan_sop' => 'SOP 01: Standar Teknis Siklus Pengembangan Aplikasi',
            'syarat_catatan' => 'Seluruh aplikasi baru maupun pengembangan fitur wajib memenuhi standar dokumen SKPL, Design System, Dokumen Pengujian Fungsional / Assessment Test (Pentest), dan User Manual sebelum ditayangkan di Pusat Data.',
            'kelengkapan' => [
                'Dokumen Spesifikasi Kebutuhan Perangkat Lunak (SKPL) dan Kerangka Acuan Kerja (KAK).',
                'Dokumen Design System, hasil pengujian fungsional & Pentest (Tim CSIRT), serta User Manual.',
            ],
            'alur' => [
                ['tahap' => 'Penyusunan analisis kebutuhan & dokumen SKPL oleh Perangkat Daerah / Tim Pengembang', 'waktu' => 'Tahap 1'],
                ['tahap' => 'Perancangan arsitektur, basis data, dan antarmuka (Design System)', 'waktu' => 'Tahap 2'],
                ['tahap' => 'Pembangunan kode aplikasi sesuai standar keamanan pemrograman', 'waktu' => 'Tahap 3'],
                ['tahap' => 'Pengujian kelaikan fungsional & keamanan sistem (Pentest) bersama Tim CSIRT', 'waktu' => 'Tahap 4'],
                ['tahap' => 'Penyusunan User Manual, serah terima dokumentasi, & peluncuran produksi', 'waktu' => 'Tahap 5'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Perbup Bogor 37/2021 & 122/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'permohonan-website-aplikasi',
            'nama' => 'Permohonan Layanan Website dan Aplikasi',
            'kategori' => 'Permohonan Baru',
            'filter_group' => 'aplikasi',
            'sasaran' => 'Perangkat Daerah & Unit Kerja',
            'ikon' => 'server',
            'icon_path' => 'images/icons/layanan/domain-hosting.svg',
            'kode_sop' => 'SOP 02',
            'sop_refs' => ['SOP 02'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '9 tahap · Coding 14 hari, CSIRT 2 hari, Hosting Pusat Data',
            'pelaksana' => 'Bidang Aptika, Tim CSIRT, & Bidang Infrastruktur (Pusat Data)',
            'ringkasan' => 'Pengajuan permohonan pembuatan website atau aplikasi baru beserta penyediaan domain dan alokasi server hosting pada Pusat Data Diskominfo.',
            'rujukan_sop' => 'SOP 02: Permohonan Layanan Website dan Aplikasi',
            'syarat_catatan' => 'Permohonan baru melampirkan Nota Dinas/Surat Permohonan dan KAK serta mengikuti standar siklus pengembangan aplikasi dan pengujian keamanan Tim CSIRT sebelum penayangan cPanel.',
            'kelengkapan' => [
                'Nota Dinas (internal) atau Surat Permohonan resmi OPD kepada Kepala Diskominfo Kabupaten Bogor.',
                'Kerangka Acuan Kerja (KAK) serta dokumen spesifikasi kebutuhan sistem.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan Nota Dinas / Surat Permohonan OPD beserta KAK melalui TALAS BOGOR', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi berkas portal & rekomendasi teknis Kabid Aplikasi Informatika', 'waktu' => '2 x 1 hari'],
                ['tahap' => 'Proses pembangunan aplikasi & kelengkapan dokumentasi teknis', 'waktu' => '14 hari'],
                ['tahap' => 'Pengujian kelaikan fungsi & keamanan aplikasi bersama Tim CSIRT Diskominfo', 'waktu' => '2 hari'],
                ['tahap' => 'Penyediaan server hosting di Pusat Data / peluncuran cPanel, laporan progres, update tiket, & arsip', 'waktu' => '4 x 1 hari'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Perbup Bogor 37/2021 & 122/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'perubahan-website-aplikasi',
            'nama' => 'Pengembangan dan Perubahan Layanan Website dan Aplikasi',
            'kategori' => 'Perubahan Layanan',
            'filter_group' => 'aplikasi',
            'sasaran' => 'Perangkat Daerah & Pengelola Aplikasi Eksisting',
            'ikon' => 'sliders',
            'icon_path' => 'images/icons/layanan/setting-domain.svg',
            'kode_sop' => 'SOP 03',
            'sop_refs' => ['SOP 03'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '10 tahap · Akses Pusat Data, Coding 14 hari, CSIRT 2 hari',
            'pelaksana' => 'Bidang Aptika, Tim CSIRT, & Bidang Infrastruktur (Pusat Data)',
            'ringkasan' => 'Pengembangan lanjutan, penambahan modul, atau perubahan fitur pada website dan aplikasi pemerintahan yang sudah berjalan di Pusat Data.',
            'rujukan_sop' => 'SOP 03: Pengembangan dan Perubahan Layanan Website dan Aplikasi',
            'syarat_catatan' => 'Perubahan fitur mencakup permohonan resmi OPD, pembukaan akses source code & database di Pusat Data, uji kelaikan CSIRT (2 hari), serta rilis ulang pada cPanel.',
            'kelengkapan' => [
                'Nota Dinas atau Surat Permohonan perubahan layanan website/aplikasi kepada Kepala Diskominfo.',
                'Rincian perubahan fitur/modul serta koordinasi akses source code dan database di Pusat Data.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan Nota Dinas / Surat Permohonan perubahan fitur oleh OPD', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi berkas & rekomendasi teknis Kabid Aplikasi Informatika', 'waktu' => '2 x 1 hari'],
                ['tahap' => 'Pembukaan akses source code dan database Pusat Data bersama Bidang Infrastruktur', 'waktu' => '1 hari'],
                ['tahap' => 'Proses pengembangan dan penyesuaian fitur aplikasi', 'waktu' => '14 hari'],
                ['tahap' => 'Uji kelaikan fungsi & keamanan ulang oleh Tim CSIRT sebelum peluncuran cPanel', 'waktu' => '2 hari + 4 x 1 hari'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Perbup Bogor 37/2021 & 122/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'pemulihan-website',
            'nama' => 'Penanganan Gangguan dan Pemulihan Layanan Website dan Aplikasi',
            'kategori' => 'Pemulihan & Gangguan',
            'filter_group' => 'operasional',
            'sasaran' => 'OPD, Kecamatan, dan Desa',
            'ikon' => 'wrench',
            'icon_path' => 'images/icons/layanan/pemulihan-website.svg',
            'kode_sop' => 'SOP 04',
            'sop_refs' => ['SOP 04'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '10 tahap · Perbaikan s.d. 14 hari + CSIRT 2 hari',
            'pelaksana' => 'Bidang Aptika, Tim CSIRT, & Bidang Infrastruktur (Pusat Data)',
            'ringkasan' => 'Pelaporan dan pemulihan website maupun aplikasi yang mengalami gangguan operasional atau insiden siber lewat tiket daring TALAS BOGOR.',
            'rujukan_sop' => 'SOP 04: Penanganan Gangguan dan Pemulihan Layanan Website dan Aplikasi',
            'syarat_catatan' => 'Memerlukan Nota Dinas (internal) atau Surat Permohonan (eksternal) penanganan gangguan beserta kronologi kejadian dan pencatatan tiket pada portal TALAS BOGOR.',
            'kelengkapan' => [
                'Nota Dinas (internal) atau Surat Permohonan resmi (eksternal) penanganan gangguan website/aplikasi.',
                'Laporan atau kronologi gangguan operasional serta bukti tangkapan layar error pada portal.',
            ],
            'sorotan_alur' => [
                ['judul' => '01. Tiket & Pusat Data', 'ringkas' => 'Nota Dinas, kronologi insiden, & akses source code (1 hari/tahap)'],
                ['judul' => '02. Pemulihan Sistem', 'ringkas' => 'Penelusuran akar error & perbaikan aplikasi (s.d. 14 hari)'],
                ['judul' => '03. CSIRT & cPanel', 'ringkas' => 'Uji keamanan ulang (2 hari) & peluncuran produksi (1 hari)'],
            ],
            'alur' => [
                ['tahap' => 'Pelaporan tiket gangguan + Nota Dinas beserta kronologi kejadian', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi laporan gangguan & rekomendasi Kabid Aplikasi Informatika', 'waktu' => '2 x 1 hari'],
                ['tahap' => 'Pembukaan akses source code dan database bersama Bidang Infrastruktur (Pusat Data)', 'waktu' => '1 hari'],
                ['tahap' => 'Penelusuran akar gangguan, pemulihan sistem, dan perbaikan kode', 'waktu' => '14 hari'],
                ['tahap' => 'Pengujian keamanan ulang bersama Tim CSIRT & peluncuran ulang cPanel', 'waktu' => '2 hari + 1 hari'],
                ['tahap' => 'Laporan hasil pemulihan, pembaruan tiket selesai, & pengarsipan dokumen', 'waktu' => '3 x 1 hari'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Perbup Bogor 37/2021 & 122/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'domain-bogorkab',
            'nama' => 'Pendaftaran dan Perubahan Domain Bogorkab',
            'kategori' => 'Domain bogorkab.go.id',
            'filter_group' => 'domain',
            'sasaran' => 'OPD, Kecamatan, dan Kelurahan',
            'ikon' => 'globe',
            'icon_path' => 'images/icons/layanan/domain-bogorkab.svg',
            'kode_sop' => 'SOP 05',
            'sop_refs' => ['SOP 05'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '7 tahap · Konfigurasi DNS Webmin',
            'pelaksana' => 'Bidang Aplikasi Informatika (Tim Pengelola Domain)',
            'ringkasan' => 'Pendaftaran subdomain baru maupun perubahan konfigurasi dan setting DNS resmi di bawah ekosistem bogorkab.go.id.',
            'rujukan_sop' => 'SOP 05: Pendaftaran dan Perubahan Domain Bogorkab',
            'syarat_catatan' => 'Kelengkapan formal berupa Surat Permohonan Pendaftaran/Perubahan Domain OPD; pengajuan DNS menyertakan nama kegiatan dinas, usulan subdomain bogorkab.go.id, dan IP public server tujuan untuk konfigurasi Webmin.',
            'kelengkapan' => [
                'Surat Permohonan Pendaftaran/Perubahan Domain resmi dari pimpinan Perangkat Daerah.',
                'Data teknis konfigurasi DNS: nama kegiatan dinas, usulan nama subdomain bogorkab.go.id, dan alamat IP public server aktif.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan permohonan domain beserta data IP public & subdomain oleh OPD', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi berkas dan pencatatan pada aplikasi TALAS BOGOR', 'waktu' => '1 hari'],
                ['tahap' => 'Pemrosesan antrean pendaftaran / perubahan domain pada sistem layanan', 'waktu' => '1 hari'],
                ['tahap' => 'Konfigurasi record DNS subdomain bogorkab.go.id melalui Webmin', 'waktu' => '1 hari'],
                ['tahap' => 'Laporan progres ke OPD pemohon, pembaruan tiket selesai, & pengarsipan', 'waktu' => '3 x 1 hari'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Permenkominfo RI No. 5/2015, Perbup Bogor 37/2021 & 122/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'domain-desa-id',
            'nama' => 'Pendaftaran Domain Desa.id',
            'kategori' => 'Domain desa.id',
            'filter_group' => 'domain',
            'sasaran' => 'Pemerintah Desa se-Kabupaten Bogor',
            'ikon' => 'building',
            'icon_path' => 'images/icons/layanan/domain-desaid.svg',
            'kode_sop' => 'SOP 06',
            'sop_refs' => ['SOP 06'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '7 tahap · Persetujuan Kemenkominfo (7 hari)',
            'pelaksana' => 'Seksi Integrasi & Interoperabilitas Aplikasi dan Kemenkominfo',
            'ringkasan' => 'Fasilitasi pengajuan domain resmi desa.id bagi Pemerintah Desa sesuai regulasi Permenkominfo Nomor 5 Tahun 2015.',
            'rujukan_sop' => 'SOP 06: Pendaftaran Domain Desa.id',
            'syarat_catatan' => 'Memerlukan Surat Kuasa Pendaftaran Domain dari Kepala Desa kepada Diskominfo untuk pengajuan registrasi resmi ke Kementerian Kominfo.',
            'kelengkapan' => [
                'Surat Kuasa Pendaftaran Domain desa.id yang ditandatangani Kepala Desa kepada Diskominfo Kabupaten Bogor (Seksi Integrasi & Interoperabilitas Aplikasi).',
                'Identitas resmi desa pemohon serta dokumen pendukung sesuai ketentuan registrasi nama domain desa.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan permohonan domain dan Surat Kuasa dari Pemerintah Desa', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi berkas permohonan pada portal TALAS BOGOR', 'waktu' => '1 hari'],
                ['tahap' => 'Pengajuan registrasi domain desa.id kepada Kementerian Kominfo', 'waktu' => '1 hari'],
                ['tahap' => 'Proses verifikasi dan persetujuan domain resmi oleh Kemenkominfo', 'waktu' => '7 hari'],
                ['tahap' => 'Pemberitahuan aktivasi ke desa, pembaruan tiket selesai, & pencatatan database desa/SIEMON', 'waktu' => '3 x 1 hari'],
            ],
            'dasar_hukum' => 'Permenkominfo RI No. 5/2015 tentang Registrasi Nama Domain Instansi Penyelenggara Negara & Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'perubahan-operator',
            'nama' => 'Pendaftaran dan Perubahan Operator Website',
            'kategori' => 'Pengelolaan Operator',
            'filter_group' => 'operasional',
            'sasaran' => 'SKPD, Kecamatan, dan Desa',
            'ikon' => 'users',
            'icon_path' => 'images/icons/layanan/perubahan-operator.svg',
            'kode_sop' => 'SOP 07',
            'sop_refs' => ['SOP 07'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '6 tahap · Berita Acara User ID & Password',
            'pelaksana' => 'Bidang Aplikasi Informatika (Tim Pengelola Operator)',
            'ringkasan' => 'Penetapan operator baru, mutasi penanggung jawab, maupun pemulihan akses akun pengelola website dan tiket instansi.',
            'rujukan_sop' => 'SOP 07: Pendaftaran dan Perubahan Operator Website',
            'syarat_catatan' => 'Pengajuan memuat Nama, NIP, No. Telepon, dan Email aktif operator resmi disertai penerbitan Berita Acara Penyerahan User ID & Password.',
            'kelengkapan' => [
                'Informasi resmi / surat pengantar penugasan operator dari Kepala Desa atau pimpinan Perangkat Daerah.',
                'Data wajib pengelola website: Nama Lengkap, NIP, Nomor Telepon aktif, dan Alamat Email resmi/aktif.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan data pendaftaran / perubahan operator dari Kepala Desa atau SKPD', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi kelengkapan data pengelola pada aplikasi TALAS BOGOR', 'waktu' => '1 hari'],
                ['tahap' => 'Pemrosesan pembaruan kredensial pengelola website instansi', 'waktu' => '1 hari'],
                ['tahap' => 'Penerbitan Berita Acara Penyerahan User ID dan Password operator resmi', 'waktu' => '1 hari'],
                ['tahap' => 'Pembaruan status tiket selesai dan pelaporan arsip', 'waktu' => '2 x 1 hari'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Perbup Bogor 122/2021, dan Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'email-bogorkab',
            'nama' => 'Pendaftaran dan Perubahan Email Bogorkab',
            'kategori' => 'Layanan Email Dinas',
            'filter_group' => 'operasional',
            'sasaran' => 'OPD, Kecamatan, dan Aparatur Terkait',
            'ikon' => 'mail',
            'icon_path' => 'images/icons/layanan/email-bogorkab.svg',
            'kode_sop' => 'SOP 08',
            'sop_refs' => ['SOP 08'],
            'has_dedicated_sop' => true,
            'mutu_baku' => '7 tahap · Pembuatan akun iRedAdmin',
            'pelaksana' => 'Bidang Aplikasi Informatika (Tim Administrator Email Dinas)',
            'ringkasan' => 'Pembuatan baru atau penyesuaian akun surat elektronik kedinasan resmi berdomain bogorkab.go.id melalui server iRedAdmin.',
            'rujukan_sop' => 'SOP 08: Pendaftaran dan Perubahan Email Bogorkab',
            'syarat_catatan' => 'Kelengkapan formal berupa Surat Permohonan Pendaftaran/Perubahan Email instansi disertai rincian daftar akun untuk diproses pada server iRedAdmin.',
            'kelengkapan' => [
                'Surat Permohonan Pendaftaran atau Perubahan Email Kedinasan berdomain bogorkab.go.id.',
                'Daftar nama pemohon, jabatan/unit kerja, dan usulan alamat email kedinasan terkait.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan Surat Permohonan dan data lampiran oleh instansi pemohon', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi berkas dan pemrosesan antrean melalui sistem layanan TALAS', 'waktu' => '2 x 1 hari'],
                ['tahap' => 'Pembuatan / penyesuaian akun resmi pada server email iRedAdmin (@bogorkab.go.id)', 'waktu' => '1 hari'],
                ['tahap' => 'Penyampaian informasi akun ke pemohon, update tiket selesai, & pengarsipan', 'waktu' => '3 x 1 hari'],
            ],
            'dasar_hukum' => 'Perpres 95/2018 (SPBE), Perbup Bogor 122/2021, dan Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'penutupan-domain',
            'nama' => 'Penutupan Domain Bogorkab',
            'kategori' => 'Domain bogorkab.go.id',
            'filter_group' => 'domain',
            'sasaran' => 'OPD, Kecamatan, & Tim Monitoring CSIRT',
            'ikon' => 'key',
            'icon_path' => 'images/icons/layanan/reset-password.svg',
            'kode_sop' => 'SOP 09',
            'sop_refs' => ['SOP 09'],
            'has_dedicated_sop' => true,
            'mutu_baku' => 'Suspend sementara / penutupan permanen domain',
            'pelaksana' => 'Bidang Aplikasi Informatika & Tim CSIRT Diskominfo',
            'ringkasan' => 'Penutupan sementara (suspend) atau penonaktifan permanen subdomain bogorkab.go.id atas permohonan OPD maupun temuan kerentanan keamanan.',
            'rujukan_sop' => 'SOP 09: Penutupan Domain Bogorkab',
            'syarat_catatan' => 'Dilaksanakan berdasarkan Surat Permohonan Penutupan Domain dari OPD pemilik layanan atau Laporan Kerentanan hasil Monitoring Cyber Tim CSIRT Diskominfo.',
            'kelengkapan' => [
                'Surat Permohonan Penutupan Domain dari Perangkat Daerah pemilik layanan, atau',
                'Laporan temuan kerentanan keamanan / insiden siber dari Monitoring Cyber Tim CSIRT.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan permohonan penutupan OPD atau penerimaan laporan kerentanan Tim CSIRT', 'waktu' => '1 hari'],
                ['tahap' => 'Verifikasi status domain & pencatatan pada portal TALAS BOGOR', 'waktu' => '1 hari'],
                ['tahap' => 'Penonaktifan record DNS / status suspend domain pada Webmin & server Pusat Data', 'waktu' => '1 hari'],
                ['tahap' => 'Pemberitahuan resmi ke OPD & Tim CSIRT serta pengarsipan tiket', 'waktu' => '1 hari'],
            ],
            'dasar_hukum' => 'Permenkominfo RI No. 5/2015, Perbup Bogor 37/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
        [
            'slug' => 'pengaktifan-domain',
            'nama' => 'Pengaktifan Domain Bogorkab',
            'kategori' => 'Domain bogorkab.go.id',
            'filter_group' => 'domain',
            'sasaran' => 'OPD & Pengelola Domain Pasca-Suspend',
            'ikon' => 'shield',
            'icon_path' => 'images/icons/layanan/va-pentest.svg',
            'kode_sop' => 'SOP 10',
            'sop_refs' => ['SOP 10'],
            'has_dedicated_sop' => true,
            'mutu_baku' => 'Re-aktivasi domain wajib lolos uji Pentest CSIRT',
            'pelaksana' => 'Tim CSIRT, Bidang Persandian, & Bidang Aplikasi Informatika',
            'ringkasan' => 'Pengaktifan kembali (unsuspend) subdomain bogorkab.go.id setelah pengelola memperbaiki celah keamanan dan lolos uji Pentest Tim CSIRT.',
            'rujukan_sop' => 'SOP 10: Pengaktifan Domain Bogorkab',
            'syarat_catatan' => 'Domain yang pernah ditutup sementara wajib melampirkan bukti perbaikan kerentanan dan dinyatakan lolos uji Penetration Testing (VA/Pentest) oleh Tim CSIRT.',
            'kelengkapan' => [
                'Surat Permohonan Pengaktifan Kembali Domain dari Perangkat Daerah.',
                'Bukti perbaikan celah kerentanan aplikasi/server untuk verifikasi uji Pentest Tim CSIRT.',
            ],
            'alur' => [
                ['tahap' => 'Pengajuan permohonan re-aktivasi domain beserta laporan perbaikan oleh OPD', 'waktu' => '1 hari'],
                ['tahap' => 'Pengujian keamanan ulang (VA / Pentest) oleh Tim CSIRT Diskominfo', 'waktu' => '2 hari'],
                ['tahap' => 'Evaluasi kelulusan Pentest & persetujuan pengaktifan ulang domain pada Webmin', 'waktu' => '1 hari'],
                ['tahap' => 'Pemberitahuan aktivasi domain kembali ke OPD, pembaruan tiket selesai, & arsip', 'waktu' => '1 hari'],
            ],
            'dasar_hukum' => 'Permenkominfo RI No. 5/2015, Perbup Bogor 37/2021, serta Kepkadis Diskominfo No. 000.8/241/KPTS/II/2024.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar 10 Dokumen SOP Resmi Diskominfo
    |--------------------------------------------------------------------------
    */
    'sop' => [
        [
            'kode' => 'SOP 01',
            'nama' => 'Standar Teknis Siklus Pengembangan Aplikasi',
            'kategori' => 'Tata Kelola Aplikasi',
            'dokumen' => 'SOP_PA_01.pdf',
        ],
        [
            'kode' => 'SOP 02',
            'nama' => 'Permohonan Layanan Website dan Aplikasi',
            'kategori' => 'Permohonan Baru',
            'dokumen' => 'SOP_PA_02.pdf',
        ],
        [
            'kode' => 'SOP 03',
            'nama' => 'Pengembangan dan Perubahan Layanan Website dan Aplikasi',
            'kategori' => 'Perubahan Layanan',
            'dokumen' => 'SOP_PA_03.pdf',
        ],
        [
            'kode' => 'SOP 04',
            'nama' => 'Penanganan Gangguan dan Pemulihan Layanan Website dan Aplikasi',
            'kategori' => 'Pemulihan & Gangguan',
            'dokumen' => 'SOP_PA_04.pdf',
        ],
        [
            'kode' => 'SOP 05',
            'nama' => 'Pendaftaran dan Perubahan Domain Bogorkab',
            'kategori' => 'Domain bogorkab.go.id',
            'dokumen' => 'SOP_PA_05.pdf',
        ],
        [
            'kode' => 'SOP 06',
            'nama' => 'Pendaftaran Domain Desa.id',
            'kategori' => 'Domain desa.id',
            'dokumen' => 'SOP_PA_06.pdf',
        ],
        [
            'kode' => 'SOP 07',
            'nama' => 'Pendaftaran dan Perubahan Operator Website',
            'kategori' => 'Pengelolaan Operator',
            'dokumen' => 'SOP_PA_07.pdf',
        ],
        [
            'kode' => 'SOP 08',
            'nama' => 'Pendaftaran dan Perubahan Email Bogorkab',
            'kategori' => 'Layanan Email Dinas',
            'dokumen' => 'SOP_PA_08.pdf',
        ],
        [
            'kode' => 'SOP 09',
            'nama' => 'Penutupan Domain Bogorkab',
            'kategori' => 'Domain bogorkab.go.id',
            'dokumen' => 'SOP_PA_09.pdf',
        ],
        [
            'kode' => 'SOP 10',
            'nama' => 'Pengaktifan Domain Bogorkab',
            'kategori' => 'Domain bogorkab.go.id',
            'dokumen' => 'SOP_PA_10.pdf',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ekosistem Tautan Terverifikasi (Situs Resmi Diskominfo)
    |--------------------------------------------------------------------------
    */
    'ekosistem' => [
        [
            'kode' => 'login',
            'label' => 'Portal Login & Admin',
            'metrik' => '497 Akun Peran',
            'url' => 'https://talas.bogorkab.go.id/?slogin=1',
            'keterangan' => 'Akses operator SKPD (38), Kecamatan (40), Desa (416), dan Admin Diskominfo (3)',
        ],
        [
            'kode' => 'sop',
            'label' => 'SOP Layanan (PDF)',
            'metrik' => '10 Dokumen Resmi',
            'url' => 'https://talas.bogorkab.go.id/index.php?pgtype=soplayanan',
            'keterangan' => 'Repositori standar operasional layanan website, domain, dan penanganan insiden',
        ],
        [
            'kode' => 'dashboard',
            'label' => 'Dashboard Layanan',
            'metrik' => '195 Aplikasi Aktif',
            'url' => '/dashboardlayanan',
            'keterangan' => 'Sebaran 239 aplikasi (159 Server Diskominfo, 36 Server Dinas) serta asesmen 57 layanan',
            'tautan_sekunder' => [
                'label' => 'Asesmen 57 Layanan',
                'url' => '/dashboardlayanan?xpage=assesment&cdx=3cc5f84b04af9e19e8eeaeb6b1b8321a',
            ],
        ],
        [
            'kode' => 'skm',
            'label' => 'Dashboard SKM',
            'metrik' => '14.737 Responden',
            'positif_persen' => '63,2%',
            'url' => '/skm',
            'keterangan' => 'Survei 78 PD: Positif 9.318 (63,2%), Netral 3.164 (21,5%), Negatif 2.255 (15,3%)',
        ],
        [
            'kode' => 'scoreweb-kec',
            'label' => 'Scoreweb Wilayah',
            'metrik' => '40 Kec & 19 Kel',
            'url' => '/dashboardlayanan?xpage=website_kec&cdx=fafaa4fef83c98a87caac05610503698',
            'keterangan' => 'Pemeringkatan kualitas pengelolaan website resmi 40 Kecamatan dan 19 Kelurahan',
            'tautan_sekunder' => [
                'label' => 'Scoreweb Kelurahan (19)',
                'url' => '/dashboardlayanan?xpage=website_kel&cdx=ce45724ccb893d1c73a8ae197d1bce8b',
            ],
        ],
        [
            'kode' => 'chikiber',
            'label' => 'Chikiber',
            'metrik' => '12 Edisi Bulanan',
            'url' => '/chikiber',
            'keterangan' => 'Buletin infografis keamanan siber Januari-Desember (48 materi kewaspadaan digital)',
        ],
    ],

    'portal_roles' => [
        [
            'key' => 'skpd',
            'peran' => 'Operator SKPD',
            'tab_label' => 'SKPD / OPD',
            'jumlah' => 38,
            'ikon' => 'landmark',
            'pengguna' => 'Operator resmi perangkat daerah / SKPD yang mengelola website, aplikasi, dan pengajuan e-tiket ke Diskominfo.',
            'keterangan' => 'Pengelola website dan aplikasi perangkat daerah',
            'layanan' => [
                'Pengajuan & pelacakan e-tiket layanan SKPD (10 katalog layanan)',
                'Permohonan website, aplikasi baru, dan hosting Pusat Data / VPS',
                'Pendaftaran/perubahan domain *.bogorkab.go.id & email @bogorkab.go.id',
                'Pengajuan uji keamanan (VA/Pentest), pemulihan gangguan, & reaktivasi domain',
            ],
            'rujukan' => 'SOP 01 s.d. SOP 05, SOP 07 s.d. SOP 10 · Portal E-Tiket Operator',
        ],
        [
            'key' => 'kec',
            'peran' => 'Operator Kecamatan',
            'tab_label' => 'Kecamatan',
            'jumlah' => 40,
            'ikon' => 'building',
            'pengguna' => 'Operator resmi pemerintah kecamatan untuk pengelolaan domain, akun operator wilayah, dan e-tiket layanan.',
            'keterangan' => 'Pengelola domain dan pelaporan tiket kecamatan',
            'layanan' => [
                'Pengajuan & pelacakan e-tiket layanan website resmi kecamatan',
                'Pendaftaran/perubahan subdomain kecamatan & email @bogorkab.go.id',
                'Permohonan perubahan penanggung jawab & reset akun operator wilayah',
                'Pelaporan gangguan situs kecamatan/kelurahan & pemantauan status SLA',
            ],
            'rujukan' => 'SOP 04, SOP 05, SOP 07, & SOP 08 · Portal E-Tiket Kecamatan',
        ],
        [
            'key' => 'desa',
            'peran' => 'Operator Desa',
            'tab_label' => 'Desa (desa.id)',
            'jumlah' => 416,
            'ikon' => 'house',
            'pengguna' => 'Operator resmi pemerintah desa yang mengelola domain *.desa.id berbasis SIDEKA-NG dan pengajuan e-tiket desa.',
            'keterangan' => 'Pengelola domain desa.id berbasis SIDEKA-NG',
            'layanan' => [
                'Pengajuan pendaftaran & perpanjangan domain resmi *.desa.id',
                'Sinkronisasi data & pemulihan layanan website desa berbasis SIDEKA-NG',
                'Pendaftaran/pergantian operator resmi & reset password portal desa',
                'Pelaporan gangguan teknis situs desa & pemantauan status e-tiket desa',
            ],
            'rujukan' => 'SOP 04, SOP 06, SOP 07, & Permenkominfo Nomor 5 Tahun 2015',
        ],
        [
            'key' => 'admin',
            'peran' => 'Admin Diskominfo',
            'tab_label' => 'Admin Diskominfo',
            'jumlah' => 3,
            'ikon' => 'users',
            'pengguna' => 'Verifikator dan pengelola teknis Diskominfo (Aplikasi Informatika, Infrastruktur Teknologi, dan Persandian).',
            'keterangan' => 'Koordinator teknis dan verifikator pusat layanan',
            'layanan' => [
                'Data Tiket Layanan (permohonan masuk, verifikasi, penugasan bidang, & riwayat DB)',
                'Data Aplikasi (inventaris, hosting, & status operasional aplikasi perangkat daerah)',
                'Data Website Instansi (query Kabupaten, Dinas, Kecamatan, Kelurahan, Desa, & Lainnya)',
                'Data Email Bogorkab serta pengaturan katalog layanan, akun instansi, SLA, & laporan',
            ],
            'unit_bidang' => ['Aplikasi Informatika', 'Infrastruktur Teknologi', 'Persandian'],
            'rujukan' => 'Dashboard Admin TALAS BOGOR (Aplikasi Informatika, Infrastruktur Teknologi, Persandian)',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ringkasan Direktori (#direktori) - Metadata Agregat Terverifikasi
    |--------------------------------------------------------------------------
    */
    'direktori' => [
        'aplikasi' => [
            'judul' => 'Aplikasi Perangkat Daerah',
            'judul_singkat' => 'Aplikasi',
            'subjudul' => 'Rekapitulasi jumlah aplikasi domain bogorkab.go.id pada 42 instansi perangkat daerah',
            'total_baris_asli' => 42,
            'total_item' => 239,
            'hosting_ringkas' => 'Hosting Server Diskominfo: 159 · Hosting Lainnya: 37 · Server Dinas: 36 · Colocation Luar: 4 · PC/Localhost: 3',
            'assesment_ringkas' => [
                'total_dinilai' => 57,
                'total_aplikasi' => 239,
                'aspek' => 'Resiko (54), Relasi (51), BCP (48), Perubahan (47), SKM (46), Pengetahuan (45), API (39), SLA (33)',
            ],
            'jenis_ringkas' => 'Pelayanan Publik (83) · Administrasi Pemerintahan (61) · Publikasi/Informasi Digital (47) · Kepegawaian/Kinerja (17) · Aplikasi Khusus (8) · Perencanaan/Keuangan/Penganggaran (8) · Kearsipan (6) · Pengelolaan Barang/Jasa/Aset (6) · Pengaduan/Pengawasan (3)',
            'kartu_kpi' => [
                ['kode' => 'total', 'label' => 'Total Aplikasi', 'nilai' => '239', 'nada' => 'primary'],
                ['kode' => 'aktif', 'label' => 'Aplikasi Aktif', 'nilai' => '195', 'nada' => 'emerald'],
                ['kode' => 'nonaktif', 'label' => 'Tidak Aktif', 'nilai' => '36', 'nada' => 'amber'],
                ['kode' => 'unused', 'label' => 'Tidak Digunakan', 'nilai' => '8', 'nada' => 'neutral'],
            ],
        ],
        'website' => [
            'judul' => 'Website Resmi bogorkab.go.id',
            'judul_singkat' => 'Website',
            'subjudul' => 'Website resmi instansi Pemerintah Kabupaten Bogor dengan domain bogorkab.go.id',
            'total_baris_asli' => 100,
            'total_item' => 100,
            'wilayah_ringkas' => '1 Pemkab · 38 SKPD · 40 Kecamatan · 19 Kelurahan · 2 Lainnya',
            'scoreweb_formula' => 'Nilai1 = Jumlah Konten x 60% · Nilai2 = Jumlah Inovasi x 100 x 40% · Total = Nilai1 + Nilai2',
            'kartu_kpi' => [
                ['kode' => 'total', 'label' => 'Total Website', 'nilai' => '100', 'nada' => 'primary'],
                ['kode' => 'skpd', 'label' => 'OPD / SKPD', 'nilai' => '38', 'nada' => 'emerald'],
                ['kode' => 'kecamatan', 'label' => 'Kecamatan', 'nilai' => '40', 'nada' => 'emerald'],
                ['kode' => 'lainnya', 'label' => 'Pemkab, Kel. & Lainnya', 'nilai' => '22', 'nada' => 'neutral'],
            ],
            'scoreweb_links' => [
                ['label' => 'Monitor Web Bogor Kab', 'route' => 'monitor-web-bogorkab', 'url' => '/monitor-web-bogorkab'],
                ['label' => 'Monitor Web Kecamatan', 'route' => 'monitor-web-kecamatan', 'url' => '/monitor-web-kecamatan'],
                ['label' => 'Monitor Web Kelurahan', 'route' => 'monitor-web-kelurahan', 'url' => '/monitor-web-kelurahan'],
            ],
        ],
        'desaid' => [
            'judul' => 'Registrasi Domain Desa.id',
            'judul_singkat' => 'Desa.id',
            'subjudul' => 'Database registrasi domain desa.id sesuai Permenkominfo Nomor 5 Tahun 2015',
            'total_baris_asli' => 416,
            'total_item' => 416,
            'riwayat_tahunan' => '2018 (120) · 2019 (127) · 2020 (48) · 2021 (41) · 2022 (38) · 2023 (19) · 2024 (11) · 2025 (12)',
            'kartu_kpi' => [
                ['kode' => 'total', 'label' => 'Jumlah Desa', 'nilai' => '416', 'nada' => 'primary'],
                ['kode' => 'sudah', 'label' => 'Sudah Registrasi', 'nilai' => '416', 'nada' => 'emerald'],
                ['kode' => 'belum', 'label' => 'Belum Registrasi', 'nilai' => '0', 'nada' => 'neutral'],
                ['kode' => 'platform', 'label' => 'Platform Aktif', 'nilai' => 'SIDEKA-NG', 'nada' => 'amber'],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ringkasan SPBE (#spbe)
    |--------------------------------------------------------------------------
    */
    'spbe' => [
        'tahun' => '2025',
        'indeks_2025' => '4,34',
        'predikat_2025' => 'MEMUASKAN',
        'indeks_2024' => '4,1',
        'kenaikan' => '+0,24',
        'total_indikator' => 47,
        'total_aspek' => 8,
        'referensi' => 'Surat MenPAN-RB Nomor B/76/M.PD.06/2025 dan PermenPAN-RB Nomor 59 Tahun 2020',
        'url' => 'https://talas.bogorkab.go.id/index.php?pgtype=spbe',
        'domain_ringkas' => [
            ['id' => 1, 'domain' => 'Kebijakan Internal', 'bobot' => '13%', 'nilai_2024' => '4,00', 'nilai_2025' => '4,80', 'selisih' => '+0,80', 'cakupan' => '10 Indikator (#1 - #10)'],
            ['id' => 2, 'domain' => 'Tata Kelola SPBE', 'bobot' => '25%', 'nilai_2024' => '3,90', 'nilai_2025' => '4,10', 'selisih' => '+0,20', 'cakupan' => '10 Indikator (#11 - #20)'],
            ['id' => 3, 'domain' => 'Manajemen SPBE', 'bobot' => '16,5%', 'nilai_2024' => '2,999', 'nilai_2025' => '3,181', 'selisih' => '+0,182', 'cakupan' => '11 Indikator (#21 - #31)'],
            ['id' => 4, 'domain' => 'Layanan SPBE', 'bobot' => '45,5%', 'nilai_2024' => '4,641', 'nilai_2025' => '4,762', 'selisih' => '+0,121', 'cakupan' => '16 Indikator (#32 - #47)'],
        ],
        'domain_detail' => [
            1 => [
                'kode' => 'Domain 1',
                'nama' => 'Kebijakan Internal',
                'cakupan' => '10 Indikator (#1 - #10)',
                'aspek' => [
                    [
                        'id' => 1,
                        'judul' => 'ASPEK KEBIJAKAN INTERNAL TATA KELOLA SPBE',
                        'nilai' => '4.80',
                        'indikator' => [
                            ['no' => 1, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Arsitektur SPBE Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 2, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Peta Rencana SPBE Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 3, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Manajemen Data', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 4, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Pembangunan Aplikasi SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 5, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Layanan Pusat Data', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 6, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Layanan Jaringan Intra Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 7, 'uraian' => 'Tingkat Kematangan Kebijakan Internal penggunaan Sistem Penghubung Layanan Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 8, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Manajemen Keamanan Informasi', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 4, 'l_2024' => 4],
                            ['no' => 9, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Audit Teknologi Informasi dan Komunikasi', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 4, 'l_2024' => 4],
                            ['no' => 10, 'uraian' => 'Tingkat Kematangan Kebijakan Internal Tim Koordinasi SPBE Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 4],
                        ],
                    ],
                ],
            ],
            2 => [
                'kode' => 'Domain 2',
                'nama' => 'Tata Kelola SPBE',
                'cakupan' => '10 Indikator (#11 - #20)',
                'aspek' => [
                    [
                        'id' => 2,
                        'judul' => 'ASPEK PERENCANAAN STRATEGIS SPBE',
                        'nilai' => '4.25',
                        'indikator' => [
                            ['no' => 11, 'uraian' => 'Tingkat Kematangan Arsitektur SPBE Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 12, 'uraian' => 'Tingkat Kematangan Peta Rencana SPBE Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 13, 'uraian' => 'Tingkat Kematangan Keterpaduan Rencana dan Anggaran SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 4, 'l_2024' => 3],
                            ['no' => 14, 'uraian' => 'Tingkat Kematangan Inovasi Proses Bisnis SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 2],
                        ],
                    ],
                    [
                        'id' => 3,
                        'judul' => 'ASPEK TEKNOLOGI INFORMASI DAN KOMUNIKASI',
                        'nilai' => '4.00',
                        'indikator' => [
                            ['no' => 15, 'uraian' => 'Tingkat Kematangan Pembangunan Aplikasi SPBE', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 16, 'uraian' => 'Tingkat Kematangan Layanan Pusat Data', 'koord' => 'Katim Infrastruktur Pusat Data', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 17, 'uraian' => 'Tingkat Kematangan layanan jaringan intra Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Infrastruktur Jaringan', 'kolab' => '-', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 18, 'uraian' => 'Tingkat Kematangan Penggunaan Sistem Penghubung Layanan Instansi Pusat/ Pemerintah Daerah', 'koord' => 'Katim Integrasi Dan Interoperabilitas Aplikasi', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                        ],
                    ],
                    [
                        'id' => 4,
                        'judul' => 'ASPEK PENYELENGGARA SPBE',
                        'nilai' => '4.00',
                        'indikator' => [
                            ['no' => 19, 'uraian' => 'Tingkat Kematangan Tim Koordinasi SPBE Instansi Pusat/Pemerintah Daerah', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 4, 'l_2024' => 4],
                            ['no' => 20, 'uraian' => 'Tingkat Kematangan Kolaborasi Penerapan SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 4, 'l_2024' => 4],
                        ],
                    ],
                ],
            ],
            3 => [
                'kode' => 'Domain 3',
                'nama' => 'Manajemen SPBE',
                'cakupan' => '11 Indikator (#21 - #31)',
                'aspek' => [
                    [
                        'id' => 5,
                        'judul' => 'ASPEK PENERAPAN MANAJEMEN SPBE',
                        'nilai' => '3.25',
                        'indikator' => [
                            ['no' => 21, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Resiko SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 22, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Keamanan Informasi', 'koord' => 'Seksi Persandian', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 2],
                            ['no' => 23, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Data', 'koord' => 'Seksi Pengumpulan, Pengolahan Dan Analisis Data Statistik', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 24, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Aset TIK', 'koord' => 'Katim Pengembangan Sumberdaya Dan Teknologi Informatika', 'kolab' => 'Infrastruktur Jaringan, Pusat Data, I2A, Pengembangan Aplikasi, PSDTI', 'l_2025' => 4, 'l_2024' => 4],
                            ['no' => 25, 'uraian' => 'Tingkat Kematangan Penerapan Kompetensi Sumber Daya Manusia', 'koord' => 'Sub Bagian Umum dan Kepegawaian', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 26, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Pengetahuan', 'koord' => 'Katim Pengembangan Sumberdaya Dan Teknologi Informatika', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 27, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Perubahan', 'koord' => 'Katim Pengembangan Sumberdaya Dan Teknologi Informatika', 'kolab' => '-', 'l_2025' => 4, 'l_2024' => 4],
                            ['no' => 28, 'uraian' => 'Tingkat Kematangan Penerapan Manajemen Layanan SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => '-', 'l_2025' => 3, 'l_2024' => 3],
                        ],
                    ],
                    [
                        'id' => 6,
                        'judul' => 'ASPEK PELAKSANAAN AUDIT TIK',
                        'nilai' => '3.00',
                        'indikator' => [
                            ['no' => 29, 'uraian' => 'Audit Infrastruktur SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => 'Infrastruktur Jaringan, Pusat Data, I2A', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 30, 'uraian' => 'Audit Aplikasi SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => 'Pengembangan Aplikasi', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 31, 'uraian' => 'Audit Keamanan SPBE', 'koord' => 'Katim Tata Kelola Aptika', 'kolab' => 'Seksi Persandian', 'l_2025' => 3, 'l_2024' => 2],
                        ],
                    ],
                ],
            ],
            4 => [
                'kode' => 'Domain 4',
                'nama' => 'Layanan SPBE',
                'cakupan' => '16 Indikator (#32 - #47)',
                'aspek' => [
                    [
                        'id' => 7,
                        'judul' => 'ASPEK LAYANAN ADMINISTRASI PEMERINTAHAN BERBASIS ELEKTRONIK',
                        'nilai' => '4.60',
                        'indikator' => [
                            ['no' => 32, 'uraian' => 'Tingkat Kematangan Layanan Perencanaan', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'BPKAD', 'l_2025' => 4, 'l_2024' => 4],
                            ['no' => 33, 'uraian' => 'Tingkat Kematangan Layanan Penganggaran', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'BPKAD', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 34, 'uraian' => 'Tingkat Kematangan Layanan Keuangan', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'BPKAD', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 35, 'uraian' => 'Tingkat Kematangan Layanan Pengadaan Barang dan Jasa', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'Bagian Pengadaan Barang dan Jasa', 'l_2025' => 4, 'l_2024' => 5],
                            ['no' => 36, 'uraian' => 'Tingkat Kematangan Layanan Kepegawaian', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'BKPSDM', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 37, 'uraian' => 'Tingkat Kematangan Layanan Kearsipan Dinamis', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'DAP', 'l_2025' => 5, 'l_2024' => 4],
                            ['no' => 38, 'uraian' => 'Tingkat Kematangan Layanan Pengelolaan Barang Milik Negara/Daerah', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'BPKAD', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 39, 'uraian' => 'Tingkat Kematangan Layanan Pengawasan Internal Pemerintah', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'Inspektorat', 'l_2025' => 3, 'l_2024' => 3],
                            ['no' => 40, 'uraian' => 'Tingkat Kematangan Layanan Akuntabilitas Kinerja Organisasi', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'Bagian organisasi dan tata kelola', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 41, 'uraian' => 'Tingkat Kematangan Layanan Kinerja Pegawai', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'BKPSDM', 'l_2025' => 5, 'l_2024' => 5],
                        ],
                    ],
                    [
                        'id' => 8,
                        'judul' => 'ASPEK LAYANAN PUBLIK BERBASIS ELEKTRONIK',
                        'nilai' => '5.00',
                        'indikator' => [
                            ['no' => 42, 'uraian' => 'Tingkat Kematangan Layanan Pengaduan Pelayanan Publik', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'DISKOMINFO (PPID)', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 43, 'uraian' => 'Tingkat Kematangan Layanan Data Terbuka', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'DISKOMINFO (Seksi Statistik)', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 44, 'uraian' => 'Tingkat Kematangan Jaringan Dokumentasi dan Informasi Hukum (JDIH)', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'Bagian PERUU', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 45, 'uraian' => 'Tingkat Kematangan Layanan Publik Sektor 1', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'Diskominfo', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 46, 'uraian' => 'Tingkat Kematangan Layanan Publik Sektor 2', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'Bappenda', 'l_2025' => 5, 'l_2024' => 5],
                            ['no' => 47, 'uraian' => 'Tingkat Kematangan Layanan Publik Sektor 3', 'koord' => 'Katim Pengembangan Aplikasi', 'kolab' => 'DPMPTSP', 'l_2025' => 5, 'l_2024' => 5],
                        ],
                    ],
                ],
            ],
        ],
        'aspek' => [
            ['no' => 1, 'domain' => 'Kebijakan Internal SPBE', 'nama' => 'Kebijakan Internal Tata Kelola SPBE', 'bobot' => '13%', 'nilai_2024' => '4,00', 'nilai_2025' => '4,80', 'selisih' => '+0,80'],
            ['no' => 2, 'domain' => 'Tata Kelola SPBE', 'nama' => 'Perencanaan Strategis SPBE', 'bobot' => '10%', 'nilai_2024' => '3,75', 'nilai_2025' => '4,25', 'selisih' => '+0,50'],
            ['no' => 3, 'domain' => 'Tata Kelola SPBE', 'nama' => 'Teknologi Informasi dan Komunikasi', 'bobot' => '10%', 'nilai_2024' => '4,00', 'nilai_2025' => '4,00', 'selisih' => '0,00'],
            ['no' => 4, 'domain' => 'Tata Kelola SPBE', 'nama' => 'Penyelenggara SPBE', 'bobot' => '5%', 'nilai_2024' => '4,00', 'nilai_2025' => '4,00', 'selisih' => '0,00'],
            ['no' => 5, 'domain' => 'Manajemen SPBE', 'nama' => 'Penerapan Manajemen SPBE', 'bobot' => '12%', 'nilai_2024' => '3,125', 'nilai_2025' => '3,25', 'selisih' => '+0,125'],
            ['no' => 6, 'domain' => 'Manajemen SPBE', 'nama' => 'Pelaksanaan Audit TIK', 'bobot' => '4,5%', 'nilai_2024' => '2,664', 'nilai_2025' => '2,997', 'selisih' => '+0,333'],
            ['no' => 7, 'domain' => 'Layanan SPBE', 'nama' => 'Layanan Administrasi Pemerintahan Berbasis Elektronik', 'bobot' => '27,5%', 'nilai_2024' => '4,40', 'nilai_2025' => '4,60', 'selisih' => '+0,20'],
            ['no' => 8, 'domain' => 'Layanan SPBE', 'nama' => 'Layanan Publik Berbasis Elektronik', 'bobot' => '18%', 'nilai_2024' => '5,01', 'nilai_2025' => '5,01', 'selisih' => '0,00'],
        ],
        'rujukan_atas' => [
            'judul' => 'Hasil Penilaian SPBE',
            'tautan' => [
                ['label' => 'Hasil Penilaian SPBE 2022', 'url' => '/upl/tauval_2022.pdf'],
                ['label' => 'Hasil Penilaian SPBE 2023', 'url' => '/upl/tauval_2023.pdf'],
                ['label' => 'Hasil Penilaian SPBE 2024', 'url' => '/upl/tauval_2024.pdf'],
                ['label' => 'Hasil Penilaian SPBE 2025', 'url' => '/upl/tauval_2025.pdf'],
            ],
        ],
        'regulasi_tautan' => [
            ['label' => 'Rincian 47 Indikator SPBE', 'url' => 'https://talas.bogorkab.go.id/index.php?pgtype=spbe'],
            ['label' => 'Perbup Bogor 63/2020 (SPBE)', 'url' => '/upl/perbup63/perbup_63_2020.pdf'],
            ['label' => 'Permenkomdigi 6/2025 (STPA)', 'url' => '/upl/permen6/permen_6_2025.pdf'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ringkasan Smart City (#smartcity)
    |--------------------------------------------------------------------------
    */
    'smart_city' => [
        'url' => 'https://talas.bogorkab.go.id/index.php?pgtype=smartcity',
        'regulasi' => [
            [
                'judul' => 'Peraturan Bupati Bogor Nomor 77 Tahun 2020 tentang Masterplan Smart City Kabupaten Bogor',
                'dokumen_label' => 'Perbup 77/2020 (PDF)',
                'url' => 'https://talas.bogorkab.go.id/talas/upl_doc/perbup_smartcity_2020.pdf',
            ],
            [
                'judul' => 'Keputusan Bupati Bogor Nomor 485/412/Kpts/Per-UU/2020 tentang Dewan Smart City Kabupaten Bogor',
                'dokumen_label' => 'Kepbup Dewan Smart City (PDF)',
                'url' => 'https://talas.bogorkab.go.id/talas/upl_doc/kepbup_dewan_smartcity_2020.pdf',
            ],
        ],
        'indeks_tahunan' => [
            ['tahun' => '2022', 'nilai' => '3,15', 'catatan' => 'Peringkat 35 dari 99 Kabupaten/Kota (+0,40) · Surat B-1003/DJAI/AI.01.04/12/2022'],
            ['tahun' => '2023', 'nilai' => '3,10', 'catatan' => 'Peringkat 43 dari 141 Kabupaten/Kota (-0,04) · Surat B-1384/DJAI/AI.01.04/12/2023'],
            ['tahun' => '2024', 'nilai' => '3,17', 'catatan' => 'Evaluasi Tahap II Tahun 2024 (+0,07) · Surat B-1478/DJAI/AI.01.02/11/2024'],
        ],
        'komponen_2024' => 'Evaluasi Tahap II 2024 (B-1478/DJAI/AI.01.02/11/2024): Baseline 3,96 · Output 3,15 · Outcome 3,22 · Impact 3,04 · Quick Wins 2,85.',
        'dimensi_aplikasi' => [
            ['dimensi' => 'Smart Governance', 'jumlah' => 187, 'persen' => '78,2%'],
            ['dimensi' => 'Smart Living', 'jumlah' => 23, 'persen' => '9,6%'],
            ['dimensi' => 'Smart Economy', 'jumlah' => 10, 'persen' => '4,2%'],
            ['dimensi' => 'Smart Society', 'jumlah' => 8, 'persen' => '3,3%'],
            ['dimensi' => 'Smart Branding', 'jumlah' => 4, 'persen' => '1,7%'],
            ['dimensi' => 'Lainnya', 'jumlah' => 4, 'persen' => '1,7%'],
            ['dimensi' => 'Smart Environment', 'jumlah' => 3, 'persen' => '1,3%'],
        ],
        'total_aplikasi' => 239,
    ],
];
