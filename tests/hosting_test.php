<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/store.php';

test('logs and site internals cannot be fetched', function () {
    with_site(getenv('VG_CONFIG'), function (string $base) {
        $v = new Visitor($base);
        foreach (['/error_log', '/admin/error_log', '/components/header.php', '/website-data/work-data.php', '/includes/db.php', '/config.php'] as $path) {
            same(403, $v->get($path)[0], $path);
        }
    });
});
test('a gallery of over a thousand photos keeps its whole new order', function () {
    fresh_db(); create_user('studio', 'dev-password-123');
    $gallery = insert_row('galleries', ['slug' => 'big', 'title' => 'Big', 'grid_position' => 1, 'is_visible' => 1]);
    $ids = transactional(fn() => array_map(fn($i) => photo_add($gallery, "assets/$i.jpg", "assets/$i.jpg"), range(1, 1200)));
    with_site(getenv('VG_CONFIG'), function (string $base) use ($ids) {
        $v = new Visitor($base);
        $v->post('/admin/login', ['csrf' => $v->token('/admin/login'), 'username' => 'studio', 'password' => 'dev-password-123']);
        preg_match('/name="csrf" content="([^"]+)"/', $v->get('/admin/')[2], $m);
        $reply = $v->post('/admin/action.php', ['action' => 'reorder', 'csrf' => $m[1] ?? '', 'list' => 'photos', 'ids' => implode(',', array_reverse($ids))]);
        same('{"ok":true}', $reply[2]);
    });
    same($ids[0], (int) db()->query('SELECT id FROM photos ORDER BY position DESC LIMIT 1')->fetchColumn(), 'last photo');
    same('1200', (string) db()->query('SELECT COUNT(DISTINCT position) FROM photos')->fetchColumn());
});
