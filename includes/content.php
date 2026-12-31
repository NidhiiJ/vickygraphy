<?php
// Public reads. A database problem is logged and leaves the section empty, so pages still load.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/video.php';

/** True once any read in this request has failed, so "nothing there" can be told apart from "cannot look". */
function read_failed(?bool $set = null): bool {
    static $failed = false;
    if ($set !== null) $failed = $set;
    return $failed;
}

function read_rows(string $sql, array $params = []): array {
    try {
        $query = db()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    } catch (PDOException $ex) {
        error_log('Content read failed: ' . $ex->getMessage());
        read_failed(true);
        return [];
    }
}

/**
 * Visible galleries that have photos, with `image` (cover for grids) and `large` (cover for the slider).
 * A cover is the chosen photo, else cover_path (imported), else the first photo.
 */
function shown_galleries(string $where, string $order): array {
    return read_rows(
        "SELECT g.title, g.slug, g.grid_position,
                COALESCE(c.thumb_path, g.cover_path, f.thumb_path) AS image,
                COALESCE(g.slider_image, c.path, g.cover_path, f.path) AS large
         FROM galleries g
         JOIN photos f ON f.id = (SELECT id FROM photos WHERE gallery_id = g.id ORDER BY position, id LIMIT 1)
         LEFT JOIN photos c ON c.id = g.cover_photo_id AND c.gallery_id = g.id
         WHERE g.is_visible = 1 AND $where
         ORDER BY $order"
    );
}

function work_grid(): array {
    $items = [];
    foreach (shown_galleries('1', 'g.grid_position, g.id') as $g) {
        $items[] = [$g['grid_position'], ['type' => 'gallery', 'title' => $g['title'], 'slug' => $g['slug'], 'image' => $g['image']]];
    }
    foreach (read_rows('SELECT title, video_url, cover_path, grid_position FROM films WHERE is_visible = 1 AND grid_position IS NOT NULL ORDER BY grid_position, id') as $f) {
        $url = video_embed_url($f['video_url']);
        if ($url) $items[] = [$f['grid_position'], ['type' => 'film', 'title' => $f['title'], 'video_url' => $url, 'image' => $f['cover_path']]];
    }
    usort($items, fn($a, $b) => $a[0] <=> $b[0]);
    return array_column($items, 1);
}

function featured_films(): array {
    $films = [];
    foreach (read_rows('SELECT title, video_url, cover_path, clip_path FROM films WHERE is_visible = 1 AND featured_position IS NOT NULL ORDER BY featured_position, id') as $f) {
        $url = video_embed_url($f['video_url']);
        if ($url) $films[] = ['title' => $f['title'], 'video_url' => $url, 'cover' => $f['cover_path'], 'clip' => $f['clip_path']];
    }
    return $films;
}

function home_slider(): array {
    return array_map(
        fn($g) => ['title' => $g['title'], 'slug' => $g['slug'], 'image' => $g['large']],
        shown_galleries('g.slider_position IS NOT NULL', 'g.slider_position, g.id')
    );
}

function home_photos(): array {
    return array_column(read_rows('SELECT path FROM home_photos ORDER BY position, id'), 'path');
}

function visible_reviews(): array {
    return array_map(
        fn($r) => ['couple' => $r['couple'], 'location' => $r['location'], 'rating' => (int) $r['rating'], 'message' => $r['message'], 'image' => $r['image_path']],
        read_rows('SELECT couple, location, rating, message, image_path FROM reviews WHERE is_visible = 1 ORDER BY position, id')
    );
}

function public_gallery(string $slug): ?array {
    $rows = read_rows(
        'SELECT g.title, g.slug, p.path, p.thumb_path FROM galleries g JOIN photos p ON p.gallery_id = g.id
         WHERE g.slug = ? AND g.is_visible = 1 ORDER BY p.position, p.id',
        [$slug]
    );
    if (!$rows) return null;
    return [
        'title' => $rows[0]['title'],
        'slug' => $rows[0]['slug'],
        'images' => array_map(fn($r) => ['full' => $r['path'], 'thumb' => $r['thumb_path']], $rows),
    ];
}
