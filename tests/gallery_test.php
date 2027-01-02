<?php
require_once __DIR__ . '/../includes/store.php';

test('a gallery name must be present and at most 120 characters', function () {
    same(null, gallery_title_problem('Goa'));
    same(null, gallery_title_problem(str_repeat('é', 120)));
    ok(gallery_title_problem('   '));
    ok(gallery_title_problem(str_repeat('a', 121)));
    ok(gallery_title_problem("\xff"));
});
test('uploaded files are removed when the photo cannot be recorded', function () {
    fresh_db();
    $f = tempnam(sys_get_temp_dir(), 'vg');
    imagejpeg(imagecreatetruecolor(40, 40), $f);
    try { photo_upload(999, $f); ok(false, 'saved without a gallery'); } catch (PDOException) {}
    same([], glob(ROOT . '/uploads/gallery-999/*'));
    @rmdir(ROOT . '/uploads/gallery-999');
});
test('an album made at the same instant as another of that name gets the next address', function () {
    fresh_db();
    // Another request that has added "same-name" but not yet committed, so the name looks free
    $other = 'require "includes/db.php"; db()->beginTransaction();'
        . 'db()->exec("INSERT INTO galleries (slug, title, grid_position) VALUES (\'same-name\', \'Same Name\', 1)");'
        . 'echo "ready\n"; flush(); usleep(700000); db()->commit();';
    $process = proc_open([PHP_BINARY, '-r', $other], [1 => ['pipe', 'w']], $pipes, ROOT);
    same('ready', trim((string) fgets($pipes[1])));
    try {
        $id = gallery_create('Same Name');
        same('same-name-2', find_row('galleries', $id)['slug']);
    } finally {
        proc_close($process);
    }
});
