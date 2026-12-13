<?php

namespace App\Http\Requests\Concerns;

/** Aturan unggah foto JPG/PNG maksimal 2 MB, dipakai foto profil dan foto bukti klaim. */
trait ValidatesPhotoUpload
{
    protected function photoRules(): array
    {
        return ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'];
    }

    /** $label: sebutan foto di pesan error, misalnya "Foto" atau "Foto bukti". */
    protected function photoMessages(string $label = 'Foto'): array
    {
        $wrongFormat = $label.' harus berformat JPG atau PNG.';

        return [
            'photo.required' => 'Pilih '.lcfirst($label).' terlebih dahulu.',
            'photo.file' => 'Foto gagal diunggah. Coba lagi.',
            'photo.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB.',
            'photo.image' => $wrongFormat,
            'photo.mimes' => $wrongFormat,
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
