<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Dasar untuk form yang hanya boleh dikirim pengguna yang sudah login. */
abstract class AuthenticatedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}
