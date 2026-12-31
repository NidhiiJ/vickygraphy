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
