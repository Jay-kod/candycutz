<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use Illuminate\Support\Str;

class DocumentationCatalogService
{
    /**
     * Strict allowlist of curated technical documentation files.
     *
     * @var array<string, array{
     *     title: string,
     *     category: string,
     *     summary: string,
     *     repo_path: string,
     *     bundle_file: string
     * }>
     */
    private const CATALOG = [
        'readme' => [
            'title' => 'Platform Overview (README)',
            'category' => 'Overview',
            'summary' => 'System topology, live service endpoints, role matrix, local quickstart, and verified quality gates.',
            'repo_path' => 'README.md',
            'bundle_file' => 'README.md',
        ],
        'project-context' => [
            'title' => 'Live Project Context',
            'category' => 'Overview',
            'summary' => 'Keffi branch coordinates, operating hours, home-service zones, live Railway IDs, and verified counts.',
            'repo_path' => 'PROJECT_CONTEXT.md',
            'bundle_file' => 'PROJECT_CONTEXT.md',
        ],
        'changelog' => [
            'title' => 'Release & Phase Changelog',
            'category' => 'Overview',
            'summary' => 'Chronological delivery log across Phases 0 through 10 and operational hardening milestones.',
            'repo_path' => 'docs/CHANGELOG.md',
            'bundle_file' => 'CHANGELOG.md',
        ],
        'architecture' => [
            'title' => 'Authoritative Architecture',
            'category' => 'Architecture',
            'summary' => 'Single-backend, single-database charter, domain boundaries, API mount rule, and Definition of Done.',
            'repo_path' => 'ARCHITECTURE.md',
            'bundle_file' => 'ARCHITECTURE.md',
        ],
        'system-documentation' => [
            'title' => 'Complete System Manual',
            'category' => 'Architecture',
            'summary' => 'End-to-end engineering guide covering booking locking, barber portal, walk-in desk, payments, and Railway monitor.',
            'repo_path' => 'docs/SYSTEM-DOCUMENTATION.md',
            'bundle_file' => 'SYSTEM-DOCUMENTATION.md',
        ],
        'database' => [
            'title' => 'Database Schema & Integrity',
            'category' => 'Architecture',
            'summary' => 'Domain entity groups, AES-256-GCM encrypted columns, blind indexes, composite indexes, and snapshot commands.',
            'repo_path' => 'docs/DATABASE.md',
            'bundle_file' => 'DATABASE.md',
        ],
        'environments' => [
            'title' => 'Environments & Configuration',
            'category' => 'Operations',
            'summary' => 'Exhaustive environment variable reference plus Google OAuth, Paystack, Brevo, and Railway setup checklists.',
            'repo_path' => 'docs/ENVIRONMENTS.md',
            'bundle_file' => 'ENVIRONMENTS.md',
        ],
        'deployment-and-migration' => [
            'title' => 'Deployment & Zero-Loss Migration',
            'category' => 'Operations',
            'summary' => 'Railway deploy commands, FrankenPHP boot sequence, Docker Compose, and full zero-loss host migration runbook.',
            'repo_path' => 'docs/DEPLOYMENT-AND-MIGRATION.md',
            'bundle_file' => 'DEPLOYMENT-AND-MIGRATION.md',
        ],
        'security' => [
            'title' => 'Security & Compliance Manual',
            'category' => 'Security & Access',
            'summary' => 'Seven-layer defense model, 2FA Step-Up enforcement, field encryption, signed private receipts, and audit hash chain.',
            'repo_path' => 'docs/SECURITY.md',
            'bundle_file' => 'SECURITY.md',
        ],
        'role-permissions' => [
            'title' => 'Role & Permissions Matrix',
            'category' => 'Security & Access',
            'summary' => 'RBAC authorization boundaries across Public, Customer, Barber, Admin, and Super Admin portals.',
            'repo_path' => 'docs/ROLE-PERMISSIONS.md',
            'bundle_file' => 'ROLE-PERMISSIONS.md',
        ],
        'route-inventory' => [
            'title' => 'API Route Inventory',
            'category' => 'API & Contracts',
            'summary' => 'Curated endpoint catalog partitioned by versioned API module and authentication middleware.',
            'repo_path' => 'docs/ROUTE-INVENTORY.md',
            'bundle_file' => 'ROUTE-INVENTORY.md',
        ],
        'api-reference' => [
            'title' => 'Generated API Reference',
            'category' => 'API & Contracts',
            'summary' => 'Auto-generated Markdown reference synchronized with the OpenAPI 3.0.3 schema specification.',
            'repo_path' => 'docs/API.md',
            'bundle_file' => 'API.md',
        ],
        'design-system' => [
            'title' => 'UI Design System Contract',
            'category' => 'Engineering',
            'summary' => 'Color tokens, typography, mobile breakpoints, and dark/light theme parity rules.',
            'repo_path' => 'docs/DESIGN-SYSTEM.md',
            'bundle_file' => 'DESIGN-SYSTEM.md',
        ],
        'development' => [
            'title' => 'Developer Workflow & Standards',
            'category' => 'Engineering',
            'summary' => 'Windows PHP 8.5 toolchain usage, verification suites, OpenAPI regeneration, and Vite build cleanup.',
            'repo_path' => 'docs/DEVELOPMENT.md',
            'bundle_file' => 'DEVELOPMENT.md',
        ],
    ];

