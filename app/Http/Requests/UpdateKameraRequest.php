<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update camera request validation.
 */
class UpdateKameraRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_kamera' => ['sometimes', 'string', 'max:100'],
            'lokasi' => ['sometimes', 'string', 'max:100'],
            'ip_address' => ['sometimes', 'string', 'regex:/^\d{1,3}(\.\d{1,3}){3}(:\d{1,5})?$/', 'max:45'],
            'stream_url' => ['nullable', 'string', 'url', 'max:255'],
            'status' => ['sometimes', 'string', 'in:aktif,nonaktif,error'],
        ];
    }
}
