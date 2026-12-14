<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SkmController extends Controller
{
    /**
     * Tampilkan Dashboard Survei Kepuasan Masyarakat (SKM) melalui sematan iframe resmi.
     */
    public function index(): View
    {
        /** @var array<string, mixed> $talas */
        $talas = config('talas');
        $meta = $talas['meta'] ?? [];
        $embedUrl = (string) ($meta['skm_embed_url'] ?? 'https://devlop.bogorkab.go.id/index-skp/dashboard.php?page_code=D13k0m1nf0');

        return view('skm.index', [
            'meta' => $meta,
            'embedUrl' => $embedUrl,
        ]);
    }
}
