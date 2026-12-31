<?php
require_once __DIR__ . '/../includes/import.php';
require_once __DIR__ . '/../includes/content.php';

test('import reproduces the current site', function () {
    fresh_db(); run_import();
    $grid = work_grid();
    same(['silvassa','pune','karjat'], array_column(array_slice($grid, 0, 3), 'slug'));
    same('film', $grid[3]['type']);
    same(4, count(featured_films()));
    same(['pune','silvassa','sahara-star','vapi','jawai'], array_column(home_slider(), 'slug'));
    same(9, count(home_photos()));
    same([], visible_reviews());
    same(null, public_gallery('jaipur'), 'jaipur starts hidden');
    $data = require ROOT . '/website-data/work-data.php';
    foreach ($data as $slug => $project) {
        same($project['images'], array_column(public_gallery($slug)['images'], 'full'), $slug);
    }
    foreach ([...array_column($grid, 'image'), ...array_column(home_slider(), 'image'), ...home_photos()] as $path) ok(is_file(ROOT . '/' . $path), "missing $path");
});
test('import keeps the grid, film, slider and home values from the markup', function () {
    fresh_db(); run_import();
    $grid = work_grid();
    same(26, count($grid));
    same(
        ['gallery','gallery','gallery','film','gallery','gallery','gallery','film','gallery','film','gallery','film','gallery','film','film','film','film','film','gallery','gallery','gallery','gallery','film','film','film','film'],
        array_column($grid, 'type')
    );
    same(
        ['Silvassa','Pune','Karjat','Sahara Star','Goa','Dubai','Kerela','Jawai','Vapi','Satara','Location hub','Location hub','Satara Sangam Mahuli'],
        array_column(array_filter($grid, fn($i) => $i['type'] === 'gallery'), 'title')
    );
    $films = array_values(array_filter($grid, fn($i) => $i['type'] === 'film'));
    same(array_map(fn($n) => "Film $n", range(1, 13)), array_column($films, 'title'));
    same('13', (string) db()->query('SELECT COUNT(*) FROM films')->fetchColumn(), 'featured films reuse the grid rows');
    same('https://drive.google.com/file/d/1B1UW_G8MaoZ1ClIPQqcp65uYqDWZ0TjN/preview', $films[12]['video_url']);
    same('assets/vids/1920/new-video-2.png', $films[12]['image']);

    $featured = featured_films();
    same(['assets/vids/1920/wedding-1.png','assets/vids/1920/wedding-2.jpg','assets/vids/1920/wedding-3.jpg','assets/vids/1920/wedding-4.jpg'], array_column($featured, 'cover'));
    same(['assets/vids/1920/wedding-1.mp4','assets/vids/1920/wedding-2.mp4','assets/vids/1920/wedding-3.mp4','assets/vids/1920/wedding-4.mp4'], array_column($featured, 'clip'));
    same('https://drive.google.com/file/d/1RB297On03zLHN3o8CkEYs-2jRFR4DDJR/preview', $featured[3]['video_url']);
    foreach ([...array_column($featured, 'cover'), ...array_column($featured, 'clip')] as $path) ok(is_file(ROOT . '/' . $path), "missing $path");

    $sorted = 'assets/img/work/images_sorted';
    same(["$sorted/pune/pune11.jpg", "$sorted/silvassa/silvassa74.jpg", "$sorted/sahara-star/15.jpg", "$sorted/vapi/new4.jpg", "$sorted/jawai/RAJ06787 copy.jpg"], array_column(home_slider(), 'image'));
    same("$sorted/silvassa/silvassa81.jpg", $grid[0]['image']);
    same(
        array_map(fn($f) => "assets/img/landing-gallery/$f", ['img1.webp','img2.jpg','img10.webp','img4.jpg','img7.webp','img5.webp','img8.jpg','img9.jpg','img6.webp']),
        home_photos()
    );
    same('4', (string) db()->query('SELECT COUNT(*) FROM reviews WHERE is_visible = 0')->fetchColumn());

    // Jaipur is imported, hidden, with the lines that are active inside the commented block
    db()->exec("UPDATE galleries SET is_visible = 1 WHERE slug = 'jaipur'");
    same(
        array_map(fn($n) => "$sorted/jaipur/DSC00$n.jpg", ['205','208','213','225','227','239']),
        array_column(public_gallery('jaipur')['images'], 'full')
    );
    $last = work_grid();
    same('jaipur', end($last)['slug'], 'jaipur is last');
});
test('deleting an imported photo also drops it as cover or slide', function () {
    fresh_db(); run_import();
    $id = fn(string $path) => (int) db()->query('SELECT id FROM photos WHERE path = ' . db()->quote($path))->fetchColumn();
    $slide = 'assets/img/work/images_sorted/silvassa/silvassa74.jpg';
    photo_delete($id($slide));
    ok(!in_array($slide, array_column(home_slider(), 'image'), true), 'deleted photo still in slider');
    ok(is_file(ROOT . '/' . $slide), 'repository files are kept');

    $cover = 'assets/img/work/images_sorted/pune/pune1.jpg';
    db()->prepare("UPDATE galleries SET cover_photo_id = NULL, cover_path = ? WHERE slug = 'pune'")->execute([$cover]);
    photo_delete($id($cover));
    ok(!in_array($cover, array_column(work_grid(), 'image'), true), 'deleted photo still a cover');
});
test('import runs only once', function () {
    try { run_import(); ok(false, 'ran twice'); } catch (RuntimeException) { ok(true); }
});
test('import refuses to add to content that is already there', function () {
    $rows = [
        "INSERT INTO films (title, video_url, cover_path) VALUES ('F', 'https://youtu.be/dQw4w9WgXcQ', 'assets/c.jpg')",
        "INSERT INTO home_photos (path, position) VALUES ('assets/a.jpg', 1)",
        "INSERT INTO reviews (couple, location, rating, message, image_path, position) VALUES ('A', 'B', 5, 'm', 'assets/r.jpg', 1)",
    ];
    foreach ($rows as $sql) {
        fresh_db();
        db()->exec($sql);
        try { run_import(); ok(false, "imported over: $sql"); } catch (RuntimeException) { ok(true); }
        same('0', (string) db()->query('SELECT COUNT(*) FROM galleries')->fetchColumn());
    }
});
