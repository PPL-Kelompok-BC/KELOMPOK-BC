<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI-35 (tambahan): validasi tambah dan ubah artikel oleh admin.
 */
class ArticleRequest extends FormRequest
{
    public const STATUS_TERBIT = 'terbit';

    public const STATUS_DRAF = 'draf';

    /** Hanya admin yang boleh menambah atau mengubah artikel. */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', 'in:'.self::STATUS_TERBIT.','.self::STATUS_DRAF],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul artikel wajib diisi.',
            'title.max' => 'Judul artikel maksimal 255 karakter.',
            'excerpt.max' => 'Ringkasan maksimal 500 karakter.',
            'content.required' => 'Isi artikel wajib diisi.',
            'status.required' => 'Status artikel wajib dipilih.',
            'status.in' => 'Status artikel harus terbit atau draf.',
        ];
    }

    /** True bila admin memilih menerbitkan artikel. */
    public function isPublishing(): bool
    {
        return $this->validated('status') === self::STATUS_TERBIT;
    }
}
