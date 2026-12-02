<?php

namespace YanikKumar\StaticDocs\Console\Commands;

use Illuminate\Console\Command;
use YanikKumar\StaticDocs\Services\DocsManager;

class SeedDummyDocsCommand extends Command
{
    protected $signature = 'static-docs:seed {--fresh : Clear existing docs before seeding dummy pages}';

    protected $description = 'Seed sample static documentation pages to test yanikkumar/laravel-static-docs';

    public function handle(DocsManager $docs): int
    {
        if ($this->option('fresh')) {
            $existing = array_column($docs->all(), 'slug');
            if ($existing !== []) {
                $docs->deleteMany($existing);
            }
        }

        $samples = [
            [
                'slug'    => 'introduction',
                'title'   => 'Introduction',
                'section' => 'Getting Started',
                'icon'    => 'fa-rocket',
                'content' => "# Welcome to Project Documentation\n\nThis documentation is powered by **yanikkumar/laravel-static-docs** — a zero-database Markdown to static HTML generator.\n\n## Key Features\n- **Fast Static HTML**: Pages are compiled once and served directly.\n- **#Anchor Sub-Topics**: Every `##` and `###` heading appears automatically in the sidebar.\n- **Custom Themes & Logo**: Configure colors, presets, and your project logo.\n\n## Quick Start\n1. Open the **Docs Manager**.\n2. Create or edit a Markdown page.\n3. Share the generated URL or embed `<x-static-docs-help-button slug=\"introduction\" />`.\n",
            ],
            [
                'slug'    => 'installation-guide',
                'title'   => 'Installation & Guards',
                'section' => 'Getting Started',
                'icon'    => 'fa-shield-halved',
                'content' => "# Installation & Route Guards\n\n## Public vs Protected Docs\nYou can run this package either publicly or behind authentication middleware.\n\n### Public Mode\n```php\n'viewer_middleware' => ['web'],\n```\n\n### Protected Mode\n```php\n'viewer_middleware' => ['web', 'auth'],\n```\n",
            ],
            [
                'slug'    => 'advertisements',
                'title'   => 'Advertisements Guide',
                'section' => 'Application Modules',
                'icon'    => 'fa-briefcase',
                'content' => "# Managing Advertisements\n\n## About This Page\nUse the Advertisements module to publish and manage internship/job vacancies.\n\n## Creating an Advertisement\n1. Click **Post Advertisement**.\n2. Select the Organisation, Centre, and Technology.\n3. Set the status to **Active** to publish.\n\n### Status & Visibility\n> Inactive advertisements remain hidden from the public portal until activated.\n",
            ],
            [
                'slug'    => 'user-management',
                'title'   => 'User & Role Management',
                'section' => 'Application Modules',
                'icon'    => 'fa-users',
                'content' => "# User & Role Management\n\n## Roles Overview\nAssign users to their respective Organisation and Centre with appropriate role permissions.\n\n## Profile & Sync\nUsers can update their 1:1 cropped profile picture in Account Settings.\n",
            ],
            [
                'slug'    => 'theming-guide',
                'title'   => 'Theming & Logo',
                'section' => 'Customization',
                'icon'    => 'fa-palette',
                'content' => "# Customizing Theme & Logo\n\n## Uploading a Logo\nUpload your brand logo in the **Docs Theme & Project Logo** panel or specify an asset path.\n\n## Custom CSS\nAdd optional CSS overrides in the Custom CSS field and click **Save Theme & Rebuild HTML**.\n",
            ],
        ];

        foreach ($samples as $sample) {
            $docs->save($sample);
        }

        $this->info('Seeded ' . count($samples) . ' dummy documentation page(s) and compiled static HTML.');

        return self::SUCCESS;
    }
}
