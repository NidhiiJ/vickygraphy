<?php
// Admin writes. Positions start at 1 and new items go to the end of their list.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/video.php';

function run_sql(string $sql, array $params = []): PDOStatement {
    $query = db()->prepare($sql);
    $query->execute($params);
    return $query;
}

/** Runs $fn in a transaction, or inside the one already open. */
function transactional(callable $fn): mixed {
    if (db()->inTransaction()) return $fn();
    db()->beginTransaction();
    try {
        $result = $fn();
        db()->commit();
        return $result;
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
}

function next_position(string $table, string $column, string $where = '1', array $params = []): int {
    return 1 + (int) run_sql("SELECT MAX($column) FROM $table WHERE $where", $params)->fetchColumn();
}

/** Galleries and films share the Work grid numbering. */
function next_grid_position(): int {
    return max(next_position('galleries', 'grid_position'), next_position('films', 'grid_position'));
}

function insert_row(string $table, array $values): int {
    $columns = implode(', ', array_keys($values));
    $marks = implode(', ', array_fill(0, count($values), '?'));
    run_sql("INSERT INTO $table ($columns) VALUES ($marks)", array_values($values));
    return (int) db()->lastInsertId();
}

function update_row(string $table, int $id, array $values): void {
    $set = implode(', ', array_map(fn($column) => "$column = ?", array_keys($values)));
    run_sql("UPDATE $table SET $set WHERE id = ?", [...array_values($values), $id]);
}

function find_row(string $table, int $id): ?array {
    return run_sql("SELECT * FROM $table WHERE id = ?", [$id])->fetch() ?: null;
}

function slugify(string $title, array $taken): string {
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
    $base = rtrim(substr($base, 0, 100), '-') ?: 'gallery';
    $slug = $base;
    for ($n = 2; in_array($slug, $taken, true); $n++) $slug = "$base-$n";
    return $slug;
}

// Galleries and photos

const TITLE_MAX = 120;

/** What is wrong with a typed value, or null if it will do. $missing asks for an empty one. */
function text_problem(string $value, int $max, string $missing, string $tooLong): ?string {
    if (!mb_check_encoding($value, 'UTF-8') || trim($value) === '') return $missing;
    return mb_strlen($value) > $max ? $tooLong : null;
}

/** What is wrong with a gallery name, or null if it will do. */
function gallery_title_problem(string $title): ?string {
    return text_problem($title, TITLE_MAX, 'Give the album a name.', 'Use a name of ' . TITLE_MAX . ' characters or fewer.');
}

/** Every gallery in Work page order, hidden and empty ones too, with its photo count and cover. */
function admin_galleries(): array {
    return run_sql(
        'SELECT g.id, g.title, g.is_visible, g.grid_position, g.slider_position, g.slider_image,
                COALESCE(c.thumb_path, g.cover_path, f.thumb_path) AS image,
                (SELECT COUNT(*) FROM photos WHERE gallery_id = g.id) AS photos
         FROM galleries g
         LEFT JOIN photos f ON f.id = (SELECT id FROM photos WHERE gallery_id = g.id ORDER BY position, id LIMIT 1)
         LEFT JOIN photos c ON c.id = g.cover_photo_id AND c.gallery_id = g.id
         ORDER BY g.grid_position, g.id'
    )->fetchAll();
}

function gallery_photos(int $galleryId): array {
    return run_sql('SELECT id, path, thumb_path FROM photos WHERE gallery_id = ? ORDER BY position, id', [$galleryId])->fetchAll();
}

/** Resizes an uploaded file and adds it to the gallery. If it cannot be recorded, the new files go too. */
function photo_upload(int $galleryId, string $tmpFile): int {
    [$path, $thumb] = save_photo($tmpFile, "gallery-$galleryId", [2000, 900]);
    try {
        return photo_add($galleryId, $path, $thumb);
    } catch (Throwable $ex) {
        delete_upload($path);
        delete_upload($thumb);
        throw $ex;
    }
}

function gallery_create(string $title): int {
    // Another request can take the same address between the look and the insert, so look again
    for ($try = 1; ; $try++) {
        try {
            return transactional(fn() => insert_row('galleries', [
                'slug' => slugify($title, run_sql('SELECT slug FROM galleries')->fetchAll(PDO::FETCH_COLUMN)),
                'title' => $title,
                'grid_position' => next_grid_position(),
            ]));
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? null) !== 1062 || $try === 10) throw $ex; // 1062: duplicate key
        }
    }
}

