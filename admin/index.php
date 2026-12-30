<?php

/*
 * Admin panel. Every page is /admin/?p=<page>; every change is a POST with an
 * "action" and a CSRF token, handled in one place below.
 */

require dirname(__DIR__) . '/bootstrap.php';
require BASE_PATH . '/app/images.php';
require BASE_PATH . '/app/install.php';
require BASE_PATH . '/app/auth.php';
require BASE_PATH . '/app/portfolio.php';

header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

function vg_param(string $name): string
{
    $v = $_POST[$name] ?? $_GET[$name] ?? '';
    return is_string($v) ? $v : '';
}

function vg_url(string $page = '', array $query = []): string
{
    $query = ($page === '' ? [] : ['p' => $page]) + $query;
    return '/admin/' . ($query ? '?' . http_build_query($query) : '');
}

function vg_redirect(string $url, string $message = ''): never
{
    if ($message !== '') {
        $_SESSION['flash'] = $message;
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function vg_json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function vg_asset(string $path): string
{
    return '/' . $path . '?v=' . filemtime(BASE_PATH . '/' . $path);
}

function vg_thumb(?string $path): string
{
    return vg_url('thumb', ['src' => (string) $path]);
}

function vg_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(vg_csrf()) . '">';
}

function vg_view(string $view, array $data = []): never
{
    extract($data);
    $user = $data['user'] ?? null;
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    $error = $data['error'] ?? '';
    ob_start();
    require __DIR__ . "/views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
    exit;
}

/** Send a small version of a site picture, making it on first use. */
function vg_send_thumb(string $path): never
{
    session_write_close(); // so pictures load side by side
    $real = realpath(BASE_PATH . '/' . $path);
    $allowed = $real && preg_match('/\.(jpe?g|png|webp)$/i', $real)
        && (str_starts_with($real, realpath(BASE_PATH . '/assets') . '/') || str_starts_with($real, realpath(BASE_PATH . '/uploads') . '/'));
    if (!$allowed) {
        http_response_code(404);
        exit;
    }
    $thumb = vg_thumb_file($path);
    try {
        if (!is_file($thumb) || filemtime($thumb) < filemtime($real)) {
            vg_resize($real, $thumb, 480, 78);
        }
        $real = $thumb;
    } catch (Throwable $e) {
        error_log('Vickygraphy thumbnail: ' . $e->getMessage()); // fall back to the full picture
    }
    header('Content-Type: ' . mime_content_type($real));
    header('Content-Length: ' . filesize($real));
    header('Cache-Control: private, max-age=86400');
    readfile($real);
    exit;
}

/** Carry out one change, then redirect or answer with JSON. */
function vg_action(string $action, array $user): never
{
    $id = (int) vg_param('id');
    switch ($action) {
        case 'logout':
            vg_sign_out();
            vg_redirect(vg_url('login'));

        case 'project-create':
            $id = vg_create_project(vg_param('title'));
            vg_redirect(vg_url('project', ['id' => $id]), 'Project added. Now add its photos.');

        case 'project-save':
            vg_find('projects', $id);
            vg_query('UPDATE projects SET title = ? WHERE id = ?', [vg_clean_title(vg_param('title')), $id]);
            vg_redirect(vg_url('project', ['id' => $id]), 'Name saved.');

        case 'project-delete':
            vg_delete_project($id);
            vg_redirect(vg_url(), 'Project deleted.');

        case 'film-save':
            $new = $id === 0;
            $id = vg_save_film($id, vg_param('title'), vg_param('link'), $_FILES['poster'] ?? null);
            vg_redirect($new ? vg_url() : vg_url('film', ['id' => $id]), $new ? 'Film added.' : 'Film saved.');

        case 'film-delete':
            vg_delete_film($id);
            vg_redirect(vg_url(), 'Film deleted.');

        case 'visibility':
            $table = vg_param('type') === 'film' ? 'films' : 'projects';
            vg_find($table, $id);
            $show = vg_param('show') === '1';
            vg_query("UPDATE $table SET is_visible = ? WHERE id = ?", [(int) $show, $id]);
            vg_redirect(vg_url($table === 'films' ? 'film' : 'project', ['id' => $id]), $show ? 'Now showing on the site.' : 'Hidden from the site.');

        case 'highlight':
            $on = vg_param('on') === '1';
            vg_highlight(vg_param('list') === 'home' ? 'home' : 'featured', $id, $on);
            vg_redirect(vg_url('highlights'), $on ? 'Added.' : 'Removed.');

        case 'reorder':
            $items = json_decode(vg_param('items'), true);
            vg_reorder(vg_param('list'), is_array($items) ? $items : []);
            vg_json(['ok' => true]);

        case 'photo-upload':
            $photo = vg_add_photo($id, $_FILES['photo'] ?? null);
            $project = vg_find('projects', $id);
            ob_start();
            require __DIR__ . '/views/photo.php';
            vg_json(['ok' => true, 'html' => ob_get_clean()]);

        case 'photo-delete':
            $photo = vg_delete_photo($id);
            vg_redirect(vg_url('project', ['id' => $photo['project_id']]), 'Photo deleted.');

        case 'photo-use':
            $photo = vg_find('project_photos', $id);
            $home = vg_param('as') === 'home';
            vg_query('UPDATE projects SET ' . ($home ? 'home_path' : 'cover_path') . ' = ? WHERE id = ?', [$photo['path'], $photo['project_id']]);
            vg_redirect(vg_url('project', ['id' => $photo['project_id']]), $home ? 'Homepage picture changed.' : 'Cover changed.');

        case 'person-add':
            vg_create_user(vg_param('name'), vg_param('email'), vg_param('password'));
            vg_redirect(vg_url('people'), 'Login added.');

        case 'person-remove':
            if ($id === (int) $user['id']) {
                throw new VgUserError('You can\'t remove your own login.');
            }
            vg_find('users', $id);
            vg_query('DELETE FROM users WHERE id = ?', [$id]);
            vg_redirect(vg_url('people'), 'Login removed.');

        case 'password-change':
            if (!password_verify(vg_param('current'), $user['password_hash'])) {
                throw new VgUserError('Your current password isn\'t right.');
            }
            vg_check_password(vg_param('password'));
            vg_query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash(vg_param('password'), PASSWORD_DEFAULT), $user['id']]);
            vg_sign_in(vg_find('users', (int) $user['id']));
            vg_redirect(vg_url('people'), 'Password changed. Other devices are signed out.');
    }
    throw new VgUserError('Unknown action.');
}

