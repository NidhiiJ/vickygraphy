<?php
require_once __DIR__ . '/../includes/store.php';

test('a home photo is resized, listed last and removed with its file', function () {
    fresh_db();
    home_photo_add('assets/a.jpg');
    $f = tempnam(sys_get_temp_dir(), 'vg');
    imagejpeg(imagecreatetruecolor(2400, 1200), $f);
    $id = home_photo_upload($f);
    $path = admin_home_photos()[1]['path'];
    same([1600, 800], array_slice(getimagesize(ROOT . '/' . $path), 0, 2));
    home_photo_delete($id);
    ok(!is_file(ROOT . '/' . $path));
    @rmdir(ROOT . '/uploads/home');
});
test('the slider list is in slider order, with its own slide picture when it has one', function () {
    fresh_db();
    $a = gallery_create('A'); $b = gallery_create('B'); gallery_create('Not in it');
    photo_add($a, 'assets/a.jpg', 'assets/a-s.jpg');
    gallery_update($b, 'B', true, true);
    gallery_update($a, 'A', true, true);
    same([$b, $a], array_column(admin_slider(), 'id'));
    same([null, 'assets/a-s.jpg'], array_column(admin_slider(), 'slide'));
    db()->exec("UPDATE galleries SET slider_image='assets/slide.jpg' WHERE id=$a");
    same('assets/slide.jpg', admin_slider()[1]['slide']);
});

test('albums are added to the end of the preview and removed from it', function () {
    fresh_db();
    $a = gallery_create('A'); $b = gallery_create('B');
    gallery_set_slider($b, true);
    gallery_set_slider($a, true);
    gallery_set_slider($b, true); // adding twice keeps its place
    same([$b, $a], array_column(admin_slider(), 'id'));
    gallery_set_slider($b, false);
    same([$a], array_column(admin_slider(), 'id'));
    ok(find_row('galleries', $b) !== null, 'the album itself stays');
});
