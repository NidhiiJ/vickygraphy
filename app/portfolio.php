<?php

/* Changes to projects, photos and films, used by the admin panel. */

function vg_find(string $table, int $id): array
{
    $row = vg_query("SELECT * FROM $table WHERE id = ?", [$id])->fetch();
    if (!$row) {
        throw new VgUserError('That item no longer exists. It may have been deleted.');
    }
    return $row;
}

/** A position that puts a new item first on the Work page. */
function vg_first_grid_position(): int
{
    return (int) vg_query('SELECT MIN(p) FROM (SELECT MIN(grid_position) p FROM projects UNION ALL SELECT MIN(grid_position) FROM films) t')->fetchColumn() - 1;
}

function vg_clean_title(string $title): string
{
    $title = trim(preg_replace('/\s+/u', ' ', $title) ?? '');
    if ($title === '') {
        throw new VgUserError('Enter a name.');
    }
    if (mb_strlen($title) > 150) {
        throw new VgUserError('Use a name of 150 characters or fewer.');
    }
    return $title;
}

function vg_create_project(string $title): int
{
    $title = vg_clean_title($title);
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: '')), '-');
    $base = substr($base, 0, 100) ?: 'project';
    $slug = $base;
    for ($n = 2; vg_query('SELECT 1 FROM projects WHERE slug = ?', [$slug])->fetchColumn(); $n++) {
        $slug = "$base-$n";
    }
    vg_query('INSERT INTO projects (slug, title, grid_position) VALUES (?,?,?)', [$slug, $title, vg_first_grid_position()]);
    return (int) vg_db()->lastInsertId();
}

function vg_delete_project(int $id): void
{
    vg_find('projects', $id);
    $paths = vg_query('SELECT path FROM project_photos WHERE project_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
    vg_query('DELETE FROM projects WHERE id = ?', [$id]);
    array_map('vg_delete_upload', $paths);
}

function vg_add_photo(int $projectId, ?array $file): array
{
    $project = vg_find('projects', $projectId);
    $path = vg_store_upload($file, 'work/' . $project['slug']);
    $next = (int) vg_query('SELECT COALESCE(MAX(position), -1) + 1 FROM project_photos WHERE project_id = ?', [$projectId])->fetchColumn();
    vg_query('INSERT INTO project_photos (project_id, path, position) VALUES (?,?,?)', [$projectId, $path, $next]);
    return vg_find('project_photos', (int) vg_db()->lastInsertId());
}

function vg_delete_photo(int $id): array
{
    $photo = vg_find('project_photos', $id);
    vg_query('DELETE FROM project_photos WHERE id = ?', [$id]);
    foreach (['cover_path', 'home_path'] as $column) {
        vg_query("UPDATE projects SET $column = NULL WHERE id = ? AND $column = ?", [$photo['project_id'], $photo['path']]);
    }
    vg_delete_upload($photo['path']);
    return $photo;
}

/** Turn a Google Drive, YouTube or Vimeo link into the address that plays on the site. */
function vg_embed_url(string $link): string
{
    $link = trim($link);
    $parts = parse_url($link) ?: [];
    $host = preg_replace('/^(www|m)\./', '', strtolower($parts['host'] ?? ''));
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);
    $id = '[\w-]{6,}';

    if ($host === 'drive.google.com') {
        if (preg_match("~/file/d/($id)~", $path, $m) || (is_string($query['id'] ?? null) && preg_match("~^($id)$~", $query['id'], $m))) {
            return "https://drive.google.com/file/d/{$m[1]}/preview";
        }
    } elseif ($host === 'youtu.be' && preg_match("~^/($id)~", $path, $m)) {
        return "https://www.youtube.com/embed/{$m[1]}";
    } elseif ($host === 'youtube.com') {
        if (preg_match("~^/(?:embed|shorts|live)/($id)~", $path, $m) || (is_string($query['v'] ?? null) && preg_match("~^($id)$~", $query['v'], $m))) {
            return "https://www.youtube.com/embed/{$m[1]}";
        }
    } elseif (($host === 'vimeo.com' || $host === 'player.vimeo.com') && preg_match('~^/(?:video/)?(\d+)(?:/(\w+))?~', $path, $m)) {
        $private = $m[2] ?? (is_string($query['h'] ?? null) && ctype_alnum($query['h']) ? $query['h'] : '');
        return "https://player.vimeo.com/video/{$m[1]}" . ($private ? "?h=$private" : '');
    }
    throw new VgUserError('Paste a share link to one video from Google Drive, YouTube or Vimeo.');
}

function vg_save_film(int $id, string $title, string $link, ?array $poster): int
{
    $film = $id ? vg_find('films', $id) : null;
    $title = vg_clean_title($title);
    $url = vg_embed_url($link);
    $hasPoster = ($poster['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$film && !$hasPoster) {
        throw new VgUserError('Choose a cover picture for the film.');
    }
    $path = $hasPoster ? vg_store_upload($poster, 'films') : $film['poster_path'];

    if (!$film) {
        vg_query('INSERT INTO films (title, embed_url, poster_path, grid_position) VALUES (?,?,?,?)', [$title, $url, $path, vg_first_grid_position()]);
        return (int) vg_db()->lastInsertId();
    }
    // The looping clip belongs to the old video, so a new link drops it.
    $preview = $url === $film['embed_url'] ? $film['preview_path'] : null;
    vg_query('UPDATE films SET title = ?, embed_url = ?, poster_path = ?, preview_path = ? WHERE id = ?', [$title, $url, $path, $preview, $id]);
    if ($hasPoster) {
        vg_delete_upload($film['poster_path']);
    }
    return $id;
}

function vg_delete_film(int $id): void
{
    $film = vg_find('films', $id);
    vg_query('DELETE FROM films WHERE id = ?', [$id]);
    vg_delete_upload($film['poster_path']);
}

/** Save a new order. $items are "project-3", "film-7" or "photo-12". */
function vg_reorder(string $list, array $items): void
{
    $columns = [
        'grid' => ['project' => ['projects', 'grid_position'], 'film' => ['films', 'grid_position']],
        'home' => ['project' => ['projects', 'home_position']],
        'featured' => ['film' => ['films', 'featured_position']],
        'photos' => ['photo' => ['project_photos', 'position']],
    ][$list] ?? null;
    if (!$columns) {
        throw new VgUserError('Unknown list.');
    }
    $db = vg_db();
    $db->beginTransaction();
    try {
        foreach (array_values($items) as $position => $item) {
            [$type, $id] = explode('-', is_string($item) ? $item : '', 2) + ['', ''];
            if (!isset($columns[$type]) || !ctype_digit($id)) {
                throw new VgUserError('The order could not be read. Reload the page and try again.');
            }
            [$table, $column] = $columns[$type];
            vg_query("UPDATE $table SET $column = ? WHERE id = ?", [$position, $id]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/** Add to or remove from the homepage preview or the Featured Films. */
function vg_highlight(string $list, int $id, bool $on): void
{
    [$table, $flag, $column] = $list === 'home'
        ? ['projects', 'on_home', 'home_position']
        : ['films', 'is_featured', 'featured_position'];
    vg_find($table, $id);
    $last = (int) vg_query("SELECT COALESCE(MAX($column), -1) + 1 FROM $table WHERE $flag = 1")->fetchColumn();
    vg_query("UPDATE $table SET $flag = ?, $column = ? WHERE id = ?", [(int) $on, $last, $id]);
}
