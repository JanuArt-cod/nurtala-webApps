<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\HomeBanner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HomeBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAdminAccess() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'image_mobile' => ['nullable', 'file', 'max:2048'],
            'image_desktop' => ['nullable', 'file', 'max:2048'],
            'remove_desktop_image' => ['nullable', 'boolean'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'focal_point_mobile' => ['nullable', 'string', Rule::in(array_keys(HomeBanner::FOCAL_POINTS))],
            'focal_point_desktop' => ['nullable', 'string', Rule::in(array_keys(HomeBanner::FOCAL_POINTS))],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_type' => ['required', 'string', Rule::in(HomeBanner::CTA_TYPES)],
            'cta_target' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', 'string', Rule::in(HomeBanner::STATUSES)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'confirm_fallback' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul banner wajib diisi.',
            'title.max' => 'Judul banner maksimal 160 karakter.',
            'image_mobile.max' => 'Ukuran gambar mobile maksimal 2 MB.',
            'image_desktop.max' => 'Ukuran gambar desktop maksimal 2 MB.',
            'cta_type.in' => 'Tipe CTA tidak valid.',
            'status.in' => 'Status banner tidak valid.',
            'starts_at.date' => 'Format waktu mulai tayang tidak valid.',
            'ends_at.date' => 'Format waktu berakhir tidak valid.',
        ];
    }
}
