<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Talas Dashboard</title>
    <link rel="shortcut icon" href="{{ asset('dashboardlayanan-assets/src/images/logo_kab.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        techDark: '#2A3F35',
                        techSage: '#40795A',
                        techSageLight: '#76A78D',
                        techSageLight2: '#add8b0',
                        techBlue: '#056da5',
                        techCocoa: '#B87A54',
                        techCocoaLight: '#ede0ce'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('dashboardlayanan-assets/lib/stylesource.css') }}">

    <!-- Sweet Alert v2 -->
    <script src="{{ asset('dashboardlayanan-assets/lib/alertv2/dist/sweetalert2.all.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('dashboardlayanan-assets/lib/alertv2/dist/sweetalert2.min.css') }}">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.datatables.net/2.0.8/css/dataTables.tailwindcss.css" rel="stylesheet">
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.tailwindcss.js"></script>

    <script src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.tailwindcss.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.print.min.js"></script>

    <!-- Leaflet.js -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="bg-[#f7eede] text-gray-700 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-[#667c79] border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboardlayanan.index') }}">
                    <img src="{{ asset('dashboardlayanan-assets/src/images/logo_kab.png') }}" class="h-8 w-8" alt="Logo Kabupaten Bogor">
                </a>
                <h1 class="text-lg font-bold text-[#E8B974] tracking-tight">
                    TALAS <span class="text-white">DASHBOARD</span>
                </h1>
                <span class="px-2 py-0.5 text-[9px] rounded-full bg-green-500 text-green-100">Kabupaten Bogor</span>
            </div>

            <!-- Navigation Menu -->
            <nav class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboardlayanan.index', ['xpage' => 'dashboard', 'cdx' => md5('dashboard')]) }}"
                   class="text-xs font-semibold uppercase tracking-wider {{ $activePage === 'dashboard' ? 'text-white underline underline-offset-4' : 'text-[#b0f2e7]' }} hover:text-techDark transition">
                    Dashboard
                </a>
                <div class="h-4 w-px bg-gray-300 mx-1"></div>
                <a href="{{ route('dashboardlayanan.index', ['xpage' => 'website_kec', 'cdx' => md5('website_kec')]) }}"
                   class="text-xs font-semibold uppercase tracking-wider {{ $activePage === 'website_kec' ? 'text-white underline underline-offset-4' : 'text-[#b0f2e7]' }} hover:text-techDark transition">
                    Website Kecamatan
                </a>
                <div class="h-4 w-px bg-gray-300 mx-1"></div>
                <a href="{{ route('dashboardlayanan.index', ['xpage' => 'website_kel', 'cdx' => md5('website_kel')]) }}"
                   class="text-xs font-semibold uppercase tracking-wider {{ $activePage === 'website_kel' ? 'text-white underline underline-offset-4' : 'text-[#b0f2e7]' }} hover:text-techDark transition">
                    Website Kelurahan
                </a>
                <div class="h-4 w-px bg-gray-300 mx-1"></div>
                <a href="{{ route('dashboardlayanan.index', ['xpage' => 'assesment', 'cdx' => md5('assesment')]) }}"
                   class="text-xs font-semibold uppercase tracking-wider {{ $activePage === 'assesment' ? 'text-white underline underline-offset-4' : 'text-[#b0f2e7]' }} hover:text-techDark transition">
                    Assesment
                </a>
                <div class="h-4 w-px bg-gray-300 mx-1"></div>
                <a href="{{ route('beranda') }}"
                   class="rounded-md border border-white/30 bg-white/10 px-2.5 py-1 text-xs font-semibold text-white hover:bg-white/20 transition">
                    &larr; Portal TALAS
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-grow max-w-7xl mx-auto w-full px-4 py-8">
        @if ($mode === 'detail')
            <section id="aspekSection2" class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 mb-8">
                <div class="text-center mb-6">
                    <h2 class="text-xl font-bold text-techDark" id="aspekTitle2">
                        <small class="block text-xs font-semibold uppercase tracking-wider text-techCocoa">{{ $pageTitle }}</small>
                        {{ $detailData['appName'] }}
                    </h2>
                </div>

                @if (empty($detailData['aspects']))
                    <p class="text-center text-sm text-gray-500 py-6">Data detail asesmen layanan belum tersedia.</p>
                @else
                    <div class="flex flex-wrap bg-techBlue rounded-xl p-1 mb-6 gap-1" id="tabContainer">
                        @foreach ($detailData['aspects'] as $idx => $aspect)
                            <button type="button"
                                    onclick="switchTab('tab-{{ $aspect['id'] }}', this)"
                                    class="flex-1 py-2 px-3 text-xs font-bold rounded-lg transition {{ $idx === 0 ? 'bg-white text-techSage shadow-sm' : 'text-gray-100 hover:text-white' }}">
                                {{ $aspect['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <div id="contentContainer">
                        @foreach ($detailData['aspects'] as $idx => $aspect)
                            <div id="tab-{{ $aspect['id'] }}" class="{{ $idx === 0 ? 'block' : 'hidden' }} space-y-4">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm text-left text-gray-600 rounded-lg overflow-hidden">
                                        <thead class="text-xs text-gray-800 uppercase bg-[#ead6af]">
                                            <tr>
                                                <th class="px-6 py-3 w-[30%]"></th>
                                                <th class="px-6 py-3">Nilai</th>
                                                <th class="px-6 py-3">Catatan/ Keterangan/ Eviden/ Link</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($aspect['attributes'] as $attr)
                                                <tr class="bg-gray-200 border-b border-gray-50">
                                                    <td class="px-6 py-3" colspan="3">
                                                        <b>{{ $aspect['id'] }}. {{ $attr['index'] }}. {{ $attr['name'] }}</b>
                                                    </td>
                                                </tr>
                                                @foreach ($attr['items'] as $itemIdx => $item)
                                                    <tr class="{{ ($itemIdx + 1) % 2 === 0 ? 'bg-white' : 'bg-gray-100' }} border-b border-gray-50">
                                                        <td class="px-6 py-3">{{ $itemIdx + 1 }}. {{ $item['name'] }}</td>
                                                        <td class="px-6 py-3">{{ $item['value'] }}</td>
                                                        <td class="px-6 py-3">{{ $item['note'] }}</td>
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="max-w-7xl mx-auto w-full px-4 mb-6 text-center">
                <a href="{{ route('dashboardlayanan.index', ['xpage' => 'assesment', 'cdx' => md5('assesment')]) }}"
                   class="inline-block px-6 py-3 bg-techBlue text-white rounded-xl shadow hover:opacity-90 font-bold">
                    Kembali
                </a>
            </div>
        @elseif ($mode === 'website_kec' || $mode === 'website_kel')
            <section class="mb-10 text-center">
                <h2 class="text-3xl md:text-4xl font-extrabold text-techDark uppercase tracking-widest">
                    <small>{{ $pageTitle }}</small>
                </h2>
                <div class="w-20 h-1 bg-techCocoa mx-auto mt-4 rounded-full"></div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <h2 class="text-xl font-bold text-techDark mb-6">Konten Berita Website {{ $territoryTitle }}</h2>
                    <div style="height: 1000px;">
                        <canvas id="barChart1"></canvas>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <h2 class="text-xl font-bold text-techDark mb-6">Konten Inovasi Website {{ $territoryTitle }}</h2>
                    <div style="height: 1000px;">
                        <canvas id="barChart2"></canvas>
                    </div>
                </div>
            </section>

            <section id="aspekSection" class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 mb-8">
                <div class="text-center">
                    <h2 class="text-xl font-bold text-techDark mb-6" id="aspekTitle">
                        <small>{{ $territoryTableTitle }}</small>
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left text-gray-600 rounded-lg overflow-hidden datatable-tailwind">
                        <thead class="text-xs text-gray-800 uppercase bg-[#d1b498]">
                            <tr>
                                <th class="px-6 py-3">#</th>
                                <th class="px-6 py-3">{{ $territoryColHeader }}</th>
                                <th class="px-6 py-3">WEBSITE</th>
                                <th class="px-6 py-3">JUMLAH KONTEN</th>
                                <th class="px-6 py-3">JUMLAH INOVASI</th>
                                <th class="px-6 py-3">TANGGAL UPDATE</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($territoryData['rows'] as $rowIdx => $row)
                                @php
                                    $domainUrl = str_starts_with($row['opd_web'], 'http://') || str_starts_with($row['opd_web'], 'https://')
                                        ? $row['opd_web']
                                        : 'https://' . ltrim($row['opd_web'], '/');
                                @endphp
                                <tr class="{{ ($rowIdx + 1) % 2 === 0 ? 'bg-white' : 'bg-gray-50/50' }} border-b border-gray-50">
                                    <td class="px-6 py-3">{{ $rowIdx + 1 }}</td>
                                    <td class="px-6 py-3">{{ $row['name_instansi'] }}</td>
                                    <td class="px-6 py-3">
                                        @if ($row['opd_web'] !== '' && $row['opd_web'] !== '-')
                                            <a href="{{ $domainUrl }}" target="_blank" rel="noopener noreferrer" class="lnkapp">{{ $row['opd_web'] }}</a>
                                        @else
                                            <span>-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3">{{ $row['jum_konten'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum_inovasi'] }}</td>
                                    <td class="px-6 py-3">{{ $row['last_update'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @elseif ($mode === 'assesment')
            <section class="mb-10 text-center">
                <h2 class="text-3xl md:text-4xl font-extrabold text-techDark uppercase tracking-widest">
                    <small>{{ $pageTitle }}</small>
                </h2>
                <div class="w-20 h-1 bg-techCocoa mx-auto mt-4 rounded-full"></div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <h2 class="text-xl font-bold text-techDark mb-6">LAYANAN PERANGKAT DAERAH</h2>
                    <div style="height: 1000px;">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center lg:sticky lg:top-24 h-fit">
                    <h3 class="text-lg font-bold text-techDark mb-4">ASSESMENT LAYANAN PER ASPEK</h3>
                    <div class="w-full max-w-sm">
                        <canvas id="barChartAspek" width="500" height="400"></canvas>
                    </div>
                    <table class="w-full mt-6 border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#e0bfbe]">
                                <th class="p-2 border">ASPEK</th>
                                <th class="p-2 border">JUMLAH LAYANAN</th>
                            </tr>
                        </thead>
                        <tbody id="detailTable"></tbody>
                    </table>
                </div>
            </section>

            <section id="aspekSection" class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 mb-8">
                <div class="text-center">
                    <h2 class="text-xl font-bold text-techDark mb-6" id="aspekTitle">
                        <small>REKAP ASSESMENT LAYANAN</small>
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left text-gray-600 rounded-lg overflow-hidden datatable-tailwind">
                        <thead class="text-xs text-gray-800 uppercase bg-[#d1b498]">
                            <tr>
                                <th class="px-6 py-3">#</th>
                                <th class="px-6 py-3">LAYANAN</th>
                                <th class="px-6 py-3">INSTANSI</th>
                                <th class="px-6 py-3">RESIKO</th>
                                <th class="px-6 py-3">PERUBAHAN</th>
                                <th class="px-6 py-3">PENGETAHUAN</th>
                                <th class="px-6 py-3">BCP</th>
                                <th class="px-6 py-3">RELASI</th>
                                <th class="px-6 py-3">API</th>
                                <th class="px-6 py-3">SLA</th>
                                <th class="px-6 py-3">SKM</th>
                                <th class="px-6 py-3">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assesmentData['rekapRows'] as $rowIdx => $row)
                                <tr class="{{ ($rowIdx + 1) % 2 === 0 ? 'bg-white' : 'bg-gray-50/50' }} border-b border-gray-50">
                                    <td class="px-6 py-3">{{ $rowIdx + 1 }}</td>
                                    <td class="px-6 py-3">
                                        <a href="{{ route('dashboardlayanan.index', ['dtlayanan' => $row['app_name']]) }}" class="lnkapp">
                                            {{ $row['app_name'] }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-3">{{ $row['name_instansi'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum1'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum2'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum3'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum4'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum5'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum6'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum7'] }}</td>
                                    <td class="px-6 py-3">{{ $row['jum8'] }}</td>
                                    <td class="px-6 py-3">{{ $row['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="mb-10 text-center">
                <h2 class="text-3xl md:text-4xl font-extrabold text-techDark uppercase tracking-widest">
                    <small>{{ $pageTitle }}</small>
                </h2>
                <div class="w-20 h-1 bg-techCocoa mx-auto mt-4 rounded-full"></div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center lg:sticky lg:top-24 h-fit">
                    <h3 class="text-lg font-bold text-techDark mb-4">WEBSITE RESMI PEMERINTAH</h3>
                    <div class="w-full max-w-sm">
                        <canvas id="webChart1" width="500" height="400"></canvas>
                    </div>
                    <table class="w-full mt-6 border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#77a2b7]">
                                <th class="p-2 border text-white">INSTANSI</th>
                                <th class="p-2 border text-white">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody id="webTable1"></tbody>
                    </table>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center lg:sticky lg:top-24 h-fit">
                    <h3 class="text-lg font-bold text-techDark mb-4">WEBSITE DESA.ID</h3>
                    <div class="w-full max-w-sm">
                        <canvas id="webChart2" width="500" height="400"></canvas>
                    </div>
                    <table class="w-full mt-6 border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#97bfaa]">
                                <th class="p-2 border text-white">TAHUN REGISTER</th>
                                <th class="p-2 border text-white">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody id="webTable2"></tbody>
                    </table>
                </div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center lg:sticky lg:top-24 h-fit">
                    <h3 class="text-lg font-bold text-techDark mb-4">STATUS LAYANAN/APLIKASI</h3>
                    <div class="w-full max-w-sm">
                        <canvas id="chartLayStatus" width="500" height="400"></canvas>
                    </div>
                    <table class="w-full mt-6 border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#aaf7d2]">
                                <th class="p-2 border">STATUS</th>
                                <th class="p-2 border">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody id="laystatusTable"></tbody>
                    </table>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center lg:sticky lg:top-24 h-fit">
                    <h3 class="text-lg font-bold text-techDark mb-4">HOSTING LAYANAN/APLIKASI</h3>
                    <div class="w-full max-w-sm">
                        <canvas id="chartLayHosting" width="500" height="400"></canvas>
                    </div>
                    <table class="w-full mt-6 border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#8cbfff]">
                                <th class="p-2 border">HOSTING</th>
                                <th class="p-2 border">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody id="layhostingTable"></tbody>
                    </table>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col items-center lg:sticky lg:top-24 h-fit">
                    <h3 class="text-lg font-bold text-techDark mb-4">JENIS LAYANAN/APLIKASI</h3>
                    <div class="w-full max-w-sm">
                        <canvas id="chartLayJenis" width="500" height="400"></canvas>
                    </div>
                    <table class="w-full mt-6 border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#f4c0b5]">
                                <th class="p-2 border">LAYANAN</th>
                                <th class="p-2 border">JUMLAH</th>
                            </tr>
                        </thead>
                        <tbody id="layjenisTable"></tbody>
                    </table>
                </div>
            </section>
        @endif
    </main>

    <!-- Footer -->
    <footer class="bg-[#546D69] border-t border-gray-200 py-6 text-center text-sm text-gray-100">
        <p>DINAS KOMUNIKASI DAN INFORMATIKA</p>
        <p>KABUPATEN BOGOR &copy; 2026</p>
    </footer>

    <script>
        function switchTab(id, triggerBtn) {
            document.querySelectorAll('#contentContainer > div').forEach((div) => div.classList.add('hidden'));
            const target = document.getElementById(id);
            if (target) {
                target.classList.remove('hidden');
            }
            document.querySelectorAll('#tabContainer > button').forEach((btn) => {
                btn.classList.remove('bg-white', 'text-techSage', 'shadow-sm');
                btn.classList.add('text-gray-100');
            });
            if (triggerBtn) {
                triggerBtn.classList.add('bg-white', 'text-techSage', 'shadow-sm');
                triggerBtn.classList.remove('text-gray-100');
            }
            if (window.$ && $.fn.dataTable) {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            }
        }

        @if ($mode === 'dashboard')
            (function() {
                const labelweb1 = @json($overviewData['webInstansiLabels']);
                const dataweb1 = @json($overviewData['webInstansiValues']);
                const sumweb1 = dataweb1.reduce((t, v) => t + parseFloat(v), 0);
                new Chart(document.getElementById('webChart1'), {
                    type: 'bar',
                    data: {
                        labels: labelweb1,
                        datasets: [{ label: 'Web Instansi', data: dataweb1, backgroundColor: '#115577', borderColor: '#f8c471' }]
                    },
                    options: { scales: { y: { beginAtZero: true } } }
                });
                document.getElementById('webTable1').innerHTML = labelweb1.map((l, i) => '<tr><td class="p-2 border">' + l + '</td><td class="p-2 border text-center">' + dataweb1[i] + '</td></tr>').join('') +
                    '<tr><td class="p-2 border font-bold">TOTAL</td><td class="p-2 border text-center font-bold">' + sumweb1.toFixed(0) + '</td></tr>';

                const labelweb2 = @json($overviewData['webDesaLabels']);
                const dataweb2 = @json($overviewData['webDesaValues']);
                const sumweb2 = dataweb2.reduce((t, v) => t + parseFloat(v), 0);
                new Chart(document.getElementById('webChart2'), {
                    type: 'line',
                    data: {
                        labels: labelweb2,
                        datasets: [{ label: 'Web Desa', data: dataweb2, backgroundColor: '#f8c471', borderColor: '#0f7758' }]
                    },
                    options: { scales: { y: { beginAtZero: true } } }
                });
                document.getElementById('webTable2').innerHTML = labelweb2.map((l, i) => '<tr><td class="p-2 border">' + l + '</td><td class="p-2 border text-center">' + dataweb2[i] + '</td></tr>').join('') +
                    '<tr><td class="p-2 border font-bold">TOTAL</td><td class="p-2 border text-center font-bold">' + sumweb2.toFixed(0) + '</td></tr>';

                const renderDoughnut = (canvasId, tableId, labels, values, colors) => {
                    const sum = values.reduce((t, v) => t + parseFloat(v), 0);
                    new Chart(document.getElementById(canvasId), {
                        type: 'doughnut',
                        data: {
                            labels: labels,
                            datasets: [{ label: 'Layanan', data: values, backgroundColor: colors, borderColor: '#ffffff', borderWidth: 1 }]
                        },
                        plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : [],
                        options: {
                            responsive: true,
                            plugins: {
                                legend: { position: 'bottom' },
                                datalabels: { color: '#ffffff', font: { weight: 'bold', size: 12 } }
                            }
                        }
                    });
                    document.getElementById(tableId).innerHTML = labels.map((l, i) => '<tr><td class="p-2 border">' + l + '</td><td class="p-2 border text-center">' + values[i] + '</td></tr>').join('') +
                        '<tr><td class="p-2 border font-bold">TOTAL</td><td class="p-2 border text-center font-bold">' + sum.toFixed(0) + '</td></tr>';
                };

                renderDoughnut('chartLayStatus', 'laystatusTable', @json($overviewData['statusLabels']), @json($overviewData['statusValues']), ['#05b261', '#c45413', '#ada29c']);
                renderDoughnut('chartLayHosting', 'layhostingTable', @json($overviewData['hostingLabels']), @json($overviewData['hostingValues']), ['#825491', '#e2cabe', '#6c8480', '#F8C471', '#2b7adb']);
                renderDoughnut('chartLayJenis', 'layjenisTable', @json($overviewData['jenisLabels']), @json($overviewData['jenisValues']), ['#e8a89b', '#7accb0', '#d37fe0', '#F8C471', '#79a5c6', '#ff7c7c', '#59a0f7', '#6c8480', '#b87a54']);
            })();
        @elseif ($mode === 'website_kec' || $mode === 'website_kel')
            (function() {
                new Chart(document.getElementById('barChart1').getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: @json($territoryData['kontenLabels']),
                        datasets: [{ label: 'Jumlah Konten', data: @json($territoryData['kontenValues']), backgroundColor: '#d8bb7f' }]
                    },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, borderColor: '#ffffff', borderWidth: 2 }
                });

                new Chart(document.getElementById('barChart2').getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: @json($territoryData['inovasiLabels']),
                        datasets: [{ label: 'Jumlah Inovasi', data: @json($territoryData['inovasiValues']), backgroundColor: '#b47adb' }]
                    },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, borderColor: '#ffffff', borderWidth: 2 }
                });
            })();
        @elseif ($mode === 'assesment')
            (function() {
                new Chart(document.getElementById('barChart').getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: @json($assesmentData['skpdLabels']),
                        datasets: [
                            { label: 'Jumlah Layanan', data: @json($assesmentData['skpdTotalLayanan']), backgroundColor: '#056da5' },
                            { label: 'Assesment Layanan', data: @json($assesmentData['skpdTotalAssesment']), backgroundColor: '#40795A' }
                        ]
                    },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, borderColor: '#ffffff', borderWidth: 2 }
                });

                const aspekLabels = @json($assesmentData['aspekLabels']);
                const aspekValues = @json($assesmentData['aspekValues']);
                new Chart(document.getElementById('barChartAspek'), {
                    type: 'bar',
                    data: {
                        labels: aspekLabels,
                        datasets: [{ label: 'Layanan', data: aspekValues, backgroundColor: '#751f1f', borderColor: '#97c6ad' }]
                    },
                    options: { scales: { y: { beginAtZero: true } } }
                });
                document.getElementById('detailTable').innerHTML = aspekLabels.map((l, i) => '<tr><td class="p-2 border">' + l + '</td><td class="p-2 border text-center">' + aspekValues[i] + '</td></tr>').join('');
            })();
        @endif

        $(document).ready(function() {
            if ($('.datatable-tailwind').length) {
                $('.datatable-tailwind').DataTable({
                    responsive: true,
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                    layout: {
                        topStart: {
                            buttons: [
                                { extend: 'excel', className: 'bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-xs font-semibold transition border border-gray-300 mr-1' },
                                { extend: 'pdf', className: 'bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-xs font-semibold transition border border-gray-300 mr-1' },
                                { extend: 'print', className: 'bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-xs font-semibold transition border border-gray-300' }
                            ]
                        }
                    },
                    language: {
                        search: 'Search:',
                        lengthMenu: 'Show _MENU_ data',
                        info: 'Show _START_ to _END_ of _TOTAL_ data',
                        paginate: { first: 'First', last: 'Last', next: 'Next', previous: 'Prev' }
                    }
                });
            }
        });
    </script>
</body>
</html>
