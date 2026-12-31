<?php
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/store.php';

/** A config whose database does not exist, so connecting fails at once. */
function broken_config(): string {
    $file = sys_get_temp_dir() . '/vg_broken_config.php';
    file_put_contents($file, "<?php return ['db_host'=>'127.0.0.1','db_name'=>'vickygraphy_no_such_db','db_user'=>'root','db_pass'=>'','setup_key'=>'k'];");
    return $file;
}

/** Returns [status, headers, body] for one request to the site running on the given config. */
function fetch_page(string $path, string $config): array {
    return with_site($config, function (string $base) use ($path) {
        $body = file_get_contents($base . $path, false, stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0]]));
        return [(int) explode(' ', $http_response_header[0])[1], implode("\n", $http_response_header), (string) $body];
    });
}

test('a gallery page says "try later", not "not found", while the database is down', function () {
    [$status, $headers, $body] = fetch_page('/work-single.php?project=pune', broken_config());
    same(503, $status);
    ok(preg_match('/^Retry-After: \d+/mi', $headers), 'no Retry-After header');
    ok(!str_contains($body, 'Project not found') && str_contains($body, 'href="/work"'), 'wrong message');
});
test('an unknown gallery is still not found when the database works', function () {
    fresh_db();
    [$status] = fetch_page('/work-single.php?project=nope', getenv('VG_CONFIG'));
    same(404, $status);
});
test('a failed connection is not tried again in the same request', function () {
    $code = 'require "includes/db.php";
        $seen = [];
        for ($i = 0; $i < 2; $i++) try { db(); } catch (PDOException $e) { $seen[] = $e; }
        echo count($seen) === 2 && $seen[0] === $seen[1] ? "once" : "twice";';
    $run = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w']], $pipes, ROOT, ['VG_CONFIG' => broken_config()] + getenv());
    $out = stream_get_contents($pipes[1]);
    proc_close($run);
    same('once', $out);
});
test('review arrows are hidden when there is only one review', function () {
    fresh_db();
    $render = function (): string { ob_start(); require ROOT . '/components/reviews.php'; return ob_get_clean(); };
    $review = ['couple'=>'A & B','location'=>'Vapi','rating'=>5,'message'=>'m','image_path'=>'assets/r.jpg','is_visible'=>true];
    review_save(null, $review);
    $html = $render();
    ok(str_contains($html, '<div class="reviews-nav" style="display:none">'), 'arrows still shown');
    ok(str_contains($html, 'reviews-next') && str_contains($html, 'reviews-prev'), 'theme.js needs the buttons to exist');
    review_save(null, $review);
    ok(str_contains($render(), '<div class="reviews-nav">'), 'arrows missing with two reviews');
});
