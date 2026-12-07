<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddTempKrsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() === true;
    }

    public function rules(): array
    {
        return ['matkul_id' => ['required', 'integer', 'exists:matkuls,id']];
    }
}
