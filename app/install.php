<?php

/** Create the tables and, the first time only, copy the original content in. */
function vg_install(): void
{
    $db = vg_db();
    foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/schema.sql')))) as $sql) {
        $db->exec($sql);
    }
    if (vg_installed()) {
        return;
    }

    $seed = vg_seed();
    $db->beginTransaction();
    try {
        // Claims the job: a second setup running at the same time stops here.
        vg_query("INSERT INTO settings (name, value) VALUES ('seeded', '1')");
        foreach ($seed['projects'] as $p) {
            vg_query(
                'INSERT INTO projects (slug, title, cover_path, home_path, grid_position, on_home, home_position) VALUES (?,?,?,?,?,?,?)',
                [$p['slug'], $p['title'], $p['cover_path'], $p['home_path'], $p['grid_position'], $p['on_home'], $p['home_position']]
            );
            $id = $db->lastInsertId();
            foreach ($p['photos'] as $position => $path) {
                vg_query('INSERT INTO project_photos (project_id, path, position) VALUES (?,?,?)', [$id, $path, $position]);
            }
        }
        foreach ($seed['films'] as $f) {
            vg_query(
                'INSERT INTO films (title, embed_url, poster_path, preview_path, grid_position, is_featured, featured_position) VALUES (?,?,?,?,?,?,?)',
                [$f['title'], $f['embed_url'], $f['poster_path'], $f['preview_path'], $f['grid_position'], $f['is_featured'], $f['featured_position']]
            );
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
