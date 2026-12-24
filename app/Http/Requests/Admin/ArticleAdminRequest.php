<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Domain\Dakwah\Services\YouTubeUrlHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ArticleAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content_kind' => ['required', Rule::in(['artikel', 'edukasi', 'sirah'])],
            'title' => ['required', 'string', 'max:180'],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:50000'],
            'reading_minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
            'featured_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'featured_image_alt' => ['nullable', 'string', 'max:180'],
            'remove_featured_image' => ['nullable', 'boolean'],
            'youtube_url' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => [
                'required',
                Rule::in([
                    ContentGovernanceService::STATUS_DRAFT,
                    ContentGovernanceService::STATUS_PUBLISHED,
                    ContentGovernanceService::STATUS_ARCHIVED,
                ]),
            ],
            'published_at' => ['nullable', 'date'],
            'review_note' => ['nullable', 'string', 'max:1000'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'source_ids' => ['nullable', 'array'],
            'source_ids.*' => ['integer', 'exists:source_references,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rawYoutube = trim((string) $this->input('youtube_url', ''));
            $rawBody = trim(strip_tags((string) $this->input('body', '')));

            if ($rawYoutube !== '' && ! YouTubeUrlHelper::isValid($rawYoutube)) {
                $validator->errors()->add(
                    'youtube_url',
                    'Link YouTube harus menggunakan HTTPS dari domain resmi YouTube (youtube.com / youtu.be).'
                );
            }

            if ($rawYoutube === '' && $rawBody === '') {
                $validator->errors()->add(
                    'body',
                    'Isi artikel atau link YouTube wajib diisi salah satunya.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul konten wajib diisi.',
            'excerpt.required' => 'Ringkasan singkat wajib diisi.',
            'featured_image.mimes' => 'Format gambar harus JPG, PNG, atau WebP (SVG tidak diizinkan).',
            'featured_image.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
