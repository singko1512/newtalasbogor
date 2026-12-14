<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ChikiberController extends Controller
{
    /**
     * Tampilkan halaman Buletin Keamanan Siber (CHIKIBER) Diskominfo Kabupaten Bogor.
     */
    public function index(): View
    {
        $editions = [
            'Januari' => [
                ['img' => 'chikiber-assets/images/01/01.jpeg', 'title' => 'Bahaya Menggunakan Software Bajakan'],
                ['img' => 'chikiber-assets/images/01/02.jpeg', 'title' => 'Tips Aman Membuang Perangkat Digital'],
                ['img' => 'chikiber-assets/images/01/03.jpeg', 'title' => 'Tips Aman Membuang Perangkat Digital'],
                ['img' => 'chikiber-assets/images/01/04.jpeg', 'title' => 'Waspada! Penjualan Data Pribadi'],
            ],
            'Februari' => [
                ['img' => 'chikiber-assets/images/02/01.jpeg', 'title' => 'Waspada! Jangan instal sembarang APK'],
                ['img' => 'chikiber-assets/images/02/02.jpeg', 'title' => 'Waspada! Jangan instal sembarang APK'],
                ['img' => 'chikiber-assets/images/02/03.jpeg', 'title' => 'Penting! Update browser internet anda'],
                ['img' => 'chikiber-assets/images/02/04.jpeg', 'title' => 'Penting! Update browser internet anda'],
            ],
            'Maret' => [
                ['img' => 'chikiber-assets/images/03/01.jpeg', 'title' => 'Tips Keamanan Siber'],
                ['img' => 'chikiber-assets/images/03/02.jpeg', 'title' => 'Tips Keamanan Siber'],
                ['img' => 'chikiber-assets/images/03/03.jpeg', 'title' => 'KTP-mu data rahasiamu!'],
                ['img' => 'chikiber-assets/images/03/04.jpeg', 'title' => 'Bahaya membuka situs judi online!'],
            ],
            'April' => [
                ['img' => 'chikiber-assets/images/04/01.jpeg', 'title' => 'Charger Station bisa menularkan malware?'],
                ['img' => 'chikiber-assets/images/04/02.jpeg', 'title' => 'Charger Station bisa menularkan malware?'],
                ['img' => 'chikiber-assets/images/04/03.jpeg', 'title' => 'Jenis-jenis data pribadi menurut Undang-Undang PDP'],
                ['img' => 'chikiber-assets/images/04/04.jpeg', 'title' => 'Jenis-jenis data pribadi menurut Undang-Undang PDP'],
            ],
            'Mei' => [
                ['img' => 'chikiber-assets/images/05/01.jpeg', 'title' => 'Menjaga keamanan data pribadi di media sosial'],
                ['img' => 'chikiber-assets/images/05/02.jpeg', 'title' => 'Ancaman Privasi Data dari orang sekitar anda'],
                ['img' => 'chikiber-assets/images/05/03.jpeg', 'title' => 'Fahami tracking posisi GPS'],
                ['img' => 'chikiber-assets/images/05/04.jpeg', 'title' => 'Clear Desk Clear Screen'],
            ],
            'Juni' => [
                ['img' => 'chikiber-assets/images/06/01.jpeg', 'title' => 'Jangan asal download software VPN!'],
                ['img' => 'chikiber-assets/images/06/02.jpeg', 'title' => 'Jangan asal download software VPN!'],
                ['img' => 'chikiber-assets/images/06/03.jpeg', 'title' => 'Apa itu ChatGPT'],
                ['img' => 'chikiber-assets/images/06/04.jpeg', 'title' => 'Lock Bit 3.0'],
            ],
            'Juli' => [
                ['img' => 'chikiber-assets/images/07/01.jpeg', 'title' => 'Waspada peretasan password email!'],
                ['img' => 'chikiber-assets/images/07/02.jpeg', 'title' => 'Waspada Kejahatan Siber SIM SWAP'],
                ['img' => 'chikiber-assets/images/07/03.jpeg', 'title' => 'Stay Safe & Protected'],
                ['img' => 'chikiber-assets/images/07/04.jpeg', 'title' => 'Optimasi Sistem Autentikasi Dua Faktor (2FA)'],
            ],
            'Agustus' => [
                ['img' => 'chikiber-assets/images/08/01.jpeg', 'title' => 'Tips Aman Menggunakan Laptop'],
                ['img' => 'chikiber-assets/images/08/02.jpeg', 'title' => 'Mengenal Jenis Pishing'],
                ['img' => 'chikiber-assets/images/08/03.jpeg', 'title' => 'Deep Web: Dampak dan Budaya'],
                ['img' => 'chikiber-assets/images/08/04.jpeg', 'title' => 'Deep Web: Dampak dan Budaya'],
            ],
            'September' => [
                ['img' => 'chikiber-assets/images/09/01.jpeg', 'title' => 'Tips Liburan: menghindari serangan siber'],
                ['img' => 'chikiber-assets/images/09/02.jpeg', 'title' => 'Kombinasi Password'],
                ['img' => 'chikiber-assets/images/09/03.jpeg', 'title' => 'Tips Aman sharing data pribadi'],
                ['img' => 'chikiber-assets/images/09/04.jpeg', 'title' => 'Tips Aman Akses Perangkatmu'],
            ],
            'Oktober' => [
                ['img' => 'chikiber-assets/images/10/01.jpeg', 'title' => 'Clear Desk Clear Screen'],
                ['img' => 'chikiber-assets/images/10/02.jpeg', 'title' => 'Backup data itu penting!'],
                ['img' => 'chikiber-assets/images/10/03.jpeg', 'title' => 'Tanda-tanda perangkat terinfeksi malware'],
                ['img' => 'chikiber-assets/images/10/04.jpeg', 'title' => 'Apa itu Keylogger?'],
            ],
            'November' => [
                ['img' => 'chikiber-assets/images/11/01.jpeg', 'title' => 'Waspada instal APK Sembarangan'],
                ['img' => 'chikiber-assets/images/11/02.jpeg', 'title' => 'Waspada instal APK Sembarangan'],
                ['img' => 'chikiber-assets/images/11/03.jpeg', 'title' => 'Mengenal OTP'],
                ['img' => 'chikiber-assets/images/11/04.jpeg', 'title' => 'Lindungi Perangkat dari Serangan Siber'],
            ],
            'Desember' => [
                ['img' => 'chikiber-assets/images/12/01.jpeg', 'title' => 'Tips menggunakan Wifi Publik'],
                ['img' => 'chikiber-assets/images/12/02.jpeg', 'title' => 'Serangan Pishing berbasis AI'],
                ['img' => 'chikiber-assets/images/12/03.jpeg', 'title' => 'Waspada Pishing!'],
                ['img' => 'chikiber-assets/images/12/04.jpeg', 'title' => 'Waspada Pishing!'],
            ],
        ];

        $defaultDesc = 'Informasi penting terkait pedoman keamanan dan praktik baik operasional TIK bagi seluruh pengguna.';

        $monthPayload = [];
        foreach ($editions as $month => $slides) {
            $monthPayload[$month] = array_map(
                static fn (array $slide): array => [
                    'img' => asset($slide['img']),
                    'title' => $slide['title'],
                    'desc' => $defaultDesc,
                ],
                $slides,
            );
        }

        return view('chikiber.index', [
            'months' => array_keys($editions),
            'monthPayload' => $monthPayload,
            'carouselBackgrounds' => [
                asset('chikiber-assets/images/01.jpg'),
                asset('chikiber-assets/images/02.jpg'),
                asset('chikiber-assets/images/03.jpg'),
                asset('chikiber-assets/images/04.jpg'),
                asset('chikiber-assets/images/05.jpg'),
            ],
        ]);
    }
}
