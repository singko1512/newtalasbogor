<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Faq;
use App\Models\SlaPolicy;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $slaPolicies = SlaPolicy::query()->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")->get();
        $settings = SystemSetting::query()->pluck('value', 'key');
        $faqs = Faq::query()->with('category')->orderBy('sort_order')->orderBy('id')->get();
        $categories = Category::query()->active()->orderBy('sort_order')->get();

        return view('staff.settings.index', compact('slaPolicies', 'settings', 'faqs', 'categories'));
    }

    public function updateSla(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'policies' => ['required', 'array'],
            'policies.*.response_time_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'policies.*.resolution_time_minutes' => ['required', 'integer', 'min:15', 'max:43200'],
            'policies.*.warning_threshold_percent' => ['required', 'integer', 'min:50', 'max:95'],
        ]);

        foreach ($validated['policies'] as $id => $data) {
            SlaPolicy::query()->whereKey($id)->update([
                'response_time_minutes' => (int) $data['response_time_minutes'],
                'resolution_time_minutes' => (int) $data['resolution_time_minutes'],
                'warning_threshold_percent' => (int) $data['warning_threshold_percent'],
            ]);
        }

        return back()->with('success', 'Kebijakan SLA per tingkat prioritas berhasil diperbarui.');
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'agency_name' => ['required', 'string', 'max:150'],
            'app_title' => ['required', 'string', 'max:150'],
            'support_hours' => ['required', 'string', 'max:150'],
            'support_extension' => ['required', 'string', 'max:150'],
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::setValue($key, $value, 'general');
        }

        return back()->with('success', 'Pengaturan umum sistem berhasil disimpan.');
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Faq::query()->create([
            'category_id' => ! empty($validated['category_id']) ? (int) $validated['category_id'] : null,
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_published' => true,
        ]);

        return back()->with('success', 'FAQ / Panduan berhasil ditambahkan.');
    }

    public function destroyFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'FAQ berhasil dihapus.');
    }
}
