@extends('layouts.app')

@section('title', $meta['judul_brand'] . ' | ' . $meta['kepanjangan'])
@section('meta_description', 'Portal layanan dan aplikasi Dinas Komunikasi dan Informatika Kabupaten Bogor: katalog ' . $heroSummary['katalog_count'] . ' layanan digital, direktori ' . $direktoriSummary['app_items'] . ' aplikasi OPD, ' . $direktoriSummary['web_items'] . ' website bogorkab.go.id, ' . $direktoriSummary['desa_items'] . ' website desa.id, indeks SPBE, serta Smart City.')

@section('content')
    @include('partials.header', ['meta' => $meta, 'heroSummary' => $heroSummary])

    <main id="konten-utama">
        <div class="relative bg-[#0b2017]" data-hero-layanan-curtain>
            @include('partials.hero', [
                'meta' => $meta,
                'hero' => $hero,
                'heroSummary' => $heroSummary,
            ])
            @include('partials.layanan', [
                'layananUtama' => $layananUtama,
                'sopList' => $sopList,
                'serviceFilters' => $serviceFilters,
                'sopArchiveUrl' => $sopArchiveUrl,
                'loginUrl' => $meta['login_url'],
            ])
        </div>
        @include('partials.direktori', [
            'meta' => $meta,
            'direktori' => $direktori,
            'direktoriSummary' => $direktoriSummary,
            'webCategories' => $webCategories,
            'hasActiveFilter' => $hasActiveFilter,
            'directoryDataset' => $directoryDataset,
            'activeTab' => $activeTab,
            'activeWebCategory' => $activeWebCategory,
            'searchQuery' => $searchQuery,
            'perPage' => $perPage,
        ])
        @include('partials.capaian', [
            'meta' => $meta,
            'spbe' => $spbe,
            'smartCity' => $smartCity,
            'ekosistem' => $ekosistem,
        ])
        @include('partials.akses-portal', [
            'meta' => $meta,
            'portalRoles' => $portalRoles,
        ])
    </main>

    @include('partials.footer', [
        'meta' => $meta,
    ])
    @include('partials.modals', [
        'meta' => $meta,
        'spbe' => $spbe,
        'portalRoles' => $portalRoles,
        'portalLoginOptions' => $portalLoginOptions ?? [],
        'sopArchiveUrl' => $sopArchiveUrl,
        'sopCount' => count($sopList),
    ])
@endsection