/** Show the page the person is on. */
function vg_page(string $page, array $user, string $error = ''): never
{
    $common = ['user' => $user, 'error' => $error, 'page' => $page];
    $id = (int) vg_param('id');
    switch ($page) {
        case 'project':
            $project = vg_find('projects', $id);
            vg_view('project', $common + [
                'title' => $project['title'],
                'project' => $project,
                'photos' => vg_query('SELECT * FROM project_photos WHERE project_id = ? ORDER BY position, id', [$id])->fetchAll(),
            ]);

        case 'film':
            $film = $id ? vg_find('films', $id) : null;
            vg_view('film', $common + ['title' => $film['title'] ?? 'Add a film', 'film' => $film]);

        case 'highlights':
            $projects = vg_query('SELECT *, COALESCE(home_path, cover_path, ' . VG_FIRST_PHOTO . ') AS image FROM projects ORDER BY home_position, title')->fetchAll();
            $films = vg_query('SELECT *, poster_path AS image FROM films ORDER BY featured_position, title')->fetchAll();
            vg_view('highlights', $common + ['title' => 'Highlights', 'projects' => $projects, 'films' => $films]);

        case 'people':
            vg_view('people', $common + ['title' => 'Logins', 'people' => vg_query('SELECT * FROM users ORDER BY name')->fetchAll()]);

        case '':
            $projects = vg_query("SELECT id, title, is_visible, grid_position, 'project' AS type, COALESCE(cover_path, " . VG_FIRST_PHOTO . ') AS image,
                (SELECT COUNT(*) FROM project_photos WHERE project_id = projects.id) AS photo_count FROM projects ORDER BY grid_position, id')->fetchAll();
            $films = vg_query("SELECT id, title, is_visible, grid_position, 'film' AS type, poster_path AS image FROM films ORDER BY grid_position, id")->fetchAll();
            vg_view('work', $common + ['title' => 'Work page', 'tiles' => vg_sorted(array_merge($projects, $films), 'grid_position')]);
    }
    http_response_code(404);
    vg_view('message', ['title' => 'Page not found', 'text' => 'There is no page at this address.'] + $common);
}

vg_start_session();
$page = is_string($_GET['p'] ?? '') ? ($_GET['p'] ?? '') : '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$wantsJson = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
$user = null;
$error = '';

try {
    if (!vg_config()) {
        http_response_code(503);
        vg_view('message', ['title' => 'Not connected yet', 'text' => 'The database settings file is missing, so there is nothing to sign in to.']);
    }

    // PHP drops the whole form, token included, when an upload is over its limit.
    if ($isPost && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        throw new VgUserError('This picture is too large for the server to accept.');
    }
    if ($isPost && !hash_equals(vg_csrf(), vg_param('csrf'))) {
        throw new VgUserError('This page was open for too long. Reload it and try again.');
    }

    if ($page === 'setup') {
        $key = (string) (vg_config()['setup_key'] ?? '');
        if (strlen($key) < 16 || (vg_installed() && vg_query('SELECT 1 FROM users LIMIT 1')->fetchColumn())) {
            vg_redirect(vg_url('login'));
        }
        if ($isPost) {
            if (!hash_equals($key, trim(vg_param('key')))) {
                sleep(1);
                throw new VgUserError('That setup key isn\'t right.');
            }
            vg_check_password(vg_param('password'));
            vg_install();
            vg_sign_in(vg_create_user(vg_param('name'), vg_param('email'), vg_param('password')));
            vg_redirect(vg_url(), 'Your portfolio is ready to edit.');
        }
        vg_view('setup', ['title' => 'Set up the admin panel']);
    }

    if (!vg_installed()) {
        vg_view('message', ['title' => 'Not set up yet', 'text' => 'The first login has not been created.']);
    }

    $user = vg_user();
    if (!$user) {
        if ($wantsJson) {
            vg_json(['error' => 'You were signed out. Reload the page and sign in again.'], 401);
        }
        if ($page !== 'login') {
            vg_redirect(vg_url('login'));
        }
        if ($isPost) {
            vg_sign_in(vg_attempt_login(vg_param('email'), vg_param('password')));
            vg_redirect(vg_url());
        }
        vg_view('login', ['title' => 'Sign in']);
    }

    if ($page === 'thumb') {
        vg_send_thumb(vg_param('src'));
    }
    if ($isPost) {
        vg_action(vg_param('action'), $user);
    }
    if ($page === 'login') {
        vg_redirect(vg_url());
    }
    vg_page($page, $user);
} catch (VgUserError $e) {
    $error = $e->getMessage();
    if ($wantsJson) {
        vg_json(['error' => $error], 422);
    }
} catch (Throwable $e) {
    error_log('Vickygraphy admin: ' . $e);
    if ($wantsJson) {
        vg_json(['error' => 'Something went wrong on the server. Try again.'], 500);
    }
    http_response_code(500);
    vg_view('message', ['title' => 'Something went wrong', 'text' => 'The change may not have been saved. Go back, reload the page and try again.']);
}

// A mistake the person can fix: show the same page again with the message.
http_response_code(422);
if ($page === 'setup' || $page === 'login') {
    vg_view($page, ['title' => $page === 'setup' ? 'Set up the admin panel' : 'Sign in', 'error' => $error]);
}
try {
    if ($user) {
        vg_page($page, $user, $error);
    }
} catch (VgUserError $e) {
    http_response_code(404);
}
vg_view('message', ['title' => 'That didn\'t work', 'text' => $error, 'user' => $user, 'page' => $page]);
