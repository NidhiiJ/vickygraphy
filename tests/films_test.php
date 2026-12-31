<?php
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/store.php';

test('a film needs a name and a recognised link within the limits', function () {
    $link = 'https://youtu.be/dQw4w9WgXcQ';
    same([], film_problems('A wedding', $link));
    same([], film_problems(str_repeat('é', 120), $link));
    same(['title', 'video_url'], array_keys(film_problems('  ', '')));
    same(['title'], array_keys(film_problems(str_repeat('a', 121), $link)));
    same(['video_url'], array_keys(film_problems('A', 'https://example.com/video')));
    same(['video_url'], array_keys(film_problems('A', "$link?x=" . str_repeat('a', 500))));
});
test('the Work page arrangement lists every gallery and grid film', function () {
    fresh_db();
    $g = gallery_create('Empty');
    $f = film_save(null, film(['title' => 'Grid', 'is_visible' => false, 'in_featured' => false]));
    film_save(null, film(['title' => 'Featured only', 'in_grid' => false]));
    film_save(null, film(['title' => 'Nowhere', 'in_grid' => false, 'in_featured' => false]));
    same(["gallery:$g", "film:$f"], array_column(admin_work_grid(), 'id'));
    reorder('work_grid', ["film:$f", "gallery:$g"]);
    same(["film:$f", "gallery:$g"], array_column(admin_work_grid(), 'id'));
    same(['Work gallery', 'Featured films', 'Not shown anywhere'], array_map('film_places', admin_films()));
});
