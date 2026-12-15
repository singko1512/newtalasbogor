<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() ?? false;
    }

    public function rules(): array
    {
        $isServiceRequest = $this->input('ticket_type', Ticket::TYPE_SERVICE_REQUEST) === Ticket::TYPE_SERVICE_REQUEST;

        return [
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'ticket_type' => ['required', Rule::in([Ticket::TYPE_INCIDENT, Ticket::TYPE_SERVICE_REQUEST])],
            'category_id' => $isServiceRequest
                ? ['required', 'exists:categories,id']
                : ['nullable', 'exists:categories,id'],
            'subcategory_id' => $isServiceRequest
                ? [
                    'nullable',
                    Rule::exists('subcategories', 'id')->where('category_id', $this->input('category_id')),
                ]
                : ['nullable', 'exists:subcategories,id'],
            'department_id' => [
                Rule::requiredIf(fn (): bool => $this->user()?->department_id === null),
                'nullable',
                'exists:departments,id',
            ],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'urgency' => [
                $isServiceRequest ? 'required' : 'nullable',
                Rule::in([
                    Ticket::PRIORITY_LOW,
                    Ticket::PRIORITY_MEDIUM,
                    Ticket::PRIORITY_HIGH,
                    Ticket::PRIORITY_CRITICAL,
                ]),
            ],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'attachments' => $isServiceRequest
                ? ['required', 'array', 'min:1', 'max:5']
                : ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengajuan atau pertanyaan wajib diisi.',
            'title.min' => 'Judul pengajuan atau pertanyaan minimal 5 karakter.',
            'ticket_type.required' => 'Jenis pengajuan wajib dipilih.',
            'category_id.required' => 'Kategori layanan wajib dipilih.',
            'subcategory_id.exists' => 'Subkategori tidak sesuai dengan kategori yang dipilih.',
            'department_id.required' => 'Unit kerja wajib dipilih.',
            'urgency.required' => 'Tingkat urgensi wajib dipilih.',
            'description.required' => 'Penjelasan detail atau pertanyaan wajib diisi.',
            'description.min' => 'Tuliskan penjelasan atau pertanyaan minimal 15 karakter agar tim dapat menindaklanjuti.',
            'attachments.required' => 'Dokumen pendukung wajib diunggah (minimal 1 file).',
            'attachments.min' => 'Dokumen pendukung wajib diunggah (minimal 1 file).',
            'attachments.max' => 'Maksimal 5 file lampiran dalam satu pengajuan.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
            'attachments.*.mimes' => 'Format file harus berupa JPG, PNG, WEBP, PDF, DOC, DOCX, XLS, atau XLSX.',
        ];
    }
}
