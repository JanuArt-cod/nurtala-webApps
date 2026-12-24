<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Dakwah\Services\YouTubeUrlHelper;
use App\Models\KebaikanBanner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KebaikanBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('kebaikanBanner') !== null;

        return [
            'label' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:140'],
            'subtitle' => ['nullable', 'string', 'max:260'],
            'image' => [
                $isUpdate ? 'nullable' : 'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'image_alt' => ['required', 'string', 'max:180'],
            'youtube_url' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => [
                'required',
                Rule::in([
                    KebaikanBanner::STATUS_DRAFT,
                    KebaikanBanner::STATUS_PUBLISHED,
                    KebaikanBanner::STATUS_ARCHIVED,
                ]),
            ],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rawUrl = $this->input('youtube_url');
            if ($rawUrl !== null && trim((string) $rawUrl) !== '' && ! YouTubeUrlHelper::isValid((string) $rawUrl)) {
                $validator->errors()->add(
                    'youtube_url',
                    'Link YouTube harus menggunakan HTTPS dari domain resmi YouTube (youtube.com / youtu.be).'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul banner wajib diisi.',
            'image.required' => 'Gambar banner wajib diunggah.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP (SVG tidak diizinkan).',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'image_alt.required' => 'Teks alternatif (alt text) gambar wajib diisi untuk aksesibilitas.',
            'ends_at.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