/** The slug stays as it was, so existing links keep working. */
function gallery_update(int $id, string $title, bool $visible, bool $inSlider): void {
    transactional(function () use ($id, $title, $visible, $inSlider) {
        $gallery = find_row('galleries', $id);
        if (!$gallery) return;
        update_row('galleries', $id, [
            'title' => $title,
            'is_visible' => (int) $visible,
            'slider_position' => $inSlider ? ($gallery['slider_position'] ?? next_position('galleries', 'slider_position')) : null,
        ]);
    });
}

/** Adds an album to the end of the home page's Work preview, or takes it out. */
function gallery_set_slider(int $id, bool $in): void {
    $gallery = find_row('galleries', $id);
    if ($gallery) gallery_update($id, $gallery['title'], (bool) $gallery['is_visible'], $in);
}

function gallery_delete(int $id): void {
    $photos = run_sql('SELECT path, thumb_path FROM photos WHERE gallery_id = ?', [$id])->fetchAll();
    run_sql('DELETE FROM galleries WHERE id = ?', [$id]); // photo rows go with it
    foreach ($photos as $photo) {
        delete_upload($photo['path']);
        delete_upload($photo['thumb_path']);
    }
    @rmdir(ROOT . "/uploads/gallery-$id"); // only succeeds once it is empty
}

function gallery_set_cover(int $galleryId, int $photoId): void {
    if (!run_sql('SELECT 1 FROM photos WHERE id = ? AND gallery_id = ?', [$photoId, $galleryId])->fetchColumn()) {
        throw new InvalidArgumentException('That photo is not in this gallery');
    }
    update_row('galleries', $galleryId, ['cover_photo_id' => $photoId, 'cover_path' => null, 'slider_image' => null]);
}

function photo_add(int $galleryId, string $path, string $thumb): int {
    return insert_row('photos', [
        'gallery_id' => $galleryId,
        'path' => $path,
        'thumb_path' => $thumb,
        'position' => next_position('photos', 'position', 'gallery_id = ?', [$galleryId]),
    ]);
}

function photo_delete(int $id): void {
    $photo = find_row('photos', $id);
    if (!$photo) return;
    transactional(function () use ($id, $photo) {
        run_sql('UPDATE galleries SET cover_photo_id = NULL WHERE cover_photo_id = ?', [$id]);
        // Imported covers and slides are stored as paths, and their files stay on disk
        run_sql('UPDATE galleries SET cover_path = NULL WHERE cover_path = ?', [$photo['path']]);
        run_sql('UPDATE galleries SET slider_image = NULL WHERE slider_image = ?', [$photo['path']]);
        run_sql('DELETE FROM photos WHERE id = ?', [$id]);
    });
    delete_upload($photo['path']);
    delete_upload($photo['thumb_path']);
}

// Films

const VIDEO_LINK_MAX = 500;

/** What is wrong with a film's name and link, keyed by form field. */
function film_problems(string $title, string $link): array {
    $problems = [
        'title' => text_problem($title, TITLE_MAX, 'Give the film a name.', 'Use a name of ' . TITLE_MAX . ' characters or fewer.'),
        'video_url' => text_problem($link, VIDEO_LINK_MAX, 'Paste the link to the video.', 'This link is too long. Copy the sharing link again.')
            ?? (video_embed_url($link) === null ? 'That link was not recognised. Paste a sharing link to one video from Google Drive, YouTube or Vimeo.' : null),
    ];
    return array_filter($problems);
}

