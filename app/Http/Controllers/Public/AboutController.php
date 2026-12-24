<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\About\Services\AboutPageService;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function show(AboutPageService $aboutService): Response
    {
        $about = $aboutService->getPublicContent();
        $siteName = $about['site_name'];

        $metaTitle = trim((string) ($about['meta_title'] ?? ''));
        if ($metaTitle === '') {
            $pageTitle = (string) $about['page_title'];
            $metaTitle = str_contains(mb_strtolower($pageTitle), mb_strtolower($siteName))
                ? $pageTitle
                : "{$pageTitle} — {$siteName}";
        }

        $metaDescription = trim((string) ($about['meta_description'] ?? ''));
        if ($metaDescription === '') {
            $metaDescription = mb_substr(trim((string) $about['subtitle'] ?: (string) $about['description']), 0, 160);
        }

        return Inertia::render('Public/About/Show', [
            'about' => $about,
            'meta' => [
                'title' => $metaTitle,
                'description' => $metaDescription,
                'canonical' => route('about.show'),
            ],
        ]);
    }
}