<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $doc['title'] ?? 'Documentation' }} — {{ $theme['brand_title'] ?? 'Project Documentation' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css">
    <style>
        :root {
            --docs-primary: {{ $theme['primary_color'] ?? '#214492' }};
            --docs-secondary: {{ $theme['secondary_color'] ?? '#049304' }};
            --docs-sidebar-bg: {{ $theme['sidebar_bg'] ?? '#F0F9FA' }};
            --docs-highlight-bg: {{ $theme['highlight_bg'] ?? '#E0F3E8' }};
            --docs-text: {{ $theme['text_color'] ?? '#1e293b' }};
            --docs-radius: 14px;
        }
        html {
            scroll-behavior: smooth;
        }
        body {
            color: var(--docs-text);
            background-color: #ffffff;
            font-family: 'Axiforma', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 14px;
        }
        .docs-navbar {
            background: {{ $theme['header_bg'] ?? '#ffffff' }};
            border-bottom: 2px solid var(--docs-highlight-bg);
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 2px 10px rgba(33, 68, 146, 0.06);
        }
        .docs-brand-logo {
            height: 34px;
            width: auto;
            max-width: 140px;
            object-fit: contain;
        }
        .docs-sidebar {
            background-color: var(--docs-sidebar-bg);
            border-right: 1px solid #dbe7ec;
        }
        @media (min-width: 768px) {
            .docs-sidebar {
                position: sticky;
                top: 56px;
                height: calc(100vh - 56px);
                overflow-y: auto;
                scrollbar-width: thin;
            }
        }
        .docs-sidebar .section-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #5C739A;
            margin-top: 1.25rem;
            margin-bottom: 0.45rem;
            padding: 0 0.75rem;
        }
        .docs-sidebar .nav-link {
            color: #334155;
            font-size: 0.92rem;
            padding: 0.48rem 0.75rem;
            border-radius: 10px;
            margin-bottom: 3px;
            transition: all 0.15s ease;
        }
        .docs-sidebar .nav-link:hover {
            background-color: var(--docs-highlight-bg);
            color: var(--docs-primary);
        }
        .docs-sidebar .nav-link.active {
            background-color: var(--docs-primary);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(33, 68, 146, 0.2);
        }
        .docs-subtopics {
            margin: 0.25rem 0 0.5rem 0.85rem;
            padding-left: 0.75rem;
            border-left: 2px solid var(--docs-secondary);
        }
        .docs-subtopics a {
            display: block;
            font-size: 0.82rem;
            color: #5A5A72;
            text-decoration: none;
            padding: 0.22rem 0.4rem;
            border-radius: 6px;
        }
        .docs-subtopics a:hover {
            color: var(--docs-primary);
            background-color: rgba(33, 68, 146, 0.06);
        }
        .docs-subtopics a.subtopic-h3 {
            padding-left: 1rem;
            font-size: 0.78rem;
        }
        .docs-content {
            max-width: 880px;
            line-height: 1.75;
            background: #ffffff;
            border-radius: var(--docs-radius);
        }
        .docs-meta-strap {
            background-color: var(--docs-highlight-bg);
            color: var(--docs-primary);
            border-radius: 10px;
            padding: 0.5rem 0.9rem;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .docs-content h1, .docs-content h2, .docs-content h3 {
            font-weight: 700;
            margin-top: 1.75rem;
            margin-bottom: 0.75rem;
            color: var(--docs-primary);
            scroll-margin-top: 78px;
        }
        .docs-content h1 {
            font-size: 1.95rem;
            border-bottom: 2px solid var(--docs-highlight-bg);
            padding-bottom: 0.55rem;
            margin-top: 0;
        }
        .docs-content h2 {
            font-size: 1.4rem;
            border-bottom: 1px solid #eef2f6;
            padding-bottom: 0.35rem;
        }
        .docs-content h3 {
            font-size: 1.12rem;
            color: #1e293b;
        }
        .docs-anchor-link {
            opacity: 0;
            color: var(--docs-secondary);
            text-decoration: none;
            font-weight: 500;
            margin-left: 0.35rem;
            transition: opacity 0.15s ease;
        }
        .docs-content h2:hover .docs-anchor-link,
        .docs-content h3:hover .docs-anchor-link {
            opacity: 1;
        }
        .docs-content pre {
            background: #0f172a;
            color: #e2e8f0;
            padding: 1rem 1.25rem;
            border-radius: var(--docs-radius);
            overflow-x: auto;
        }
        .docs-content code {
            background: var(--docs-sidebar-bg);
            color: var(--docs-primary);
            padding: 0.15rem 0.4rem;
            border-radius: 6px;
            font-size: 0.88em;
        }
        .docs-content pre code {
            background: transparent;
            color: inherit;
            padding: 0;
        }
        .docs-content blockquote {
            border-left: 4px solid var(--docs-secondary);
            background: var(--docs-sidebar-bg);
            padding: 0.85rem 1.1rem;
            border-radius: 0 var(--docs-radius) var(--docs-radius) 0;
            color: #334155;
        }
        .docs-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
            border-radius: 10px;
            overflow: hidden;
        }
        .docs-content table th, .docs-content table td {
            border: 1px solid #dbe7ec;
            padding: 0.6rem 0.85rem;
        }
        .docs-content table th {
            background: var(--docs-sidebar-bg);
            color: var(--docs-primary);
            font-weight: 700;
        }
        .docs-content img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            border: 1px solid #dbe7ec;
            box-shadow: 0 4px 14px rgba(33, 68, 146, 0.08);
            margin: 1rem 0;
            display: block;
        }
        .docs-video-wrapper {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
            margin: 1.25rem 0;
            border: 1px solid #dbe7ec;
            box-shadow: 0 4px 14px rgba(33, 68, 146, 0.1);
            background: #0f172a;
        }
        .docs-video-wrapper iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        {!! $theme['custom_css'] ?? '' !!}
    </style>
