<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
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
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($this->route('media') ?? $this->route('content')),
            ],
            'url_image' => ['sometimes', 'nullable', 'url', 'max:2048'],
            // File unggahan (opsional saat update): divalidasi tipe dan ukurannya.
            'thumbnail' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'rating' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'episodes' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['current', 'finished', 'ongoing'])],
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
