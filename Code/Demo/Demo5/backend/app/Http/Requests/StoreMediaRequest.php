<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('media', 'title')],
            'url_image' => ['nullable', 'url', 'max:2048'],
            
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'episodes' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', Rule::in(['current', 'finished', 'ongoing'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul konten wajib diisi',
            'title.unique' => 'Judul konten sudah digunakan',
            'thumbnail.image' => 'File harus berupa gambar',
            'thumbnail.mimes' => 'Format file harus JPG, JPEG, PNG, atau WEBP',
            'thumbnail.max' => 'Ukuran file maksimal 10 MB',
        ];
    }
}
