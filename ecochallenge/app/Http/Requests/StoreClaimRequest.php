<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPhotoUpload;

class StoreClaimRequest extends AuthenticatedRequest
{
    use ValidatesPhotoUpload;

    public function rules(): array
    {
        return [
            'photo' => $this->photoRules(),
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return $this->photoMessages('Foto bukti') + [
            'note.max' => 'Keterangan maksimal 300 karakter.',
        ];
    }
}
