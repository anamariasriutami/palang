<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKhsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() === true;
    }

    public function rules(): array
    {
        return ['ips' => ['required', 'numeric', 'min:0', 'max:4'], 'khs_file' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:5120']];
    }
}