/** Every film, in Work page order, then the ones that are only in Featured Films or nowhere. */
function admin_films(): array {
    return run_sql('SELECT * FROM films ORDER BY grid_position IS NULL, grid_position, featured_position IS NULL, featured_position, id')->fetchAll();
}

/** Where a film appears, in the words used on screen. */
function film_places(array $film): string {
    $places = [];
    if ($film['featured_position'] !== null) $places[] = 'Featured films';
    if ($film['grid_position'] !== null) $places[] = 'Work gallery';
    return $places ? implode(', ', $places) : 'Not shown anywhere';
}

/** The Work page grid as arranged in the admin, hidden and empty galleries included. */
function admin_work_grid(): array {
    $items = [];
    foreach (admin_galleries() as $g) {
        $items[] = ['id' => "gallery:{$g['id']}", 'href' => "/admin/gallery?id={$g['id']}", 'detail' => $g['photos'] . ($g['photos'] == 1 ? ' photo' : ' photos'),
            'title' => $g['title'], 'image' => $g['image'],
            'visible' => (bool) $g['is_visible'], 'position' => $g['grid_position']];
    }
    foreach (admin_films() as $f) {
        if ($f['grid_position'] === null) continue;
        $items[] = ['id' => "film:{$f['id']}", 'href' => "/admin/film?id={$f['id']}", 'detail' => 'Film', 'title' => $f['title'], 'image' => $f['cover_path'],
            'visible' => (bool) $f['is_visible'], 'position' => $f['grid_position']];
    }
    usort($items, fn($a, $b) => $a['position'] <=> $b['position']); // stable: galleries first on a tie, as on the site
    return $items;
}

function film_save(?int $id, array $f): int {
    $old = null;
    $id = transactional(function () use ($id, $f, &$old) {
        if ($id !== null && !($old = find_row('films', $id))) throw new RuntimeException('That film no longer exists');
        $grid = $old['grid_position'] ?? null;
        $featured = $old['featured_position'] ?? null;
        $values = [
            'title' => $f['title'],
            'video_url' => $f['video_url'],
            'cover_path' => $f['cover_path'],
            'clip_path' => $f['clip_path'],
            'is_visible' => (int) $f['is_visible'],
            'grid_position' => $f['in_grid'] ? ($grid ?? next_grid_position()) : null,
            'featured_position' => $f['in_featured'] ? ($featured ?? next_position('films', 'featured_position')) : null,
        ];
        if ($id === null) return insert_row('films', $values);
        update_row('films', $id, $values);
        return $id;
    });
    // Files are removed only once the new row is saved
    foreach ([$old['cover_path'] ?? null, $old['clip_path'] ?? null] as $path) {
        if ($path !== $f['cover_path'] && $path !== $f['clip_path']) delete_upload($path);
    }
    return $id;
}

function film_delete(int $id): void {
    $film = find_row('films', $id);
    if (!$film) return;
    run_sql('DELETE FROM films WHERE id = ?', [$id]);
    delete_upload($film['cover_path']);
    delete_upload($film['clip_path']);
}

// Home page photos

/** Resizes an uploaded file and adds it to the home grid. If it cannot be recorded, the new file goes too. */
function home_photo_upload(string $tmpFile): int {
    [$path] = save_photo($tmpFile, 'home', [1600]);
    try {
        return home_photo_add($path);
    } catch (Throwable $ex) {
        delete_upload($path);
        throw $ex;
    }
}

function admin_home_photos(): array {
    return run_sql('SELECT id, path FROM home_photos ORDER BY position, id')->fetchAll();
}

