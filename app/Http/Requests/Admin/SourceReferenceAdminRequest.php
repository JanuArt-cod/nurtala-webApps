<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SourceReferenceAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:180'],
            'author' => ['nullable', 'string', 'max:180'],
            'source_type' => [
                'required',
                Rule::in(['book', 'official_website', 'journal', 'api', 'audio', 'other']),
            ],
            'url' => ['nullable', 'string', 'max:500'],
            'identifier' => ['nullable', 'string', 'max:120'],
            'accessed_at' => ['nullable', 'date'],
            'license_note' => ['nullable', 'string', 'max:2000'],
            'attribution_text' => ['nullable', 'string', 'max:500'],
            'verification_status' => [
                'required',
                Rule::in([
                    ContentGovernanceService::VERIFICATION_UNREVIEWED,
                    ContentGovernanceService::VERIFICATION_REVIEWED,
                    ContentGovernanceService::VERIFICATION_NEEDS_CORRECTION,
                ]),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $url = trim((string) $this->input('url', ''));
            if ($url === '') {
                return;
            }

            $governance = app(ContentGovernanceService::class);
            if (! $governance->isSafeExternalUrl($url)) {
                $validator->errors()->add(
                    'url',
                    'URL sumber tidak valid atau menggunakan skema yang tidak diizinkan.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul sumber referensi wajib diisi.',
            'source_type.required' => 'Jenis sumber referensi wajib dipilih.',
        ];
    }
}
