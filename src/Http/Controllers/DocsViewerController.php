<?php

namespace YanikKumar\StaticDocs\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use YanikKumar\StaticDocs\Services\DocsManager;

class DocsViewerController extends Controller
{
    public function index(DocsManager $docs)
    {
        $allDocs = $docs->all();
        if ($allDocs !== []) {
            return redirect()->route('static-docs.show', $allDocs[0]['slug']);
        }

        return response()->view('static-docs::empty', [
            'theme' => $docs->getTheme(),
        ]);
    }

    public function show(string $slug, DocsManager $docs): Response
    {
        $cleanSlug = $docs->sanitizeSlug($slug);
        if ($cleanSlug === '' || !$docs->hasStaticHtml($cleanSlug)) {
            return response()->view('static-docs::empty', [
                'theme'       => $docs->getTheme(),
                'missingSlug' => $cleanSlug ?: $slug,
                'sidebar'     => $docs->groupedSidebar(),
            ], 404);
        }

        $html = File::get($docs->htmlFile($cleanSlug));

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function image(string $filename, DocsManager $docs)
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
            abort(404);
        }

        $path = $docs->imageFile($filename);
        if (!File::exists($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
