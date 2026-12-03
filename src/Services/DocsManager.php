<?php

namespace YanikKumar\StaticDocs\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DocsManager
{
    protected string $basePath;
    protected string $markdownPath;
    protected string $htmlPath;
    protected string $imagesPath;
    protected string $manifestFile;
    protected string $themeFile;
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->basePath = rtrim($config['storage_path'] ?? storage_path('app/docs'), '/\\');
        $this->markdownPath = $this->basePath . DIRECTORY_SEPARATOR . 'markdown';
        $this->htmlPath = $this->basePath . DIRECTORY_SEPARATOR . 'html';
        $this->imagesPath = $this->basePath . DIRECTORY_SEPARATOR . 'images';
        $this->manifestFile = $this->basePath . DIRECTORY_SEPARATOR . 'manifest.json';
        $this->themeFile = $this->basePath . DIRECTORY_SEPARATOR . 'theme.json';
    }

    protected function ensureDirectories(): void
    {
        foreach ([$this->basePath, $this->markdownPath, $this->htmlPath, $this->imagesPath] as $dir) {
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0775, true, true);
            }
        }
    }

    public function imagesDirectory(): string
    {
        $this->ensureDirectories();
        return $this->imagesPath;
    }

    public function imageFile(string $filename): string
    {
        return $this->imagesPath . DIRECTORY_SEPARATOR . basename($filename);
    }

    public function sanitizeSlug(string $slug): string
    {
        return Str::slug($slug);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $this->ensureDirectories();
        if (!File::exists($this->manifestFile)) {
            return [];
        }

        $decoded = json_decode(File::get($this->manifestFile), true);
        if (!is_array($decoded)) {
            return [];
        }

        usort($decoded, function (array $a, array $b): int {
            $orderCmp = ((int) ($a['order'] ?? 100)) <=> ((int) ($b['order'] ?? 100));
            return $orderCmp !== 0 ? $orderCmp : strcmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        return $decoded;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function groupedSidebar(): array
    {
        $groups = [];
        foreach ($this->all() as $doc) {
            $section = trim((string) ($doc['section'] ?? 'General')) ?: 'General';
            $groups[$section][] = $doc;
        }

        return $groups;
    }

    public function find(string $slug): ?array
    {
        $cleanSlug = $this->sanitizeSlug($slug);
        if ($cleanSlug === '') {
            return null;
        }

        foreach ($this->all() as $doc) {
            if (($doc['slug'] ?? '') === $cleanSlug) {
                $mdFile = $this->markdownFile($cleanSlug);
                $doc['content'] = File::exists($mdFile) ? File::get($mdFile) : '';
                return $doc;
            }
        }

        return null;
    }

    public function htmlFile(string $slug): string
    {
        return $this->htmlPath . DIRECTORY_SEPARATOR . $this->sanitizeSlug($slug) . '.html';
    }

    public function markdownFile(string $slug): string
    {
        return $this->markdownPath . DIRECTORY_SEPARATOR . $this->sanitizeSlug($slug) . '.md';
    }

    public function hasStaticHtml(string $slug): bool
    {
        $cleanSlug = $this->sanitizeSlug($slug);
        return $cleanSlug !== '' && File::exists($this->htmlFile($cleanSlug));
    }

    public function save(array $data, ?string $originalSlug = null): array
    {
        $this->ensureDirectories();

        $title = trim((string) $data['title']);
        $slug = $this->sanitizeSlug((string) ($data['slug'] ?? $title));
        if ($slug === '') {
            $slug = 'doc-' . time();
        }

        $section = trim((string) ($data['section'] ?? 'General')) ?: 'General';
        $icon = trim((string) ($data['icon'] ?? 'fa-file-lines')) ?: 'fa-file-lines';
        $order = (int) ($data['order'] ?? 10);
        $content = (string) ($data['content'] ?? '');

        $docs = $this->all();
        $oldClean = $originalSlug !== null ? $this->sanitizeSlug($originalSlug) : null;

        $docs = array_values(array_filter($docs, function (array $item) use ($slug, $oldClean): bool {
            $itemSlug = $item['slug'] ?? '';
            return $itemSlug !== $slug && ($oldClean === null || $itemSlug !== $oldClean);
        }));

        if ($oldClean !== null && $oldClean !== '' && $oldClean !== $slug) {
            File::delete($this->markdownFile($oldClean));
            File::delete($this->htmlFile($oldClean));
        }

        $entry = [
            'slug'       => $slug,
            'title'      => $title,
            'section'    => $section,
            'icon'       => $icon,
            'order'      => $order,
            'updated_at' => now()->toDateTimeString(),
        ];

        $showAfter = $data['show_after'] ?? null;
        if ($showAfter === '__first__') {
            array_unshift($docs, $entry);
        } elseif (is_string($showAfter) && $showAfter !== '') {
            $inserted = false;
            $reordered = [];
            foreach ($docs as $item) {
                $reordered[] = $item;
                if (($item['slug'] ?? '') === $showAfter) {
                    $reordered[] = $entry;
                    $inserted = true;
                }
            }
            if (!$inserted) {
                $reordered[] = $entry;
            }
            $docs = $reordered;
        } else {
            $docs[] = $entry;
        }

        // Normalize sequential order numbers (1, 2, 3...)
        foreach ($docs as $idx => &$docItem) {
            $docItem['order'] = $idx + 1;
        }
        unset($docItem);

        File::put($this->markdownFile($slug), $content);
        File::put($this->manifestFile, json_encode($docs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->rebuildAll();

        return $entry;
    }

    /**
     * Return the slug of the page immediately preceding $slug, or '__first__' if it is first.
     */
    public function previousSlugFor(string $slug): string
    {
        $cleanSlug = $this->sanitizeSlug($slug);
        $docs = $this->all();

        foreach ($docs as $idx => $doc) {
            if (($doc['slug'] ?? '') === $cleanSlug) {
                return $idx === 0 ? '__first__' : (string) ($docs[$idx - 1]['slug'] ?? '__first__');
            }
        }

        return '__first__';
    }

    /**
     * Cursor-paginate the file-based manifest without a database.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, per_page: int, prev_cursor: ?string, next_cursor: ?string}
     */
    public function paginateCursor(?string $cursor = null, int $perPage = 10): array
    {
        $all = $this->all();
        $total = count($all);
        $offset = 0;

        if ($cursor !== null && $cursor !== '') {
            $decoded = json_decode((string) base64_decode($cursor, true), true);
            if (is_array($decoded) && isset($decoded['offset'])) {
                $offset = max(0, min((int) $decoded['offset'], max(0, $total - 1)));
            }
        }

        $items = array_slice($all, $offset, $perPage);

        $prevCursor = $offset > 0
            ? base64_encode(json_encode(['offset' => max(0, $offset - $perPage)]))
            : null;

        $nextOffset = $offset + $perPage;
        $nextCursor = $nextOffset < $total
            ? base64_encode(json_encode(['offset' => $nextOffset]))
            : null;

        return [
            'items'       => $items,
            'total'       => $total,
            'per_page'    => $perPage,
            'prev_cursor' => $prevCursor,
            'next_cursor' => $nextCursor,
        ];
    }

    public function delete(string $slug): bool
    {
        return $this->deleteMany([$slug]) > 0;
    }

    /**
     * Delete multiple documentation pages by slug and rebuild remaining static HTML once.
     *
     * @param  array<int, string>  $slugs
     */
    public function deleteMany(array $slugs): int
    {
        $cleanSlugs = array_values(array_unique(array_filter(
            array_map(fn ($s) => $this->sanitizeSlug((string) $s), $slugs)
        )));

        if ($cleanSlugs === []) {
            return 0;
        }

        $lookup = array_flip($cleanSlugs);
        $before = $this->all();
        $after = [];
        $deletedCount = 0;

        foreach ($before as $item) {
            $itemSlug = $item['slug'] ?? '';
            if (isset($lookup[$itemSlug])) {
                File::delete($this->markdownFile($itemSlug));
                File::delete($this->htmlFile($itemSlug));
                $deletedCount++;
            } else {
                $after[] = $item;
            }
        }

        foreach ($after as $idx => &$docItem) {
            $docItem['order'] = $idx + 1;
        }
        unset($docItem);

        File::put($this->manifestFile, json_encode($after, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->rebuildAll();

        return $deletedCount;
    }

    public function getTheme(): array
    {
        $this->ensureDirectories();
        $defaults = $this->config['default_theme'] ?? [];
        $presets = $this->config['themes'] ?? [];

        $saved = [];
        if (File::exists($this->themeFile)) {
            $decoded = json_decode(File::get($this->themeFile), true);
            if (is_array($decoded)) {
                $saved = $decoded;
            }
        }

        $presetKey = $saved['preset'] ?? ($defaults['preset'] ?? 'primary');
        $presetValues = $presets[$presetKey] ?? [];

        return array_merge($defaults, $presetValues, $saved);
    }

    public function saveTheme(array $input): array
    {
        $this->ensureDirectories();
        $presets = $this->config['themes'] ?? [];
        $presetKey = $input['preset'] ?? 'primary';
        $presetValues = $presets[$presetKey] ?? [];

        $theme = [
            'preset'          => $presetKey,
            'brand_title'     => trim((string) ($input['brand_title'] ?? 'Project Documentation')) ?: 'Project Documentation',
            'logo_url'        => trim((string) ($input['logo_url'] ?? '')),
            'primary_color'   => trim((string) ($input['primary_color'] ?? ($presetValues['primary_color'] ?? '#214492'))),
            'secondary_color' => trim((string) ($input['secondary_color'] ?? ($presetValues['secondary_color'] ?? '#049304'))),
            'sidebar_bg'      => trim((string) ($input['sidebar_bg'] ?? ($presetValues['sidebar_bg'] ?? '#F0F9FA'))),
            'highlight_bg'    => $presetValues['highlight_bg'] ?? '#E0F3E8',
            'header_bg'       => $presetValues['header_bg'] ?? '#ffffff',
            'text_color'      => $presetValues['text_color'] ?? '#1e293b',
            'custom_css'      => (string) ($input['custom_css'] ?? ''),
        ];

        File::put($this->themeFile, json_encode($theme, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->rebuildAll();

        return $theme;
    }

    /**
     * Convert Markdown (including [youtube:ID] shortcodes) to HTML with heading #anchors.
     *
     * @return array{html: string, headings: array<int, array{level: int, id: string, text: string}>}
     */
    public function renderMarkdown(string $markdown): array
    {
        $rawHtml = Str::markdown($markdown);
        $withVideos = preg_replace(
            '/\[youtube:([A-Za-z0-9_-]{11})\]/',
            '<div class="docs-video-wrapper"><iframe src="https://www.youtube.com/embed/$1" title="YouTube video player" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>',
            $rawHtml
        ) ?? $rawHtml;

        return $this->extractHeadingsAndInjectIds($withVideos);
    }

    /**
     * Inject id="<slug>" attributes onto h2/h3 headings and return sub-topic anchor metadata.
     *
     * @return array{html: string, headings: array<int, array{level: int, id: string, text: string}>}
     */
    public function extractHeadingsAndInjectIds(string $html): array
    {
        $headings = [];
        $usedIds = [];

        $processed = preg_replace_callback('/<(h[23])([^>]*)>(.*?)<\/\1>/is', function (array $matches) use (&$headings, &$usedIds): string {
            $tag = strtolower($matches[1]);
            $attrs = $matches[2];
            $inner = $matches[3];
            $text = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8'));

            $baseId = Str::slug($text) ?: 'section';
            $id = $baseId;
            $suffix = 2;
            while (isset($usedIds[$id])) {
                $id = $baseId . '-' . $suffix++;
            }
            $usedIds[$id] = true;

            $headings[] = [
                'level' => $tag === 'h2' ? 2 : 3,
                'id'    => $id,
                'text'  => $text,
            ];

            if (preg_match('/\bid\s*=/i', $attrs)) {
                return "<{$tag}{$attrs}>{$inner}</{$tag}>";
            }

            return "<{$tag}{$attrs} id=\"{$id}\">{$inner} <a class=\"docs-anchor-link\" href=\"#{$id}\" aria-label=\"Link to {$text}\">#</a></{$tag}>";
        }, $html);

        return [
            'html'     => $processed ?? $html,
            'headings' => $headings,
        ];
    }

    public function rebuildAll(): int
    {
        $this->ensureDirectories();
        $docs = $this->all();
        $sidebar = $this->groupedSidebar();
        $theme = $this->getTheme();
        $count = 0;

        foreach ($docs as $index => $doc) {
            $slug = $doc['slug'] ?? '';
            if ($slug === '') {
                continue;
            }

            $mdFile = $this->markdownFile($slug);
            $markdown = File::exists($mdFile) ? File::get($mdFile) : '';
            $extracted = $this->renderMarkdown($markdown);

            $prevDoc = $index > 0 ? $docs[$index - 1] : null;
            $nextDoc = $index < (count($docs) - 1) ? $docs[$index + 1] : null;

            $updatedHuman = !empty($doc['updated_at'])
                ? Carbon::parse($doc['updated_at'])->diffForHumans()
                : null;

            $html = view('static-docs::viewer', [
                'doc'          => $doc,
                'bodyHtml'     => $extracted['html'],
                'subTopics'    => $extracted['headings'],
                'sidebar'      => $sidebar,
                'theme'        => $theme,
                'prevDoc'      => $prevDoc,
                'nextDoc'      => $nextDoc,
                'currentSlug'  => $slug,
                'updatedHuman' => $updatedHuman,
            ])->render();

            File::put($this->htmlFile($slug), $html);
            $count++;
        }

        return $count;
    }
}
