<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPhotoUpload;

class UpdateProfilePhotoRequest extends AuthenticatedRequest
{
    use ValidatesPhotoUpload;

    public function rules(): array
    {
        return [
            'photo' => [...$this->photoRules(), 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    public function messages(): array
    {
        return $this->photoMessages() + [
            'photo.dimensions' => 'Resolusi foto terlalu besar. Maksimal 6000 x 6000 piksel.',
        ];
    }
}
