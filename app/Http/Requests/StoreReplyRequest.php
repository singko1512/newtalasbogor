<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');
        $user = $this->user();

        if (! $user || ! $ticket) {
            return false;
        }

        if ($this->boolean('is_internal_note') && ! $user->isStaff()) {
            return false;
        }

        return $user->can('reply', $ticket);
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:2', 'max:5000'],
            'is_internal_note' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Pesan tanggapan tidak boleh kosong.',
            'attachments.max' => 'Maksimal 5 file lampiran per tanggapan.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
            'attachments.*.mimes' => 'Format file tidak diizinkan.',
        ];
    }
}