/** The galleries in the home page slider, in order, each with the picture it shows there. */
function admin_slider(): array {
    $galleries = array_filter(admin_galleries(), fn($g) => $g['slider_position'] !== null);
    usort($galleries, fn($a, $b) => [$a['slider_position'], $a['id']] <=> [$b['slider_position'], $b['id']]);
    return array_map(fn($g) => ['slide' => $g['slider_image'] ?? $g['image']] + $g, $galleries);
}

function home_photo_add(string $path): int {
    return insert_row('home_photos', ['path' => $path, 'position' => next_position('home_photos', 'position')]);
}

function home_photo_delete(int $id): void {
    $photo = find_row('home_photos', $id);
    if (!$photo) return;
    run_sql('DELETE FROM home_photos WHERE id = ?', [$id]);
    delete_upload($photo['path']);
}

// Reviews

const REVIEW_MAX = 1000;

/** What is wrong with the typed parts of a review, keyed by form field. */
function review_problems(string $couple, string $location, string $rating, string $message): array {
    return array_filter([
        'couple' => text_problem($couple, TITLE_MAX, "Add the couple's names.", 'Use ' . TITLE_MAX . ' characters or fewer.'),
        'location' => text_problem($location, TITLE_MAX, 'Say where the wedding or shoot was.', 'Use ' . TITLE_MAX . ' characters or fewer.'),
        'rating' => preg_match('/^[1-5]$/D', $rating) ? null : 'Choose how many stars.',
        'message' => text_problem($message, REVIEW_MAX, 'Type what the couple said.', 'This is too long. Use ' . REVIEW_MAX . ' characters or fewer.'),
    ]);
}

function admin_reviews(): array {
    return run_sql('SELECT * FROM reviews ORDER BY position, id')->fetchAll();
}

function review_save(?int $id, array $r): int {
    $values = [
        'couple' => $r['couple'],
        'location' => $r['location'],
        'rating' => (int) $r['rating'],
        'message' => $r['message'],
        'image_path' => $r['image_path'],
        'is_visible' => (int) $r['is_visible'],
    ];
    if ($id === null) return insert_row('reviews', $values + ['position' => next_position('reviews', 'position')]);
    $old = find_row('reviews', $id);
    if (!$old) throw new RuntimeException('That review no longer exists');
    update_row('reviews', $id, $values);
    if ($old['image_path'] !== $r['image_path']) delete_upload($old['image_path']);
    return $id;
}

function review_delete(int $id): void {
    $review = find_row('reviews', $id);
    if (!$review) return;
    run_sql('DELETE FROM reviews WHERE id = ?', [$id]);
    delete_upload($review['image_path']);
}

// Ordering

/** Numbers the given ids 1..n. Ids that are not in the list are ignored. */
function reorder(string $list, array $ids): void {
    // [table, position column, which rows belong to the list]
    $lists = [
        'photos' => ['photos', 'position', '1'],
        'featured' => ['films', 'featured_position', 'featured_position IS NOT NULL'],
        'slider' => ['galleries', 'slider_position', 'slider_position IS NOT NULL'],
        'home' => ['home_photos', 'position', '1'],
        'reviews' => ['reviews', 'position', '1'],
    ];
    // The Work grid spans two tables, so its ids look like "gallery:3" or "film:2"
    $grid = [
        'gallery' => ['galleries', 'grid_position', '1'],
        'film' => ['films', 'grid_position', 'grid_position IS NOT NULL'],
    ];
    if ($list !== 'work_grid' && !isset($lists[$list])) throw new InvalidArgumentException('Unknown list');

    transactional(function () use ($list, $ids, $lists, $grid) {
        foreach (array_values($ids) as $i => $id) {
            if ($list === 'work_grid') {
                if (!preg_match('/^(gallery|film):(\d+)$/D', (string) $id, $m)) continue;
                [$table, $column, $where] = $grid[$m[1]];
                $id = $m[2];
            } else {
                [$table, $column, $where] = $lists[$list];
            }
            run_sql("UPDATE $table SET $column = ? WHERE id = ? AND $where", [$i + 1, (int) $id]);
        }
    });
}