    /**
     * List curated documentation entries with optional search filtering.
     *
     * @return array<string, mixed>
     */
    public function listDocuments(?string $search = null): array
    {
        $query = $search !== null ? mb_strtolower(trim($search)) : '';
        $documents = [];
        $categories = [];

        foreach (self::CATALOG as $slug => $meta) {
            if (! in_array($meta['category'], $categories, true)) {
                $categories[] = $meta['category'];
            }

            $path = $this->resolveReadablePath($meta);
            $content = $path !== null ? (string) file_get_contents($path) : '';
            $excerpt = null;

            if ($query !== '') {
                $haystack = mb_strtolower($meta['title'].' '.$meta['category'].' '.$meta['summary'].' '.$content);
                if (! str_contains($haystack, $query)) {
                    continue;
                }
                $excerpt = $this->extractSearchExcerpt($content, $query);
            }

            $sizeBytes = $path !== null ? (int) (filesize($path) ?: strlen($content)) : 0;
            $updatedAt = $path !== null && filemtime($path) !== false
                ? gmdate('c', (int) filemtime($path))
                : null;

            $documents[] = [
                'slug' => $slug,
                'title' => $meta['title'],
                'category' => $meta['category'],
                'summary' => $meta['summary'],
                'source_path' => $meta['repo_path'],
                'size_bytes' => $sizeBytes,
                'reading_time_minutes' => $content !== '' ? $this->estimateReadingMinutes($content) : 1,
                'updated_at' => $updatedAt,
                'available' => $path !== null,
                'excerpt' => $excerpt,
            ];
        }

        return [
            'documents' => $documents,
            'categories' => $categories,
            'total' => count($documents),
            'catalog_total' => count(self::CATALOG),
            'openapi_available' => $this->resolveOpenApiPath() !== null,
        ];
    }

    /**
     * Retrieve full markdown, sanitized HTML, and heading index for an allowlisted document.
     *
     * @return array<string, mixed>|null
     */
    public function getDocument(string $slug): ?array
    {
        if (! isset(self::CATALOG[$slug])) {
            return null;
        }

        $meta = self::CATALOG[$slug];
        $path = $this->resolveReadablePath($meta);

        if ($path === null) {
            return null;
        }

        $markdown = (string) file_get_contents($path);
        $headings = $this->extractHeadings($markdown);
        $renderedHtml = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $html = $this->enhanceRenderedHtml($renderedHtml, $headings);

        return [
            'slug' => $slug,
            'title' => $meta['title'],
            'category' => $meta['category'],
            'summary' => $meta['summary'],
            'source_path' => $meta['repo_path'],
            'size_bytes' => (int) (filesize($path) ?: strlen($markdown)),
            'reading_time_minutes' => $this->estimateReadingMinutes($markdown),
            'updated_at' => filemtime($path) !== false ? gmdate('c', (int) filemtime($path)) : null,
            'markdown' => $markdown,
            'html' => $html,
            'headings' => $headings,
            'slug_map' => $this->buildSlugMap(),
        ];
    }

