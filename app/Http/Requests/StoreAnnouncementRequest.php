<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnnouncementRequest extends FormRequest
{
    /**
     * Otorisasi diperiksa menggunakan Gate::authorize di controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi server-side untuk pembuatan pengumuman mata kuliah.
     */
    public function rules(): array
    {
        return [
            'title'     => ['required', 'string', 'max:255'],
            'content'   => ['required', 'string', 'max:5000'],
            'is_pinned' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'   => 'Judul pengumuman wajib diisi.',
            'title.max'        => 'Judul pengumuman maksimal 255 karakter.',
            'content.required' => 'Isi pengumuman wajib diisi.',
            'content.max'      => 'Isi pengumuman maksimal 5000 karakter.',
        ];
    }
}
