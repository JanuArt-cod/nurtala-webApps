<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Worship\Services\WorshipService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class WorshipController extends Controller
{
    public function __construct(
        private readonly WorshipService $worshipService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Public/Worship/Index', [
            'policy' => $this->worshipService->policyMeta(),
            'defaultPeriod' => [
                'month' => (int) now()->month,
                'year' => (int) now()->year,
            ],
            'meta' => [
                'title' => 'Ibadah Harian',
                'description' => 'Jadwal salat berdasarkan wilayah, imsakiyah Ramadhan, kumpulan doa harian, perkiraan kalender Hijriah, dan tasbih digital.',
                'canonical' => route('worship.index'),
            ],
        ]);
    }

    public function prayerTimes(Request $request): Response
    {
        $rawTab = $request->query('tab');
        $initialTab = is_string($rawTab) && $rawTab === 'imsakiyah' ? 'imsakiyah' : 'salat';

        return Inertia::render('Public/Worship/PrayerTimes', [
            'policy' => $this->worshipService->policyMeta(),
            'defaultPeriod' => [
                'month' => (int) now()->month,
                'year' => (int) now()->year,
            ],
            'initialTab' => $initialTab,
            'meta' => [
                'title' => 'Waktu Salat & Imsakiyah',
                'description' => 'Jadwal salat, waktu imsak harian, dan kalender imsakiyah Ramadhan berdasarkan wilayah.',
                'canonical' => route('worship.prayer-times'),
            ],
        ]);
    }

    public function tasbih(): Response
    {
        return Inertia::render('Public/Worship/Tasbih', [
            'policy' => $this->worshipService->policyMeta(),
            'meta' => [
                'title' => 'Tasbih Digital',
                'description' => 'Tasbih digital tampilan fokus yang praktis dan tersimpan di perangkat Anda.',
                'canonical' => route('worship.tasbih'),
            ],
        ]);
    }

    public function provinces(): JsonResponse
    {
        return $this->runProviderJson(
            endpoint: '/ibadah/wilayah/provinsi',
            featureLabel: 'wilayah jadwal salat',
            callback: fn (): array => $this->worshipService->listPrayerProvinces(),
        );
    }

    public function regencies(Request $request): JsonResponse
    {
        $province = $this->validateRequiredText($request->query('provinsi'), 'provinsi');
        if ($province === null) {
            return $this->invalidParameterJson('Nama provinsi wajib diisi dan harus valid.');
        }

        return $this->runProviderJson(
            endpoint: '/ibadah/wilayah/kabkota',
            featureLabel: 'daftar kabupaten/kota',
            callback: fn (): array => $this->worshipService->listPrayerRegencies($province),
        );
    }

    public function schedule(Request $request): JsonResponse
    {
        $province = $this->validateRequiredText($request->query('provinsi'), 'provinsi');
        $regency = $this->validateRequiredText($request->query('kabkota'), 'kabkota');

        if ($province === null || $regency === null) {
            return $this->invalidParameterJson('Provinsi dan kabupaten/kota wajib diisi.');
        }

        $month = $this->parseIntParam($request->query('bulan'), (int) now()->month);
        $year = $this->parseIntParam($request->query('tahun'), (int) now()->year);

        if ($month === null || $month < 1 || $month > 12) {
            return $this->invalidParameterJson('Bulan harus berupa angka antara 1 sampai 12.');
        }

        if ($year === null || $year < 1970 || $year > 2100) {
            return $this->invalidParameterJson('Tahun harus berada di rentang 1970 sampai 2100.');
        }

        return $this->runProviderJson(
            endpoint: '/ibadah/jadwal-salat',
            featureLabel: 'jadwal salat',
            callback: fn (): array => $this->worshipService->getMonthlyPrayerSchedule($province, $regency, $month, $year),
        );
    }

    public function imsakiyahProvinces(): JsonResponse
    {
        return $this->runProviderJson(
            endpoint: '/ibadah/imsakiyah/provinsi',
            featureLabel: 'wilayah imsakiyah',
            callback: fn (): array => $this->worshipService->listImsakiyahProvinces(),
        );
    }

    public function imsakiyahRegencies(Request $request): JsonResponse
    {
        $province = $this->validateRequiredText($request->query('provinsi'), 'provinsi');
        if ($province === null) {
            return $this->invalidParameterJson('Nama provinsi wajib diisi dan harus valid.');
        }

        return $this->runProviderJson(
            endpoint: '/ibadah/imsakiyah/kabkota',
            featureLabel: 'daftar kabupaten/kota imsakiyah',
            callback: fn (): array => $this->worshipService->listImsakiyahRegencies($province),
        );
    }

    public function imsakiyah(Request $request): JsonResponse
    {
        $province = $this->validateRequiredText($request->query('provinsi'), 'provinsi');
        $regency = $this->validateRequiredText($request->query('kabkota'), 'kabkota');

        if ($province === null || $regency === null) {
            return $this->invalidParameterJson('Provinsi dan kabupaten/kota wajib diisi.');
        }

        return $this->runProviderJson(
            endpoint: '/ibadah/imsakiyah',
            featureLabel: 'jadwal imsakiyah Ramadhan',
            callback: fn (): array => $this->worshipService->getImsakiyah($province, $regency),
        );
    }

    public function duas(Request $request): JsonResponse
    {
        $group = $this->validateOptionalText($request->query('grup'), 120);
        if ($group === false) {
            return $this->invalidParameterJson('Filter grup doa tidak valid.');
        }

        $tag = $this->validateOptionalText($request->query('tag'), 80);
        if ($tag === false) {
            return $this->invalidParameterJson('Filter tag doa tidak valid.');
        }

        $search = $this->validateOptionalText($request->query('q'), 80);
        if ($search === false) {
            return $this->invalidParameterJson('Kata kunci pencarian doa tidak valid.');
        }

        return $this->runProviderJson(
            endpoint: '/ibadah/doa',
            featureLabel: 'doa harian',
            callback: fn (): array => $this->worshipService->listDuas($group, $tag, $search),
        );
    }

    public function duaDetail(int $id): JsonResponse
    {
        if ($id <= 0) {
            return $this->invalidParameterJson('Nomor doa harus berupa angka lebih dari 0.');
        }

        try {
            $detail = $this->worshipService->getDuaDetail($id);
        } catch (InvalidArgumentException $e) {
            return $this->invalidParameterJson($e->getMessage());
        } catch (ProviderException $e) {
            return $this->handleProviderException('/ibadah/doa/{id}', 'detail doa', $e);
        }

        if ($detail === null) {
            return $this->privateNoIndexJson([
                'status' => 'not_found',
                'message' => 'Doa yang diminta tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        return $this->privateNoIndexJson([
            'status' => 'ok',
            'data' => $detail,
        ], 200);
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     */
    private function runProviderJson(string $endpoint, string $featureLabel, callable $callback): JsonResponse
    {
        try {
            $data = $callback();
        } catch (InvalidArgumentException $e) {
            return $this->invalidParameterJson($e->getMessage());
        } catch (ProviderException $e) {
            return $this->handleProviderException($endpoint, $featureLabel, $e);
        }

        return $this->privateNoIndexJson([
            'status' => 'ok',
            'data' => $data,
        ], 200);
    }

    private function handleProviderException(string $endpoint, string $featureLabel, ProviderException $e): JsonResponse
    {
        Log::warning('Worship provider request failed.', [
            'endpoint' => $endpoint,
            'error_type' => $e->errorType,
            'provider' => $e->provider,
            'http_status' => $e->httpStatus,
        ]);

        $mapped = $this->worshipService->mapProviderError($e, $featureLabel);

        return $this->privateNoIndexJson([
            'status' => $mapped['payload']['code'],
            'message' => $mapped['payload']['message'],
            'retryable' => $mapped['payload']['retryable'],
            'retry_after_seconds' => $mapped['payload']['retry_after_seconds'],
            'data' => null,
        ], $mapped['status'], $mapped['retry_after_seconds']);
    }

    private function validateRequiredText(mixed $raw, string $field, int $maxLen = 120): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || mb_strlen($trimmed, 'UTF-8') > $maxLen) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return null;
        }

        return $trimmed;
    }

    private function validateOptionalText(mixed $raw, int $maxLen): string|null|false
    {
        if ($raw === null) {
            return null;
        }

        if (! is_string($raw)) {
            return false;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed, 'UTF-8') > $maxLen || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return false;
        }

        return $trimmed;
    }

    private function parseIntParam(mixed $raw, int $default): ?int
    {
        if ($raw === null || $raw === '') {
            return $default;
        }

        if (! is_string($raw) || ! ctype_digit($raw)) {
            return null;
        }

        return (int) $raw;
    }

    private function invalidParameterJson(string $message): JsonResponse
    {
        return $this->privateNoIndexJson([
            'status' => 'invalid_parameter',
            'message' => $message,
            'retryable' => false,
            'retry_after_seconds' => null,
            'data' => null,
        ], 422);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function privateNoIndexJson(array $payload, int $status, ?int $retryAfterSeconds = null): JsonResponse
    {
        $response = response()->json($payload, $status);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        if ($retryAfterSeconds !== null) {
            $response->headers->set('Retry-After', (string) $retryAfterSeconds);
        }

        return $response;
    }
}
