<?php

return [
    // Docs viewer route prefix (e.g. 'docs' or 'cms/docs')
    'route_prefix' => 'docs',

    // Docs CRUD manager route prefix
    'admin_route_prefix' => 'docs-manager',

    // Set ['web'] for public docs, or ['web', 'auth', ...] to guard docs behind authentication
    'viewer_middleware' => ['web'],

    // Middleware protecting the Docs CRUD & Theme Manager (e.g. ['web', 'auth', 'role:1'])
    'admin_middleware' => ['web', 'auth'],

    // Optional host Blade layout/section for admin CRUD; leave null to use the package's standalone layout
    'admin_layout' => null,
    'admin_section' => 'content',

    // Back button target shown in the docs navbar
    'back_url' => '/',
    'back_label' => 'Back to App',

    // Where manifest.json, markdown/*.md, html/*.html, and theme.json live
    'storage_path' => storage_path('app/docs'),

    // Built-in theme presets
    'themes' => [
        'primary' => [
            'label' => 'Primary Royal Blue',
            'primary_color' => '#214492',
            'secondary_color' => '#049304',
            'sidebar_bg' => '#F0F9FA',
            'highlight_bg' => '#E0F3E8',
            'header_bg' => '#ffffff',
            'text_color' => '#1e293b',
        ],
        'emerald' => [
            'label' => 'Emerald Docs',
            'primary_color' => '#049304',
            'secondary_color' => '#214492',
            'sidebar_bg' => '#f0fdf4',
            'highlight_bg' => '#dcfce7',
            'header_bg' => '#ffffff',
            'text_color' => '#1e293b',
        ],
        'slate' => [
            'label' => 'Minimal Slate',
            'primary_color' => '#334155',
            'secondary_color' => '#0f172a',
            'sidebar_bg' => '#f1f5f9',
            'highlight_bg' => '#e2e8f0',
            'header_bg' => '#ffffff',
            'text_color' => '#0f172a',
        ],
        'midnight' => [
            'label' => 'Midnight Indigo',
            'primary_color' => '#4f46e5',
            'secondary_color' => '#06b6d4',
            'sidebar_bg' => '#eef2ff',
            'highlight_bg' => '#e0e7ff',
            'header_bg' => '#ffffff',
            'text_color' => '#1e1b4b',
        ],
    ],

    'default_theme' => [
        'preset' => 'primary',
        'brand_title' => 'Project Documentation',
        'logo_url' => '',
        'primary_color' => '#214492',
        'secondary_color' => '#049304',
        'sidebar_bg' => '#F0F9FA',
        'highlight_bg' => '#E0F3E8',
        'custom_css' => '',
    ],
];
