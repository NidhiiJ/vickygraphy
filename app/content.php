<?php

/*
 * What the public pages show. Reads the database once admin setup has run;
 * before that, the original content in website-data/.
 */

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** The original content, in the same shape as the database rows. */
function vg_seed(): array
{
    static $seed = null;
    if ($seed !== null) {
        return $seed;
    }
    $galleries = require BASE_PATH . '/website-data/work-data.php';
    $layout = require BASE_PATH . '/website-data/work-layout.php';
    $home = array_keys($layout['home']);
    $featured = array_keys($layout['featured']);

    $seed = ['projects' => [], 'films' => []];
    foreach ($layout['grid'] as $position => $tile) {
        if (isset($tile['project'])) {
            $slug = $tile['project'];
            $seed['projects'][$slug] = [
                'slug' => $slug,
                'title' => $tile['title'],
                'cover_path' => $tile['image'],
                'home_path' => $layout['home'][$slug] ?? null,
                'grid_position' => $position,
                'on_home' => (int) isset($layout['home'][$slug]),
                'home_position' => (int) array_search($slug, $home, true),
                'photos' => $galleries[$slug]['images'],
            ];
        } else {
            $url = $tile['film'];
            $seed['films'][] = [
                'title' => $tile['title'],
                'embed_url' => $url,
                'poster_path' => $tile['image'],
                'preview_path' => $layout['featured'][$url] ?? null,
                'grid_position' => $position,
                'is_featured' => (int) isset($layout['featured'][$url]),
                'featured_position' => (int) array_search($url, $featured, true),
            ];
        }
    }
    return $seed;
}

/**
 * Run $fromDb if the database is set up, $fromSeed if it isn't yet. If the
 * database is set up but failing, return null rather than the original content,
 * which could bring back pictures that were since hidden or deleted.
 */
function vg_read(callable $fromDb, callable $fromSeed): ?array
{
    if (!vg_config()) {
        return $fromSeed();
    }
    try {
        return vg_installed() ? $fromDb() : $fromSeed();
    } catch (Throwable $e) {
        error_log('Vickygraphy content: ' . $e->getMessage());
        return null;
    }
}

function vg_sorted(array $rows, string $key): array
{
    usort($rows, fn($a, $b) => $a[$key] <=> $b[$key]);
    return $rows;
}

const VG_FIRST_PHOTO = '(SELECT path FROM project_photos WHERE project_id = projects.id ORDER BY position, id LIMIT 1)';

/** Tiles of the Work page gallery: projects and films in one shared order. */
function vg_work_grid(): array
{
    return vg_read(
        function () {
            $projects = vg_query('SELECT slug, title, grid_position, COALESCE(cover_path, ' . VG_FIRST_PHOTO . ') AS image
                FROM projects WHERE is_visible = 1 HAVING image IS NOT NULL ORDER BY grid_position, id')->fetchAll();
            $films = vg_query('SELECT embed_url, grid_position, poster_path AS image
                FROM films WHERE is_visible = 1 ORDER BY grid_position, id')->fetchAll();
            return vg_sorted(array_merge($projects, $films), 'grid_position');
        },
        function () {
            $seed = vg_seed();
            $tiles = array_merge(
                array_map(fn($p) => $p + ['image' => $p['cover_path']], array_values($seed['projects'])),
                array_map(fn($f) => $f + ['image' => $f['poster_path']], $seed['films'])
            );
            return vg_sorted($tiles, 'grid_position');
        }
    ) ?? [];
}

/** The large "Featured Films" on the Work page. */
function vg_featured_films(): array
{
    return vg_read(
        fn() => vg_query('SELECT * FROM films WHERE is_visible = 1 AND is_featured = 1
            ORDER BY featured_position, id')->fetchAll(),
        fn() => vg_sorted(array_filter(vg_seed()['films'], fn($f) => $f['is_featured']), 'featured_position')
    ) ?? [];
}

/** Projects in the homepage work preview. */
function vg_home_projects(): array
{
    return vg_read(
        fn() => vg_query('SELECT slug, title, COALESCE(home_path, cover_path, ' . VG_FIRST_PHOTO . ') AS image
            FROM projects WHERE is_visible = 1 AND on_home = 1 HAVING image IS NOT NULL
            ORDER BY home_position, id')->fetchAll(),
        fn() => vg_sorted(array_map(
            fn($p) => $p + ['image' => $p['home_path']],
            array_filter(vg_seed()['projects'], fn($p) => $p['on_home'])
        ), 'home_position')
    ) ?? [];
}

/**
 * One visible project with its photos: [] if there is no such project, null if
 * the database is failing.
 */
function vg_project(string $slug): ?array
{
    return vg_read(
        function () use ($slug) {
            $project = vg_query('SELECT id, slug, title FROM projects WHERE slug = ? AND is_visible = 1', [$slug])->fetch();
            if (!$project) {
                return [];
            }
            $project['photos'] = vg_query('SELECT path FROM project_photos WHERE project_id = ? ORDER BY position, id', [$project['id']])
                ->fetchAll(PDO::FETCH_COLUMN);
            return $project;
        },
        fn() => vg_seed()['projects'][$slug] ?? []
    );
}
