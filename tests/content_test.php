<?php
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/store.php';

function film(array $over = []): array {
    return $over + ['title'=>'F','video_url'=>'https://youtu.be/dQw4w9WgXcQ','cover_path'=>'assets/c.jpg','clip_path'=>null,'is_visible'=>true,'in_grid'=>true,'in_featured'=>true];
}
function fake_upload(): string {
    $path = 'uploads/test/' . bin2hex(random_bytes(16)) . '.jpg';
    is_dir(ROOT . '/uploads/test') || mkdir(ROOT . '/uploads/test', 0755, true);
    file_put_contents(ROOT . '/' . $path, 'x');
    return $path;
}
function there(string $path): bool { clearstatcache(); return is_file(ROOT . '/' . $path); }

test('slugs are unique and readable', function () {
    same('location-hub', slugify('Location Hub', []));
    same('location-hub-2', slugify('Location Hub', ['location-hub']));
    same('location-hub-3', slugify('Location Hub', ['location-hub', 'location-hub-2']));
    same('gallery', slugify('***', []));
    ok(strlen(slugify(str_repeat('long name ', 30), [])) <= 100);
    fresh_db();
    gallery_create('Location Hub'); gallery_create('Location Hub');
    same(['location-hub', 'location-hub-2'], db()->query('SELECT slug FROM galleries ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
});
test('empty and hidden galleries stay off the site', function () {
    fresh_db();
    $id = gallery_create('Goa');
    same([], work_grid()); same(null, public_gallery('goa'));
    gallery_update($id, 'Goa', true, true);
    same([], home_slider());
    photo_add($id, 'assets/a.jpg', 'assets/a-s.jpg');
    same('assets/a-s.jpg', work_grid()[0]['image']);
    same('assets/a.jpg', home_slider()[0]['image'], 'the slider uses the large photo');
    same([['full'=>'assets/a.jpg','thumb'=>'assets/a-s.jpg']], public_gallery('goa')['images']);
    gallery_update($id, 'Goa beach', false, true);
    same([], work_grid()); same([], home_slider()); same(null, public_gallery('goa'));
    gallery_update($id, 'Goa beach', true, true);
    same('goa', home_slider()[0]['slug'], 'slug unchanged by rename');
    same('Goa beach', public_gallery('goa')['title']);
});
test('grid mixes galleries and films and can be reordered', function () {
    fresh_db();
    $g = gallery_create('Pune'); photo_add($g, 'assets/a.jpg', 'assets/a.jpg');
    $f = film_save(null, film());
    same(['gallery','film'], array_column(work_grid(), 'type'));
    reorder('work_grid', ["film:$f", "gallery:999", 'nonsense', "gallery:$g"]);
    same(['film','gallery'], array_column(work_grid(), 'type'));
    same('https://www.youtube.com/embed/dQw4w9WgXcQ', featured_films()[0]['video_url']);
    same(['title'=>'F','video_url'=>'https://www.youtube.com/embed/dQw4w9WgXcQ','cover'=>'assets/c.jpg','clip'=>null], featured_films()[0]);
    film_save($f, film(['in_grid'=>false]));
    same(['gallery'], array_column(work_grid(), 'type'));
    same(1, count(featured_films()));
    reorder('work_grid', ["film:$f", "gallery:$g"]);
    same(['gallery'], array_column(work_grid(), 'type'), 'reorder must not add a film to the grid');
});
test('saving a film keeps its place, and hidden films stay off', function () {
    fresh_db();
    $a = film_save(null, film(['title'=>'A'])); film_save(null, film(['title'=>'B']));
    film_save($a, film(['title'=>'A2']));
    same(['A2','B'], array_column(featured_films(), 'title'));
    same(['A2','B'], array_column(work_grid(), 'title'));
    film_save($a, film(['title'=>'A2', 'in_featured'=>false]));
    film_save($a, film(['title'=>'A2']));
    same(['B','A2'], array_column(featured_films(), 'title'), 'added again goes to the end');
    same(['A2','B'], array_column(work_grid(), 'title'));
    film_save($a, film(['title'=>'A2', 'is_visible'=>false]));
    same(['B'], array_column(featured_films(), 'title'));
    same(['B'], array_column(work_grid(), 'title'));
});
test('slider keeps its order and only grows at the end', function () {
    fresh_db();
    $ids = [];
    foreach (['A','B','C'] as $t) { $ids[$t] = gallery_create($t); photo_add($ids[$t], "assets/$t.jpg", "assets/$t.jpg"); }
    foreach (['B','A','C'] as $t) gallery_update($ids[$t], $t, true, true);
    gallery_update($ids['B'], 'B', true, true);
    same(['B','A','C'], array_column(home_slider(), 'title'));
    reorder('slider', [$ids['C'], $ids['B'], $ids['A']]);
    same(['C','B','A'], array_column(home_slider(), 'title'));
    gallery_update($ids['B'], 'B', true, false);
    same(['C','A'], array_column(home_slider(), 'title'));
    reorder('slider', [$ids['B'], $ids['A'], $ids['C']]);
    same(['A','C'], array_column(home_slider(), 'title'), 'reorder must not add to the slider');
});
test('cover, photo order and delete', function () {
    fresh_db();
    $g = gallery_create('A'); $p1 = photo_add($g, 'assets/1.jpg', 'assets/1.jpg'); $p2 = photo_add($g, 'assets/2.jpg', 'assets/2.jpg');
    reorder('photos', [$p2, $p1]);
    same('assets/2.jpg', public_gallery('a')['images'][0]['full']);
    gallery_set_cover($g, $p1);
    same('assets/1.jpg', work_grid()[0]['image']);
    photo_delete($p1);
    same('assets/2.jpg', work_grid()[0]['image']);
    gallery_delete($g);
    same('0', (string) db()->query('SELECT COUNT(*) FROM photos')->fetchColumn());
});
test('imported covers and slider images apply until a cover is chosen', function () {
    fresh_db();
    $g = gallery_create('A'); $p = photo_add($g, 'assets/1.jpg', 'assets/1.jpg');
    gallery_update($g, 'A', true, true);
    db()->exec("UPDATE galleries SET cover_path='assets/cover.jpg'");
    same('assets/cover.jpg', work_grid()[0]['image']);
    same('assets/cover.jpg', home_slider()[0]['image']);
    db()->exec("UPDATE galleries SET slider_image='assets/slide.jpg'");
    same('assets/slide.jpg', home_slider()[0]['image']);
    same('assets/cover.jpg', work_grid()[0]['image']);
    gallery_set_cover($g, $p);
    same('assets/1.jpg', work_grid()[0]['image']);
    same('assets/1.jpg', home_slider()[0]['image']);
});
test('a cover cannot come from another gallery', function () {
    fresh_db();
    $a = gallery_create('A'); $b = gallery_create('B');
    $p = photo_add($b, 'assets/1.jpg', 'assets/1.jpg');
    try { gallery_set_cover($a, $p); ok(false, 'accepted'); } catch (InvalidArgumentException) { ok(true); }
    same(null, db()->query("SELECT cover_photo_id FROM galleries WHERE id=$a")->fetchColumn());
});
test('deleting and replacing remove uploaded files', function () {
    fresh_db();
    $g = gallery_create('A');
    [$a, $b, $c, $d] = [fake_upload(), fake_upload(), fake_upload(), fake_upload()];
    $p = photo_add($g, $a, $b); photo_add($g, $c, $d);
    photo_delete($p);
    ok(!there($a) && !there($b) && there($c));
    gallery_delete($g);
    ok(!there($c) && !there($d));

    [$cover, $clip, $newCover] = [fake_upload(), fake_upload(), fake_upload()];
    $f = film_save(null, film(['cover_path'=>$cover, 'clip_path'=>$clip]));
    film_save($f, film(['cover_path'=>$cover, 'clip_path'=>$clip]));
    ok(there($cover) && there($clip), 'kept files stay');
    film_save($f, film(['cover_path'=>$newCover]));
    ok(!there($cover) && !there($clip) && there($newCover));
    film_delete($f);
    ok(!there($newCover));

    $h = home_photo_add($home = fake_upload()); home_photo_delete($h);
    ok(!there($home));

    $r = ['couple'=>'A','location'=>'B','rating'=>4,'message'=>'m','image_path'=>fake_upload(),'is_visible'=>true];
    $id = review_save(null, $r);
    $new = fake_upload();
    review_save($id, ['image_path'=>$new] + $r);
    ok(!there($r['image_path']) && there($new));
    review_delete($id);
    ok(!there($new));
    same([], visible_reviews()); same([], home_photos());
});
test('only visible reviews and ordered home photos are returned', function () {
    fresh_db();
    $r = ['couple'=>'A & B','location'=>'Vapi','rating'=>5,'message'=>'m','image_path'=>'assets/r.jpg','is_visible'=>false];
    $id = review_save(null, $r);
    same([], visible_reviews());
    review_save($id, ['is_visible'=>true] + $r);
    same(5, visible_reviews()[0]['rating']);
    same(['couple'=>'A & B','location'=>'Vapi','rating'=>5,'message'=>'m','image'=>'assets/r.jpg'], visible_reviews()[0]);
    $second = review_save(null, ['couple'=>'C','is_visible'=>true] + $r);
    reorder('reviews', [$second, $id]);
    same(['C','A & B'], array_column(visible_reviews(), 'couple'));
    $a = home_photo_add('assets/a.jpg'); $b = home_photo_add('assets/b.jpg');
    reorder('home', [$b, $a]);
    same(['assets/b.jpg','assets/a.jpg'], home_photos());
});
test('an unknown list cannot be reordered', function () {
    try { reorder('users', [1]); ok(false, 'accepted'); } catch (InvalidArgumentException) { ok(true); }
});
test('public reads are empty when the database fails', function () {
    fresh_db();
    db()->exec('SET FOREIGN_KEY_CHECKS=0');
    db()->exec('DROP TABLE photos, galleries, films, home_photos, reviews');
    db()->exec('SET FOREIGN_KEY_CHECKS=1');
    $log = ini_set('error_log', $file = tempnam(sys_get_temp_dir(), 'vg'));
    read_failed(false);
    try {
        same([], work_grid()); same([], featured_films()); same([], home_slider());
        same([], home_photos()); same([], visible_reviews()); same(null, public_gallery('a'));
        same(7, substr_count(file_get_contents($file), 'SQLSTATE'));
        ok(read_failed(), 'the failure was not recorded');
        read_failed(false);
    } finally {
        ini_set('error_log', (string) $log); unlink($file);
    }
});
