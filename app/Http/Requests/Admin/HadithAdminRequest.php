<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HadithAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            // Disimpan verbatim UTF-8 — jangan gunakan strip_tags atau normalisasi Unicode.
            'arabic_text' => ['required', 'string', 'max:10000'],
            'translation' => ['nullable', 'string', 'max:10000'],
            'transliteration' => ['nullable', 'string', 'max:10000'],
            'narrator' => ['nullable', 'string', 'max:180'],
            'collection_name' => ['required', 'string', 'max:180'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'grading' => ['nullable', 'string', 'max:100'],
            'verification_status' => [
                'required',
                Rule::in([
                    ContentGovernanceService::VERIFICATION_UNREVIEWED,
                    ContentGovernanceService::VERIFICATION_REVIEWED,
                    ContentGovernanceService::VERIFICATION_NEEDS_CORRECTION,
                ]),
            ],
            'editor_note' => ['nullable', 'string', 'max:2000'],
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
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'source_ids' => ['nullable', 'array'],
            'source_ids.*' => ['integer', 'exists:source_references,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'arabic_text.required' => 'Matan Arab hadis wajib diisi.',
            'collection_name.required' => 'Nama kitab atau koleksi hadis wajib diisi.',
        ];
    }
}
