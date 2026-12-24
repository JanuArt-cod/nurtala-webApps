<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Quran\Services\QuranService;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class QuranController extends Controller
{
    public function __construct(
        private readonly QuranService $quranService,
    ) {}

    public function index(Request $request): HttpResponse
    {
        $rawQuery = $request->query('q');
        $initialQuery = is_string($rawQuery) ? mb_substr(trim($rawQuery), 0, 80, 'UTF-8') : '';

        $meta = [
            'title' => "Al-Qur'an Digital",
            'description' => "Daftar 114 surat dan pembaca ayat Al-Qur'an Digital yang nyaman dibaca di perangkat Anda.",
            'canonical' => route('quran.index'),
        ];

        try {
            $catalog = $this->quranService->getCatalog();
        } catch (ProviderException $e) {
            Log::warning('Quran catalog request failed.', [
                'error_type' => $e->errorType,
                'provider' => $e->provider,
                'http_status' => $e->httpStatus,
            ]);

            $mapped = $this->quranService->mapProviderError($e);

            return $this->applyErrorHeaders(
                Inertia::render('Public/Quran/Index', [
                    'catalog' => null,
                    'initialQuery' => $initialQuery,
                    'error' => $mapped['payload'],
                    'meta' => $meta,
                ])->toResponse($request)->setStatusCode($mapped['status']),
                $mapped['retry_after_seconds'],
            );
        }

        $response = Inertia::render('Public/Quran/Index', [
            'catalog' => $catalog,
            'initialQuery' => $initialQuery,
            'error' => null,
            'meta' => $meta,
        ])->toResponse($request);

        return $this->applySuccessCacheHeaders($response);
    }

    public function show(Request $request, string $slug): HttpResponse|RedirectResponse
    {
        $normalizedSlug = strtolower($slug);

        try {
            $listData = $this->quranService->getSurahListData();
        } catch (ProviderException $e) {
            return $this->renderShowError($request, $normalizedSlug, $e);
        }

        $summary = $this->quranService->findSurahInList($normalizedSlug, $listData);
        if ($summary === null) {
            abort(404);
        }

        if ($slug !== $normalizedSlug) {
            return redirect()->route('quran.show', ['slug' => $normalizedSlug], 301);
        }

        try {
            $page = $this->quranService->buildSurahPage($summary, $listData);
        } catch (ProviderException $e) {
            if ($e->errorType === ProviderException::TYPE_NOT_FOUND) {
                abort(404);
            }

            return $this->renderShowError($request, $normalizedSlug, $e);
        }

        $surah = $page['detail']['surah'];
        $ayahCount = (int) $surah['ayah_count'];
        $initialAyah = $this->resolveInitialAyah($request->query('ayat'), $ayahCount);
        $attribution = $this->quranService->attribution();
        $canonical = route('quran.show', ['slug' => $surah['slug']]);

        $response = Inertia::render('Public/Quran/Show', [
            'detail' => $page['detail'],
            'surahOptions' => $page['surah_options'],
            'initialAyah' => $initialAyah,
            'error' => null,
            'meta' => [
                'title' => "Surat {$surah['latin_name']} (Surah {$surah['number']})",
                'description' => "Baca Surat {$surah['latin_name']} ({$surah['meaning_id']}), {$ayahCount} ayat, diturunkan di {$surah['revelation_place']} — sumber {$attribution['name']}.",
                'canonical' => $canonical,
                'breadcrumbs' => [
                    ['label' => 'Beranda', 'href' => route('home')],
                    ['label' => "Al-Qur'an Digital", 'href' => route('quran.index')],
                    ['label' => "Surat {$surah['latin_name']}", 'href' => $canonical],
                ],
            ],
        ])->toResponse($request);

        return $this->applySuccessCacheHeaders($response);
    }

    public function tafsir(string $slug): JsonResponse
    {
        if (! $this->quranService->isTafsirEnabled()) {
            return $this->privateNoIndexJson([
                'status' => 'disabled',
                'message' => 'Tafsir sedang dinonaktifkan sementara.',
                'data' => null,
            ], 403);
        }

        try {
            $tafsir = $this->quranService->getTafsirBySlug($slug);
        } catch (ProviderException $e) {
            Log::warning('Quran tafsir request failed.', [
                'error_type' => $e->errorType,
                'provider' => $e->provider,
                'http_status' => $e->httpStatus,
            ]);

            $mapped = $this->quranService->mapProviderError($e);

            return $this->privateNoIndexJson([
                'status' => 'error',
                'error' => $mapped['payload'],
                'data' => null,
            ], $mapped['status'], $mapped['retry_after_seconds']);
        }

        if ($tafsir === null) {
            return $this->privateNoIndexJson([
                'status' => 'not_found',
                'message' => 'Tafsir belum tersedia untuk surat ini.',
                'data' => null,
            ], 404);
        }

        return $this->privateNoIndexJson([
            'status' => 'ok',
            'data' => $tafsir,
        ], 200);
    }

    private function renderShowError(Request $request, string $normalizedSlug, ProviderException $e): HttpResponse
    {
        Log::warning('Quran surah request failed.', [
            'error_type' => $e->errorType,
            'provider' => $e->provider,
            'http_status' => $e->httpStatus,
        ]);

        $mapped = $this->quranService->mapProviderError($e);

        return $this->applyErrorHeaders(
            Inertia::render('Public/Quran/Show', [
                'detail' => null,
                'surahOptions' => [],
                'initialAyah' => null,
                'error' => $mapped['payload'],
                'meta' => [
                    'title' => "Surat — Al-Qur'an Digital",
                    'description' => "Baca ayat-ayat Al-Qur'an Digital dengan tampilan yang jelas dan nyaman di perangkat Anda.",
                    'canonical' => route('quran.show', ['slug' => $normalizedSlug]),
                ],
            ])->toResponse($request)->setStatusCode($mapped['status']),
            $mapped['retry_after_seconds'],
        );
    }

    private function resolveInitialAyah(mixed $rawAyah, int $ayahCount): ?int
    {
        if (! is_string($rawAyah) || ! ctype_digit($rawAyah)) {
            return null;
        }

        $number = (int) $rawAyah;

        return ($number >= 1 && $number <= $ayahCount) ? $number : null;
    }

    private function applySuccessCacheHeaders(HttpResponse $response): HttpResponse
    {
        if (! $this->quranService->isCacheAllowed()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function applyErrorHeaders(HttpResponse $response, ?int $retryAfterSeconds): HttpResponse
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        if ($retryAfterSeconds !== null) {
            $response->headers->set('Retry-After', (string) $retryAfterSeconds);
        }

        return $response;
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