</head>
<body>
    @php
        $logoUrl = trim((string) ($theme['logo_url'] ?? ''));
        $resolvedLogo = $logoUrl !== ''
            ? (str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, 'https://') || str_starts_with($logoUrl, '/') ? $logoUrl : asset($logoUrl))
            : '';
    @endphp

    <header class="docs-navbar py-2 px-3 px-lg-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('static-docs.index') }}" class="text-decoration-none d-flex align-items-center gap-2 fw-bold fs-5" style="color: var(--docs-primary);">
                @if ($resolvedLogo !== '')
                    <img src="{{ $resolvedLogo }}" alt="{{ $theme['brand_title'] ?? 'Logo' }}" class="docs-brand-logo">
                @else
                    <i class="fa fa-book-open"></i>
                @endif
                <span>{{ $theme['brand_title'] ?? 'Project Documentation' }}</span>
            </a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <input type="search" id="docs-sidebar-search" class="form-control form-control-sm d-none d-md-block"
                   placeholder="Filter docs..." style="width: 210px; border-radius: 10px;">
            <a href="{{ url(config('static-docs.back_url', '/')) }}" class="btn btn-sm btn-outline-secondary fw-semibold" style="border-radius: 10px;">
                <i class="fa fa-arrow-left me-1"></i> {{ config('static-docs.back_label', 'Back to App') }}
            </a>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <aside class="col-md-3 col-lg-2 docs-sidebar py-3 px-2">
                @foreach ($sidebar as $section => $items)
                    <div class="docs-section-group">
                        <div class="section-title">{{ $section }}</div>
                        <nav class="nav flex-column">
                            @foreach ($items as $item)
                                @php $isCurrent = ($currentSlug ?? '') === $item['slug']; @endphp
                                <a href="{{ route('static-docs.show', $item['slug']) }}"
                                   class="nav-link docs-nav-item {{ $isCurrent ? 'active' : '' }}"
                                   data-title="{{ strtolower($item['title']) }}">
                                    <i class="fa {{ $item['icon'] ?? 'fa-file-lines' }} me-2"></i>{{ $item['title'] }}
                                </a>
                                @if ($isCurrent && !empty($subTopics))
                                    <div class="docs-subtopics">
                                        @foreach ($subTopics as $topic)
                                            <a href="#{{ $topic['id'] }}"
                                               class="{{ ($topic['level'] ?? 2) === 3 ? 'subtopic-h3' : '' }}">
                                                # {{ $topic['text'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </nav>
                    </div>
                @endforeach
            </aside>

            <main class="col-md-9 col-lg-10 py-4 px-4 px-lg-5">
                <article class="docs-content">
                    <div class="docs-meta-strap mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span><i class="fa {{ $doc['icon'] ?? 'fa-folder-open' }} me-1"></i> {{ $doc['section'] ?? 'General' }}</span>
                        @if (!empty($updatedHuman))
                            <span title="{{ $doc['updated_at'] ?? '' }}">
                                <i class="fa fa-clock me-1"></i> Updated {{ $updatedHuman }}
                            </span>
                        @endif
                    </div>

                    {!! $bodyHtml !!}

                    <hr class="my-5">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            @if ($prevDoc)
                                <a href="{{ route('static-docs.show', $prevDoc['slug']) }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 10px;">
                                    <i class="fa fa-arrow-left me-1"></i> {{ $prevDoc['title'] }}
                                </a>
                            @endif
                        </div>
                        <div>
                            @if ($nextDoc)
                                <a href="{{ route('static-docs.show', $nextDoc['slug']) }}" class="btn btn-sm text-white" style="background-color: var(--docs-primary); border-radius: 10px;">
                                    {{ $nextDoc['title'] }} <i class="fa fa-arrow-right ms-1"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            </main>
        </div>
    </div>

    <script>
        document.getElementById('docs-sidebar-search')?.addEventListener('input', function (e) {
            var q = e.target.value.trim().toLowerCase();
            document.querySelectorAll('.docs-nav-item').forEach(function (el) {
                var match = !q || (el.dataset.title || '').includes(q);
                el.style.display = match ? '' : 'none';
            });
        });
    </script>
</body>
</html>
