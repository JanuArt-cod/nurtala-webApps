<?php

declare(strict_types=1);

namespace App\Domain\HomeBanner\Services;

use App\Domain\Admin\AuditLogger;
use App\Models\HomeBanner;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class HomeBannerService
{
    public const STORAGE_DISK = 'public';
    public const STORAGE_DIR = 'home-banners';
    public const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    public const MAX_FILE_BYTES = 2 * 1024 * 1024; // 2 MB
    public const MAX_DIMENSION = 4096;
    public const MIN_MOBILE_WIDTH = 320;
    public const MIN_MOBILE_HEIGHT = 180;
    public const MIN_DESKTOP_WIDTH = 640;
    public const MIN_DESKTOP_HEIGHT = 200;

    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @var array<int, string> */
    private const BLOCKED_EXTENSIONS = [
        'svg', 'svgz', 'php', 'phtml', 'phar', 'html', 'htm', 'js', 'xml',
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function uploadLimits(): array
    {
        return [
            'max_size_kb' => (int) (self::MAX_FILE_BYTES / 1024),
            'max_size_label' => '2 MB',
            'allowed_formats' => 'JPG, PNG, WebP (SVG ditolak)',
            'mobile_min' => self::MIN_MOBILE_WIDTH . '×' . self::MIN_MOBILE_HEIGHT . ' px',
            'mobile_recommended' => '1080×608 px (rasio 16:9)',
            'desktop_min' => self::MIN_DESKTOP_WIDTH . '×' . self::MIN_DESKTOP_HEIGHT . ' px',
            'desktop_recommended' => '1440×540 px (rasio 8:3)',
            'max_dimension' => self::MAX_DIMENSION . '×' . self::MAX_DIMENSION . ' px',
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function focalPointOptions(): array
    {
        $options = [];
        foreach (HomeBanner::FOCAL_POINTS as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * @return array<int, array{label: string, path: string}>
     */
    public function internalRouteSuggestions(): array
    {
        return [
            ['label' => "Al-Qur'an Digital", 'path' => '/quran'],
            ['label' => "Belajar Al-Qur'an", 'path' => '/belajar-al-quran'],
            ['label' => 'Ibadah Harian', 'path' => '/ibadah'],
            ['label' => 'Jadwal Salat', 'path' => '/ibadah/waktu-salat'],
            ['label' => 'Tasbih Digital', 'path' => '/ibadah/tasbih'],
            ['label' => 'Berbagi Kebaikan', 'path' => '/kebaikan'],
            ['label' => 'Artikel Kebaikan', 'path' => '/kebaikan/artikel'],
            ['label' => 'Hadis Terverifikasi', 'path' => '/kebaikan/hadis'],
            ['label' => 'Video YouTube', 'path' => '/kebaikan/video'],
        ];
    }

    public function safeImagePath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = trim(str_replace('\\', '/', $path));
        if ($trimmed === '' || str_contains($trimmed, '..') || str_contains($trimmed, "\0") || str_contains($trimmed, '://')) {
            return null;
        }

        if (! preg_match('/^home-banners\/[a-zA-Z0-9._-]+\.(jpe?g|png|webp)$/', $trimmed)) {
            return null;
        }

        return $trimmed;
    }

    public function publicImageUrl(?string $path, ?Carbon $updatedAt = null): ?string
    {
        $safe = $this->safeImagePath($path);
        if ($safe === null) {
            return null;
        }

        $url = '/storage/' . ltrim($safe, '/');
        if ($updatedAt !== null) {
            $url .= '?v=' . $updatedAt->getTimestamp();
        }

        return $url;
    }

    /**
     * Simpan file raster terverifikasi dengan nama acak UUID.
     * Menolak SVG, file non-raster, ukuran berlebih, atau dimensi tidak valid.
     */
    public function storeUploadedImage(UploadedFile $file, string $variant = 'mobile'): string
    {
        $field = $variant === 'desktop' ? 'image_desktop' : 'image_mobile';

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $field => 'Unggahan gambar gagal atau tidak lengkap. Silakan coba lagi.',
            ]);
        }

        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        if (in_array($clientExt, self::BLOCKED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                $field => 'Format SVG atau skrip tidak diizinkan. Unggah gambar JPG, PNG, atau WebP.',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                $field => 'File gambar sementara tidak dapat dibaca server.',
            ]);
        }

        $size = @filesize($realPath);
        if ($size === false || $size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw ValidationException::withMessages([
                $field => 'Ukuran gambar harus lebih dari 0 dan maksimal 2 MB.',
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->file($realPath));
        if (! array_key_exists($detectedMime, self::ALLOWED_MIMES)) {
            throw ValidationException::withMessages([
                $field => 'Tipe file tidak diizinkan (SVG ditolak). Gunakan gambar JPG, PNG, atau WebP yang valid.',
            ]);
        }

        $imageInfo = @getimagesize($realPath);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo['mime'])) {
            throw ValidationException::withMessages([
                $field => 'Isi file bukan gambar raster yang valid.',
            ]);
        }

        $infoMime = strtolower((string) $imageInfo['mime']);
        if ($infoMime !== $detectedMime) {
            throw ValidationException::withMessages([
                $field => 'Header gambar tidak sesuai dengan tipe konten file.',
            ]);
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        $minWidth = $variant === 'desktop' ? self::MIN_DESKTOP_WIDTH : self::MIN_MOBILE_WIDTH;
        $minHeight = $variant === 'desktop' ? self::MIN_DESKTOP_HEIGHT : self::MIN_MOBILE_HEIGHT;

        if ($width < $minWidth || $height < $minHeight) {
            throw ValidationException::withMessages([
                $field => "Dimensi gambar {$variant} minimal {$minWidth}×{$minHeight} px (saat ini {$width}×{$height} px).",
            ]);
        }

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw ValidationException::withMessages([
                $field => 'Dimensi gambar maksimal ' . self::MAX_DIMENSION . '×' . self::MAX_DIMENSION . ' px.',
            ]);
        }

        $contents = @file_get_contents($realPath);
        if (! is_string($contents) || $contents === '') {
            throw ValidationException::withMessages([
                $field => 'Isi gambar tidak dapat dibaca.',
            ]);
        }

        $extension = self::ALLOWED_MIMES[$detectedMime];
        $path = self::STORAGE_DIR . '/' . Str::uuid()->toString() . '.' . $extension;

        Storage::disk(self::STORAGE_DISK)->put($path, $contents);

        return $path;
    }

    /**
     * Validasi dan normalisasi CTA agar hanya menerima route internal aman atau URL HTTPS.
     *
     * @return array{cta_type: string, cta_label: ?string, cta_target: ?string}
     */
    public function normalizeCta(string $type, ?string $label, ?string $target): array
    {
        $cleanType = trim($type);
        if (! in_array($cleanType, HomeBanner::CTA_TYPES, true)) {
            throw ValidationException::withMessages([
                'cta_type' => 'Tipe CTA tidak valid.',
            ]);
        }

        if ($cleanType === HomeBanner::CTA_NONE) {
            return [
                'cta_type' => HomeBanner::CTA_NONE,
                'cta_label' => null,
                'cta_target' => null,
            ];
        }

        $cleanLabel = trim((string) $label);
        $cleanTarget = trim((string) $target);

        if ($cleanLabel === '') {
            throw ValidationException::withMessages([
                'cta_label' => 'Label tombol CTA wajib diisi jika CTA diaktifkan.',
            ]);
        }

        if ($cleanTarget === '') {
            throw ValidationException::withMessages([
                'cta_target' => 'Tujuan CTA wajib diisi jika CTA diaktifkan.',
            ]);
        }

        if (preg_match('/[\x00-\x20\x7F\\\\]/', $cleanTarget)) {
            throw ValidationException::withMessages([
                'cta_target' => 'Tujuan CTA tidak boleh mengandung spasi atau karakter kontrol.',
            ]);
        }

        if ($cleanType === HomeBanner::CTA_INTERNAL) {
            if (! str_starts_with($cleanTarget, '/') || str_starts_with($cleanTarget, '//')) {
                throw ValidationException::withMessages([
                    'cta_target' => 'Tautan internal harus diawali satu garis miring (/), misalnya /quran atau /kebaikan.',
                ]);
            }

            if (str_contains($cleanTarget, '..')) {
                throw ValidationException::withMessages([
                    'cta_target' => 'Tautan internal tidak valid.',
                ]);
            }

            if (! preg_match('/^\/(?:[a-zA-Z0-9\-._~\/]*)(?:\?[a-zA-Z0-9\-._~=&%]*)?(?:#[a-zA-Z0-9\-._~]*)?$/', $cleanTarget)) {
                throw ValidationException::withMessages([
                    'cta_target' => 'Format tautan internal mengandung karakter yang tidak diizinkan.',
                ]);
            }

            $pathOnly = strtolower((string) (parse_url($cleanTarget, PHP_URL_PATH) ?? '/'));
            if ($pathOnly === '/admin' || str_starts_with($pathOnly, '/admin/')) {
                throw ValidationException::withMessages([
                    'cta_target' => 'Banner beranda publik tidak boleh mengarah ke Panel Admin.',
                ]);
            }

            return [
                'cta_type' => HomeBanner::CTA_INTERNAL,
                'cta_label' => $cleanLabel,
                'cta_target' => $cleanTarget,
            ];
        }

        // External strictly HTTPS only
        $parsed = parse_url($cleanTarget);
        if (
            ! is_array($parsed)
            || filter_var($cleanTarget, FILTER_VALIDATE_URL) === false
            || strtolower((string) ($parsed['scheme'] ?? '')) !== 'https'
            || empty($parsed['host'])
            || isset($parsed['user'])
            || isset($parsed['pass'])
        ) {
            throw ValidationException::withMessages([
                'cta_target' => 'Tautan eksternal harus berupa URL HTTPS yang valid tanpa kredensial.',
            ]);
        }

        return [
            'cta_type' => HomeBanner::CTA_EXTERNAL,
            'cta_label' => $cleanLabel,
            'cta_target' => $cleanTarget,
        ];
    }

    public function parseInputDateTime(?string $value): ?Carbon
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::parse($trimmed, self::DISPLAY_TIMEZONE)
                ->setTimezone((string) config('app.timezone', 'UTC'));
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'starts_at' => 'Format tanggal/waktu tidak valid.',
            ]);
        }
    }

    public function formatForInput(?Carbon $value): ?string
    {
        return $value?->copy()->setTimezone(self::DISPLAY_TIMEZONE)->format('Y-m-d\TH:i');
    }

    public function formatDisplay(?Carbon $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value?->copy()->setTimezone(self::DISPLAY_TIMEZONE)->format('d M Y, H:i') . ' WIB';
    }

    public function validateSchedule(?Carbon $startsAt, ?Carbon $endsAt, string $status): void
    {
        if ($status === HomeBanner::STATUS_SCHEDULED && $startsAt === null) {
            throw ValidationException::withMessages([
                'starts_at' => 'Waktu mulai tayang wajib diisi untuk status Terjadwal.',
            ]);
        }

        if ($startsAt !== null && $endsAt !== null && $endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu berakhir harus lebih lambat dari waktu mulai tayang.',
            ]);
        }
    }

    public function assertReadyForLive(
        string $title,
        ?string $imageMobilePath,
        ?string $imageAlt,
        string $status,
        ?Carbon $startsAt,
        ?Carbon $endsAt,
    ): void {
        if (! in_array($status, [HomeBanner::STATUS_PUBLISHED, HomeBanner::STATUS_SCHEDULED], true)) {
            return;
        }

        $errors = [];

        if (trim($title) === '') {
            $errors['title'] = 'Judul utama wajib diisi sebelum menerbitkan banner.';
        }

        if ($this->safeImagePath($imageMobilePath) === null) {
            $errors['image_mobile'] = 'Gambar mobile wajib diunggah sebelum banner dapat diterbitkan atau dijadwalkan.';
        }

        if (trim((string) $imageAlt) === '') {
            $errors['image_alt'] = 'Teks alternatif (alt text) wajib diisi sebelum banner dapat diterbitkan atau dijadwalkan.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $this->validateSchedule($startsAt, $endsAt, $status);
    }

    public function isCurrentlyActive(HomeBanner $banner, ?Carbon $at = null): bool
    {
        $now = $at ?? now();

        if ($this->safeImagePath($banner->image_mobile_path) === null) {
            return false;
        }

        if (trim((string) $banner->image_alt) === '') {
            return false;
        }

        if ($banner->ends_at !== null && $banner->ends_at->lt($now)) {
            return false;
        }

        if ($banner->status === HomeBanner::STATUS_PUBLISHED) {
            return $banner->starts_at === null || $banner->starts_at->lte($now);
        }

        if ($banner->status === HomeBanner::STATUS_SCHEDULED) {
            return $banner->starts_at !== null && $banner->starts_at->lte($now);
        }

        return false;
    }

    public function effectiveState(HomeBanner $banner): string
    {
        $now = now();

        if ($banner->status === HomeBanner::STATUS_DRAFT) {
            return 'draft';
        }

        if ($banner->status === HomeBanner::STATUS_ARCHIVED) {
            return 'archived';
        }

        if ($banner->ends_at !== null && $banner->ends_at->lt($now)) {
            return 'expired';
        }

        if ($banner->starts_at !== null && $banner->starts_at->gt($now)) {
            return 'upcoming';
        }

        if ($this->isCurrentlyActive($banner, $now)) {
            return 'active';
        }

        return 'draft';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(
        array $data,
        User $actor,
        ?UploadedFile $mobileFile = null,
        ?UploadedFile $desktopFile = null,
        ?Request $request = null,
    ): HomeBanner {
        $uploadedPaths = [];

        try {
            $mobilePath = $mobileFile ? $this->storeUploadedImage($mobileFile, 'mobile') : null;
            if ($mobilePath !== null) {
                $uploadedPaths[] = $mobilePath;
            }

            $desktopPath = $desktopFile ? $this->storeUploadedImage($desktopFile, 'desktop') : null;
            if ($desktopPath !== null) {
                $uploadedPaths[] = $desktopPath;
            }

            $cta = $this->normalizeCta(
                (string) ($data['cta_type'] ?? HomeBanner::CTA_NONE),
                isset($data['cta_label']) ? (string) $data['cta_label'] : null,
                isset($data['cta_target']) ? (string) $data['cta_target'] : null,
            );

            $status = (string) ($data['status'] ?? HomeBanner::STATUS_DRAFT);
            $startsAt = $this->parseInputDateTime(isset($data['starts_at']) ? (string) $data['starts_at'] : null);
            $endsAt = $this->parseInputDateTime(isset($data['ends_at']) ? (string) $data['ends_at'] : null);
            $this->validateSchedule($startsAt, $endsAt, $status);

            $title = trim((string) ($data['title'] ?? ''));
            $alt = $this->nullableTrim($data['image_alt'] ?? null);
            $this->assertReadyForLive($title, $mobilePath, $alt, $status, $startsAt, $endsAt);

            $focalMobile = $this->normalizeFocalPoint($data['focal_point_mobile'] ?? null);
            $focalDesktop = $this->normalizeFocalPoint($data['focal_point_desktop'] ?? null);

            return DB::transaction(function () use (
                $data,
                $actor,
                $request,
                $mobilePath,
                $desktopPath,
                $cta,
                $status,
                $startsAt,
                $endsAt,
                $title,
                $alt,
                $focalMobile,
                $focalDesktop,
            ): HomeBanner {
                $nextOrder = isset($data['sort_order']) && $data['sort_order'] !== '' && $data['sort_order'] !== null
                    ? (int) $data['sort_order']
                    : ((int) HomeBanner::max('sort_order') + 10);

                $banner = HomeBanner::create([
                    'label' => $this->nullableTrim($data['label'] ?? null),
                    'title' => $title,
                    'subtitle' => $this->nullableTrim($data['subtitle'] ?? null),
                    'image_mobile_path' => $mobilePath,
                    'image_desktop_path' => $desktopPath,
                    'image_alt' => $alt,
                    'focal_point_mobile' => $focalMobile,
                    'focal_point_desktop' => $focalDesktop,
                    'cta_label' => $cta['cta_label'],
                    'cta_type' => $cta['cta_type'],
                    'cta_target' => $cta['cta_target'],
                    'sort_order' => max(0, $nextOrder),
                    'status' => $status,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $this->auditLogger->record(
                    $actor,
                    $status === HomeBanner::STATUS_PUBLISHED ? 'home_banner.published' : 'home_banner.created',
                    'home_banner',
                    $banner->id,
                    null,
                    $banner->toAuditArray(),
                    $request,
                );

                return $banner;
            });
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $path) {
                $this->deleteUnreferencedPath($path);
            }
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(
        HomeBanner $banner,
        array $data,
        User $actor,
        ?UploadedFile $mobileFile = null,
        ?UploadedFile $desktopFile = null,
        bool $removeDesktopImage = false,
        bool $confirmFallback = false,
        ?Request $request = null,
    ): HomeBanner {
        $uploadedPaths = [];
        $obsoletePaths = [];

        try {
            $oldMobile = $banner->image_mobile_path;
            $oldDesktop = $banner->image_desktop_path;

            $newMobile = $mobileFile ? $this->storeUploadedImage($mobileFile, 'mobile') : $oldMobile;
            if ($mobileFile && $newMobile !== null) {
                $uploadedPaths[] = $newMobile;
                if ($oldMobile !== null && $oldMobile !== $newMobile) {
                    $obsoletePaths[] = $oldMobile;
                }
            }

            if ($desktopFile) {
                $newDesktop = $this->storeUploadedImage($desktopFile, 'desktop');
                $uploadedPaths[] = $newDesktop;
                if ($oldDesktop !== null && $oldDesktop !== $newDesktop) {
                    $obsoletePaths[] = $oldDesktop;
                }
            } elseif ($removeDesktopImage) {
                $newDesktop = null;
                if ($oldDesktop !== null) {
                    $obsoletePaths[] = $oldDesktop;
                }
            } else {
                $newDesktop = $oldDesktop;
            }

            $cta = $this->normalizeCta(
                (string) ($data['cta_type'] ?? $banner->cta_type),
                array_key_exists('cta_label', $data) ? (string) ($data['cta_label'] ?? '') : $banner->cta_label,
                array_key_exists('cta_target', $data) ? (string) ($data['cta_target'] ?? '') : $banner->cta_target,
            );

            $status = (string) ($data['status'] ?? $banner->status);
            $startsAt = array_key_exists('starts_at', $data)
                ? $this->parseInputDateTime($data['starts_at'] !== null ? (string) $data['starts_at'] : null)
                : $banner->starts_at;
            $endsAt = array_key_exists('ends_at', $data)
                ? $this->parseInputDateTime($data['ends_at'] !== null ? (string) $data['ends_at'] : null)
                : $banner->ends_at;
            $this->validateSchedule($startsAt, $endsAt, $status);

            $title = trim((string) ($data['title'] ?? $banner->title));
            $alt = array_key_exists('image_alt', $data)
                ? $this->nullableTrim($data['image_alt'])
                : $banner->image_alt;
            $this->assertReadyForLive($title, $newMobile, $alt, $status, $startsAt, $endsAt);

            $focalMobile = $this->normalizeFocalPoint($data['focal_point_mobile'] ?? $banner->focal_point_mobile);
            $focalDesktop = $this->normalizeFocalPoint($data['focal_point_desktop'] ?? $banner->focal_point_desktop);

            $updated = DB::transaction(function () use (
                $banner,
                $data,
                $actor,
                $request,
                $newMobile,
                $newDesktop,
                $cta,
                $status,
                $startsAt,
                $endsAt,
                $title,
                $alt,
                $focalMobile,
                $focalDesktop,
                $confirmFallback,
            ): HomeBanner {
                $locked = HomeBanner::query()->lockForUpdate()->findOrFail($banner->id);
                $before = $locked->toAuditArray();

                $candidate = clone $locked;
                $candidate->fill([
                    'image_mobile_path' => $newMobile,
                    'image_alt' => $alt,
                    'status' => $status,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ]);

                if ($this->isCurrentlyActive($locked) && ! $this->isCurrentlyActive($candidate)) {
                    $this->guardLastActiveBanner($confirmFallback);
                }

                $locked->fill([
                    'label' => array_key_exists('label', $data) ? $this->nullableTrim($data['label']) : $locked->label,
                    'title' => $title,
                    'subtitle' => array_key_exists('subtitle', $data) ? $this->nullableTrim($data['subtitle']) : $locked->subtitle,
                    'image_mobile_path' => $newMobile,
                    'image_desktop_path' => $newDesktop,
                    'image_alt' => $alt,
                    'focal_point_mobile' => $focalMobile,
                    'focal_point_desktop' => $focalDesktop,
                    'cta_label' => $cta['cta_label'],
                    'cta_type' => $cta['cta_type'],
                    'cta_target' => $cta['cta_target'],
                    'sort_order' => isset($data['sort_order']) && $data['sort_order'] !== '' && $data['sort_order'] !== null
                        ? max(0, (int) $data['sort_order'])
                        : $locked->sort_order,
                    'status' => $status,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'updated_by' => $actor->id,
                ]);
                $locked->save();

                $action = match (true) {
                    $before['status'] !== HomeBanner::STATUS_PUBLISHED && $status === HomeBanner::STATUS_PUBLISHED => 'home_banner.published',
                    $before['status'] !== HomeBanner::STATUS_SCHEDULED && $status === HomeBanner::STATUS_SCHEDULED => 'home_banner.scheduled',
                    $before['status'] !== HomeBanner::STATUS_ARCHIVED && $status === HomeBanner::STATUS_ARCHIVED => 'home_banner.archived',
                    default => 'home_banner.updated',
                };

                $this->auditLogger->record(
                    $actor,
                    $action,
                    'home_banner',
                    $locked->id,
                    $before,
                    $locked->toAuditArray(),
                    $request,
                );

                return $locked;
            });
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $path) {
                $this->deleteUnreferencedPath($path);
            }
            throw $e;
        }

        // Hapus file lama hanya setelah transaksi DB sukses dan tidak lagi dirujuk banner mana pun
        foreach ($obsoletePaths as $oldPath) {
            $this->deleteUnreferencedPath($oldPath);
        }

        return $updated;
    }

    public function publish(HomeBanner $banner, User $actor, ?Request $request = null): HomeBanner
    {
        $this->normalizeCta($banner->cta_type, $banner->cta_label, $banner->cta_target);
        $this->assertReadyForLive(
            $banner->title,
            $banner->image_mobile_path,
            $banner->image_alt,
            HomeBanner::STATUS_PUBLISHED,
            $banner->starts_at,
            $banner->ends_at,
        );

        return DB::transaction(function () use ($banner, $actor, $request): HomeBanner {
            $locked = HomeBanner::query()->lockForUpdate()->findOrFail($banner->id);
            $before = $locked->toAuditArray();

            $locked->forceFill([
                'status' => HomeBanner::STATUS_PUBLISHED,
                'updated_by' => $actor->id,
            ])->save();

            $this->auditLogger->record(
                $actor,
                'home_banner.published',
                'home_banner',
                $locked->id,
                $before,
                $locked->toAuditArray(),
                $request,
            );

            return $locked;
        });
    }

    public function archive(
        HomeBanner $banner,
        User $actor,
        bool $confirmFallback = false,
        ?Request $request = null,
    ): HomeBanner {
        return DB::transaction(function () use ($banner, $actor, $confirmFallback, $request): HomeBanner {
            $locked = HomeBanner::query()->lockForUpdate()->findOrFail($banner->id);
            $before = $locked->toAuditArray();

            if ($this->isCurrentlyActive($locked)) {
                $this->guardLastActiveBanner($confirmFallback);
            }

            $locked->forceFill([
                'status' => HomeBanner::STATUS_ARCHIVED,
                'updated_by' => $actor->id,
            ])->save();

            $this->auditLogger->record(
                $actor,
                'home_banner.archived',
                'home_banner',
                $locked->id,
                $before,
                $locked->toAuditArray(),
                $request,
            );

            return $locked;
        });
    }

    /**
     * @param  array<int, int>  $orderedIds
     */
    public function reorder(array $orderedIds, User $actor, ?Request $request = null): void
    {
        $ids = array_values(array_unique(array_map('intval', $orderedIds)));
        if ($ids === []) {
            throw ValidationException::withMessages([
                'order' => 'Daftar urutan banner tidak boleh kosong.',
            ]);
        }

        DB::transaction(function () use ($ids, $actor, $request): void {
            $banners = HomeBanner::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($banners->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'order' => 'Sebagian ID banner tidak ditemukan.',
                ]);
            }

            $before = [];
            $after = [];

            foreach ($ids as $index => $id) {
                $banner = $banners->get($id);
                if (! $banner) {
                    continue;
                }
                $newOrder = ($index + 1) * 10;
                $before[$id] = $banner->sort_order;
                $after[$id] = $newOrder;

                if ($banner->sort_order !== $newOrder) {
                    $banner->forceFill([
                        'sort_order' => $newOrder,
                        'updated_by' => $actor->id,
                    ])->save();
                }
            }

            $this->auditLogger->record(
                $actor,
                'home_banner.reordered',
                'home_banner',
                null,
                ['sort_orders' => $before],
                ['sort_orders' => $after],
                $request,
            );
        });
    }

    /**
     * @return array{banners: array<int, array<string, mixed>>, failed: bool}
     */
    public function publicBannersForHome(): array
    {
        try {
            $rows = HomeBanner::query()
                ->publiclyVisible()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $banners = [];
            foreach ($rows as $banner) {
                $mobileUrl = $this->publicImageUrl($banner->image_mobile_path, $banner->updated_at);
                if ($mobileUrl === null) {
                    continue;
                }

                $desktopUrl = $this->publicImageUrl($banner->image_desktop_path, $banner->updated_at);

                $cta = null;
                if ($banner->cta_type !== HomeBanner::CTA_NONE && $banner->cta_label && $banner->cta_target) {
                    try {
                        $normalized = $this->normalizeCta($banner->cta_type, $banner->cta_label, $banner->cta_target);
                        $cta = [
                            'type' => $normalized['cta_type'],
                            'label' => $normalized['cta_label'],
                            'target' => $normalized['cta_target'],
                        ];
                    } catch (ValidationException) {
                        $cta = null;
                    }
                }

                $banners[] = [
                    'id' => $banner->id,
                    'label' => $banner->label,
                    'title' => $banner->title,
                    'subtitle' => $banner->subtitle,
                    'image_mobile_url' => $mobileUrl,
                    'image_desktop_url' => $desktopUrl ?: $mobileUrl,
                    'image_alt' => $banner->image_alt,
                    'focal_point_mobile' => $this->normalizeFocalPoint($banner->focal_point_mobile),
                    'focal_point_desktop' => $this->normalizeFocalPoint($banner->focal_point_desktop),
                    'cta' => $cta,
                ];
            }

            return ['banners' => $banners, 'failed' => false];
        } catch (Throwable $e) {
            Log::error('home_banners.load_failed', [
                'message' => $e->getMessage(),
            ]);

            return ['banners' => [], 'failed' => true];
        }
    }

    /**
     * @return array{total: int, active: int, upcoming: int, expired: int, draft: int, archived: int, using_fallback: bool}
     */
    public function statusSummary(): array
    {
        $all = HomeBanner::query()
            ->select(['id', 'status', 'starts_at', 'ends_at', 'image_mobile_path', 'image_alt'])
            ->get();

        $summary = [
            'total' => $all->count(),
            'active' => 0,
            'upcoming' => 0,
            'expired' => 0,
            'draft' => 0,
            'archived' => 0,
            'using_fallback' => true,
        ];

        foreach ($all as $banner) {
            $state = $this->effectiveState($banner);
            if (array_key_exists($state, $summary)) {
                $summary[$state]++;
            }
        }

        $summary['using_fallback'] = $summary['active'] === 0;

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    public function mapForAdmin(HomeBanner $banner): array
    {
        return [
            'id' => $banner->id,
            'label' => $banner->label,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'image_mobile_url' => $this->publicImageUrl($banner->image_mobile_path, $banner->updated_at),
            'image_desktop_url' => $this->publicImageUrl($banner->image_desktop_path, $banner->updated_at),
            'has_desktop_image' => $this->safeImagePath($banner->image_desktop_path) !== null,
            'image_alt' => $banner->image_alt,
            'focal_point_mobile' => $this->normalizeFocalPoint($banner->focal_point_mobile),
            'focal_point_desktop' => $this->normalizeFocalPoint($banner->focal_point_desktop),
            'cta_label' => $banner->cta_label,
            'cta_type' => $banner->cta_type,
            'cta_target' => $banner->cta_target,
            'sort_order' => $banner->sort_order,
            'status' => $banner->status,
            'effective_state' => $this->effectiveState($banner),
            'is_currently_active' => $this->isCurrentlyActive($banner),
            'starts_at_input' => $this->formatForInput($banner->starts_at),
            'ends_at_input' => $this->formatForInput($banner->ends_at),
            'starts_at_display' => $this->formatDisplay($banner->starts_at),
            'ends_at_display' => $this->formatDisplay($banner->ends_at),
            'creator_name' => $banner->creator?->name,
            'updater_name' => $banner->updater?->name,
            'updated_at_display' => $this->formatDisplay($banner->updated_at),
        ];
    }

    public function deleteUnreferencedPath(?string $path): void
    {
        $safe = $this->safeImagePath($path);
        if ($safe === null) {
            return;
        }

        $stillUsed = HomeBanner::query()
            ->where('image_mobile_path', $safe)
            ->orWhere('image_desktop_path', $safe)
            ->exists();

        if ($stillUsed) {
            return;
        }

        $disk = Storage::disk(self::STORAGE_DISK);
        if ($disk->exists($safe)) {
            $disk->delete($safe);
        }
    }

    private function guardLastActiveBanner(bool $confirmFallback): void
    {
        $activeCount = HomeBanner::query()->publiclyVisible()->lockForUpdate()->count();

        if ($activeCount <= 1 && ! $confirmFallback) {
            throw ValidationException::withMessages([
                'confirm_fallback' => 'Ini adalah satu-satunya banner aktif di Beranda. Konfirmasi penggunaan fallback brand lokal atau terbitkan banner pengganti terlebih dahulu.',
            ]);
        }
    }

    private function normalizeFocalPoint(mixed $value): string
    {
        $clean = trim((string) $value);

        return array_key_exists($clean, HomeBanner::FOCAL_POINTS) ? $clean : 'center center';
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim((string) $value);

        return $clean === '' ? null : $clean;
    }
}
