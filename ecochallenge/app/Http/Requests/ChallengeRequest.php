<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Aturan validasi yang dipakai bersama oleh tambah (PBI-09) dan ubah (PBI-10) challenge.
 * Perbedaan antar keduanya ada di StoreChallengeRequest dan UpdateChallengeRequest.
 */
abstract class ChallengeRequest extends FormRequest
{
    /**
     * Hanya admin yang boleh menambah atau mengubah challenge.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * Aturan yang sama untuk tambah dan ubah. Aturan "exists" pada category_id
     * ditambahkan oleh kelas turunan karena berbeda.
     *
     * @return array<string, array<int, string>>
     */
    protected function commonRules(): array
    {
        return [
            'category_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'difficulty' => ['required', 'in:mudah,sedang'],
            'points' => ['required', 'integer', 'min:1'],
            'proof_criteria' => ['required', 'string'],
            'estimated_co2e_gram' => ['required', 'integer', 'min:0'],
            'emission_source' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan error yang sama untuk tambah dan ubah.
     *
     * @return array<string, string>
     */
    protected function commonMessages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.',
            'title.required' => 'Judul challenge wajib diisi.',
            'description.required' => 'Deskripsi challenge wajib diisi.',
            'difficulty.required' => 'Tingkat kesulitan wajib dipilih.',
            'difficulty.in' => 'Tingkat kesulitan harus mudah atau sedang.',
            'points.required' => 'Poin wajib diisi.',
            'points.min' => 'Poin harus lebih besar dari 0.',
            'proof_criteria.required' => 'Kriteria bukti wajib diisi.',
            'estimated_co2e_gram.required' => 'Estimasi emisi wajib diisi.',
            'estimated_co2e_gram.integer' => 'Estimasi emisi harus berupa angka bulat.',
            'estimated_co2e_gram.min' => 'Estimasi emisi tidak boleh negatif.',
            'emission_source.required' => 'Sumber emisi wajib diisi.',
        ];
    }
}
