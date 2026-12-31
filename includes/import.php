<?php
// One-time import of the content that used to be written into the pages. Delete after the live import.
require_once __DIR__ . '/store.php';

function has_content(): bool {
    foreach (['galleries', 'films', 'home_photos', 'reviews'] as $table) {
        if (run_sql("SELECT COUNT(*) FROM $table")->fetchColumn() > 0) return true;
    }
    return false;
}

function run_import(): void {
    $work = require ROOT . '/website-data/work-data.php';
    $reviews = require ROOT . '/website-data/review-data.php';
    $seed = require __DIR__ . '/seed-data.php';

    transactional(function () use ($work, $reviews, $seed) {
        if (has_content()) throw new RuntimeException('The content has already been imported.');
        $filmIds = import_grid($seed['grid'], $work);
        import_featured($seed['featured'], $filmIds);
        import_hidden($work, $seed);
        foreach ($seed['slider'] as $i => $slide) import_slide($slide, $i + 1);
        foreach ($seed['home'] as $path) home_photo_add($path);
        foreach ($reviews as $review) {
            review_save(null, ['image_path' => $review['image'], 'is_visible' => false] + $review);
        }
    });
}

/** Returns the ids of the films added, keyed by video link. */
function import_grid(array $grid, array $work): array {
    $filmIds = [];
    foreach ($grid as $i => $item) {
        if ($item['type'] === 'gallery') {
            import_gallery($item['slug'], $item['title'], $work[$item['slug']]['images'], $item['cover'], $i + 1, true);
        } else {
            $filmIds[$item['video_url']] = insert_row('films', [
                'title' => $item['title'],
                'video_url' => $item['video_url'],
                'cover_path' => $item['cover'],
                'grid_position' => $i + 1,
            ]);
        }
    }
    return $filmIds;
}

function import_featured(array $featured, array $filmIds): void {
    foreach ($featured as $i => $film) {
        $values = ['clip_path' => $film['clip'], 'featured_position' => $i + 1];
        if (isset($filmIds[$film['video_url']])) {
            update_row('films', $filmIds[$film['video_url']], $values);
        } else {
            insert_row('films', $values + ['title' => 'Featured film ' . ($i + 1), 'video_url' => $film['video_url'], 'cover_path' => $film['cover']]);
        }
    }
}

/** Galleries that are not in the grid go after it: any left in work-data, then the hidden ones. */
function import_hidden(array $work, array $seed): void {
    $inGrid = array_column($seed['grid'], 'slug');
    foreach ($work as $slug => $project) {
        if (!in_array($slug, $inGrid, true)) {
            import_gallery($slug, $project['title'], $project['images'], null, next_grid_position(), true);
        }
    }
    foreach ($seed['hidden'] as $gallery) {
        import_gallery($gallery['slug'], $gallery['title'], $gallery['images'], null, next_grid_position(), false);
    }
}

/** The existing files are used as they are, so each photo's thumbnail is the photo itself. */
function import_gallery(string $slug, string $title, array $images, ?string $cover, int $position, bool $visible): void {
    $id = insert_row('galleries', ['slug' => $slug, 'title' => $title, 'grid_position' => $position, 'is_visible' => (int) $visible]);
    $coverId = null;
    foreach ($images as $path) {
        $photoId = photo_add($id, $path, $path);
        if ($path === $cover) $coverId = $photoId;
    }
    if ($cover !== null) {
        update_row('galleries', $id, $coverId ? ['cover_photo_id' => $coverId] : ['cover_path' => $cover]);
    }
}

/** A slide image is stored only when it differs from the cover, which the slider shows otherwise. */
function import_slide(array $slide, int $position): void {
    $gallery = run_sql(
        'SELECT g.id, COALESCE(p.path, g.cover_path) AS cover FROM galleries g LEFT JOIN photos p ON p.id = g.cover_photo_id WHERE g.slug = ?',
        [$slide['slug']]
    )->fetch();
    if (!$gallery) throw new RuntimeException("Slider gallery {$slide['slug']} was not imported");
    update_row('galleries', $gallery['id'], [
        'slider_position' => $position,
        'slider_image' => $slide['image'] === $gallery['cover'] ? null : $slide['image'],
    ]);
}
