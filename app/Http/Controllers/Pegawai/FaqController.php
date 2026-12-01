<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Faq;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $faqs = Faq::query()
            ->with('category')
            ->published()
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = '%'.trim((string) $request->string('search')).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('question', 'like', $term)->orWhere('answer', 'like', $term);
                });
            })
            ->when($request->filled('category_id'), fn (Builder $q) => $q->where('category_id', $request->integer('category_id')))
            ->get();

        $categories = Category::query()->active()->orderBy('sort_order')->get();
        $supportHours = SystemSetting::getValue('support_hours', 'Senin – Jumat, 08.00 – 16.30 WIB');
        $supportExtension = SystemSetting::getValue('support_extension', 'Ext. 101 / helpdesk@kominfo.go.id');

        return view('pegawai.faq.index', compact('faqs', 'categories', 'supportHours', 'supportExtension'));
    }
}