    /**
     * Load the OpenAPI 3.0.3 JSON specification for authenticated Super Admins only.
     *
     * @return array<string, mixed>|null
     */
    public function getOpenApiSpec(): ?array
    {
        $path = $this->resolveOpenApiPath();

        if ($path === null) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Mirror curated documentation & OpenAPI files into resources/docs/ for container builds.
     *
     * @return array{synced: list<string>, missing: list<string>}
     */
    public function syncBundleToResources(): array
    {
        $targetDir = resource_path('docs');
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $synced = [];
        $missing = [];

        foreach (self::CATALOG as $meta) {
            $repoSource = base_path('../'.$meta['repo_path']);
            $apiFallback = $meta['repo_path'] === 'docs/API.md' ? base_path('docs/API.md') : null;
            $source = is_file($repoSource) ? $repoSource : ($apiFallback !== null && is_file($apiFallback) ? $apiFallback : null);

            if ($source === null) {
                $missing[] = $meta['repo_path'];

                continue;
            }

            copy($source, $targetDir.DIRECTORY_SEPARATOR.$meta['bundle_file']);
            $synced[] = $meta['bundle_file'];
        }

        $openApiCandidates = [
            base_path('docs/openapi.json'),
            base_path('../docs/openapi.json'),
        ];

        $openApiCopied = false;
        foreach ($openApiCandidates as $candidate) {
            if (is_file($candidate)) {
                copy($candidate, $targetDir.DIRECTORY_SEPARATOR.'openapi.json');
                $synced[] = 'openapi.json';
                $openApiCopied = true;
                break;
            }
        }

        if (! $openApiCopied) {
            $missing[] = 'docs/openapi.json';
        }

        return [
            'synced' => $synced,
            'missing' => $missing,
        ];
    }

    /**
     * @param  array{title: string, category: string, summary: string, repo_path: string, bundle_file: string}  $meta
     */
    private function resolveReadablePath(array $meta): ?string
    {
        $monorepoPath = base_path('../'.$meta['repo_path']);
        if (is_file($monorepoPath)) {
            return $monorepoPath;
        }

        $bundlePath = resource_path('docs/'.$meta['bundle_file']);
        if (is_file($bundlePath)) {
            return $bundlePath;
        }

        if ($meta['repo_path'] === 'docs/API.md') {
            $apiDocPath = base_path('docs/API.md');
            if (is_file($apiDocPath)) {
                return $apiDocPath;
            }
        }

        return null;
    }

    private function resolveOpenApiPath(): ?string
    {
        foreach ([
            resource_path('docs/openapi.json'),
            base_path('docs/openapi.json'),
            base_path('../docs/openapi.json'),
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function estimateReadingMinutes(string $markdown): int
    {
        $words = str_word_count(strip_tags($markdown));

        return max(1, (int) ceil($words / 220));
    }

    private function extractSearchExcerpt(string $content, string $query): ?string
    {
        if ($content === '' || $query === '') {
            return null;
        }

        $pos = mb_stripos($content, $query);
        if ($pos === false) {
            return null;
        }

        $start = max(0, $pos - 48);
        $snippet = mb_substr($content, $start, 140);
        $clean = trim((string) preg_replace('/\s+/', ' ', str_replace(['#', '`', '*', '|'], '', $snippet)));

        return ($start > 0 ? '...' : '').$clean.(mb_strlen($content) > $start + 140 ? '...' : '');
    }

    /**
     * Extract level 1-3 headings outside fenced code blocks for Table of Contents links.
     *
     * @return list<array{level: int, text: string, id: string}>
     */
    private function extractHeadings(string $markdown): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $markdown) ?: [];
        $headings = [];
        $seenIds = [];
        $inFence = false;

        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '```') || str_starts_with($trimmed, '~~~')) {
                $inFence = ! $inFence;

                continue;
            }

            if ($inFence) {
                continue;
            }

            if (preg_match('/^(#{1,3})\s+(.+?)\s*#*$/', $trimmed, $matches) === 1) {
                $level = strlen($matches[1]);
                $rawText = strip_tags(preg_replace('/`([^`]*)`/', '$1', $matches[2]) ?? $matches[2]);
                $text = trim($rawText);
                if ($text === '') {
                    continue;
                }

                $baseId = Str::slug($text) ?: 'section';
                $id = $baseId;
                $counter = 2;
                while (isset($seenIds[$id])) {
                    $id = $baseId.'-'.$counter;
                    $counter++;
                }
                $seenIds[$id] = true;

                $headings[] = [
                    'level' => $level,
                    'text' => $text,
                    'id' => $id,
                ];
            }
        }

        return $headings;
    }

    /**
     * @param  list<array{level: int, text: string, id: string}>  $headings
     */
    private function enhanceRenderedHtml(string $html, array $headings): string
    {
        $headingIndex = 0;
        $withHeadingIds = preg_replace_callback('/<(h[1-3])>(.*?)<\/\1>/is', function (array $matches) use (&$headingIndex, $headings): string {
            $tag = $matches[1];
            $inner = $matches[2];
            $id = $headings[$headingIndex]['id'] ?? (Str::slug(strip_tags($inner)) ?: 'section-'.$headingIndex);
            $headingIndex++;

            return "<{$tag} id=\"{$id}\">{$inner}</{$tag}>";
        }, $html) ?? $html;

        return preg_replace(
            '/<table(\s[^>]*)?>/i',
            '<div class="doc-table-wrap overflow-x-auto"><table$1>',
            str_replace('</table>', '</table></div>', $withHeadingIds)
        ) ?? $withHeadingIds;
    }

    /**
     * @return array<string, string>
     */
    private function buildSlugMap(): array
    {
        $map = [];

        foreach (self::CATALOG as $slug => $meta) {
            $map[$meta['repo_path']] = $slug;
            $map['./'.$meta['repo_path']] = $slug;
            $map['../'.$meta['repo_path']] = $slug;
            $map[$meta['bundle_file']] = $slug;
            $map['./'.$meta['bundle_file']] = $slug;
            $map['../'.$meta['bundle_file']] = $slug;
            $map[$slug] = $slug;
        }

        return $map;
    }
}
