<?php

namespace YanikKumar\StaticDocs\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use YanikKumar\StaticDocs\Services\DocsManager;

class DocsAdminController extends Controller
{
    public function index(Request $request, DocsManager $docs)
    {
        $perPage = (int) $request->input('per_page', 5);
        if (!in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 5;
        }

        $pagination = $docs->paginateCursor($request->query('cursor'), $perPage);

        return view('static-docs::admin.index', [
            'docs'       => $pagination['items'],
            'pagination' => $pagination,
            'theme'      => $docs->getTheme(),
            'presets'    => config('static-docs.themes', []),
        ]);
    }

    public function create(Request $request, DocsManager $docs)
    {
        $allDocs = $docs->all();
        $lastSlug = $allDocs !== [] ? (string) end($allDocs)['slug'] : '__first__';

        return view('static-docs::admin.form', [
            'doc' => [
                'slug'    => $request->query('slug', ''),
                'title'   => '',
                'section' => 'Getting Started',
                'icon'    => 'fa-book-open',
                'order'   => count($allDocs) + 1,
                'content' => "# Page Title\n\n## About This Page\nDescribe the overview here.\n\n## How It Works\n1. Step one\n2. Step two\n\n### Tips & Notes\n> Use `## Heading` or `### Subheading` to automatically create `#anchor` sub-topics in the sidebar.\n",
            ],
            'groupedPages' => $docs->groupedSidebar(),
            'showAfter'    => $lastSlug,
            'isEdit'       => false,
        ]);
    }

    public function store(Request $request, DocsManager $docs)
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:150',
            'slug'       => 'required|string|max:120',
            'section'    => 'required|string|max:80',
            'icon'       => 'nullable|string|max:60',
            'show_after' => 'nullable|string|max:120',
            'content'    => 'required|string',
        ]);

        $entry = $docs->save($validated);

        return redirect()->route('static-docs.admin.index')
            ->with('success', "Doc '{$entry['title']}' created and static HTML generated.");
    }

    public function edit(string $slug, DocsManager $docs)
    {
        $doc = $docs->find($slug);
        abort_if($doc === null, 404, 'Documentation page not found.');

        $grouped = [];
        foreach ($docs->groupedSidebar() as $section => $items) {
            $filtered = array_values(array_filter($items, fn (array $item): bool => ($item['slug'] ?? '') !== $doc['slug']));
            if ($filtered !== []) {
                $grouped[$section] = $filtered;
            }
        }

        return view('static-docs::admin.form', [
            'doc'          => $doc,
            'groupedPages' => $grouped,
            'showAfter'    => $docs->previousSlugFor($doc['slug']),
            'isEdit'       => true,
        ]);
    }

    public function update(Request $request, string $slug, DocsManager $docs)
    {
        $existing = $docs->find($slug);
        abort_if($existing === null, 404, 'Documentation page not found.');

        $validated = $request->validate([
            'title'      => 'required|string|max:150',
            'slug'       => 'required|string|max:120',
            'section'    => 'required|string|max:80',
            'icon'       => 'nullable|string|max:60',
            'show_after' => 'nullable|string|max:120',
            'content'    => 'required|string',
        ]);

        $entry = $docs->save($validated, $slug);

        return redirect()->route('static-docs.admin.index')
            ->with('success', "Doc '{$entry['title']}' updated and static HTML regenerated.");
    }

    public function destroy(string $slug, DocsManager $docs)
    {
        $docs->delete($slug);

        return redirect()->route('static-docs.admin.index')
            ->with('success', 'Documentation page deleted and static HTML rebuilt.');
    }

    public function bulkDestroy(Request $request, DocsManager $docs)
    {
        $validated = $request->validate([
            'slugs'   => 'required|array|min:1',
            'slugs.*' => 'required|string|max:120',
        ]);

        $count = $docs->deleteMany($validated['slugs']);

        return redirect()->route('static-docs.admin.index')
            ->with('success', "{$count} documentation page(s) deleted and static HTML rebuilt.");
    }

    public function updateTheme(Request $request, DocsManager $docs)
    {
        $validated = $request->validate([
            'preset'          => 'required|string|max:40',
            'brand_title'     => 'required|string|max:100',
            'logo_url'        => 'nullable|string|max:500',
            'logo_file'       => 'nullable|image|mimes:jpeg,jpg,png,svg,webp|max:2048',
            'primary_color'   => 'required|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'sidebar_bg'      => 'required|string|max:20',
            'custom_css'      => 'nullable|string|max:10000',
        ]);

        if ($request->hasFile('logo_file')) {
            $dir = public_path('vendor/static-docs');
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0775, true, true);
            }
            $file = $request->file('logo_file');
            $filename = 'logo_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $validated['logo_url'] = 'vendor/static-docs/' . $filename;
        }

        $docs->saveTheme($validated);

        return redirect()->route('static-docs.admin.index')
            ->with('success', 'Theme & logo updated and all static HTML docs regenerated.');
    }

    public function rebuild(DocsManager $docs)
    {
        $count = $docs->rebuildAll();

        return redirect()->route('static-docs.admin.index')
            ->with('success', "Rebuilt {$count} static HTML documentation page(s).");
    }

    public function uploadImage(Request $request, DocsManager $docs)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,gif,webp,svg|max:5120',
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '-', $baseName) ?: 'image';
        $filename = date('YmdHis') . '_' . substr(md5((string) microtime(true)), 0, 6) . '_' . trim($safeBase, '-') . '.' . $ext;

        $file->move($docs->imagesDirectory(), $filename);

        $url = route('static-docs.image', ['filename' => $filename], false);

        return response()->json([
            'url'      => $url,
            'markdown' => '![' . ($baseName ?: 'image') . '](' . $url . ')',
        ]);
    }

    public function preview(Request $request, DocsManager $docs)
    {
        $content = (string) $request->input('content', '');
        $rawHtml = Str::markdown($content);
        $extracted = $docs->extractHeadingsAndInjectIds($rawHtml);

        return response()->json([
            'html'     => $extracted['html'],
            'headings' => $extracted['headings'],
        ]);
    }
}
