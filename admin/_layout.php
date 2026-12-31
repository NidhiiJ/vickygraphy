<?php
/*
 * Admin shell and design system. Every screen looks like this:
 *
 *   require __DIR__ . '/_layout.php';
 *   require_login();
 *   // handle POST (form_ok()), then flash('Saved') and redirect(...)
 *   admin_header('Galleries', 'galleries', '<a class="btn btn-primary" href="/admin/new">New gallery</a>',
 *                ['/admin/', 'All galleries']);   // 3rd: buttons beside the title, 4th: back link
 *   ...markup...
 *   admin_footer();
 *
 * $nav is galleries | films | home | reviews | account, or '' for the logged-out screens.
 * Links and form actions are absolute (/admin/film?id=2). All output goes through e().
 *
 * BUTTONS   .btn (outline)  .btn.btn-primary (solid)  .btn.btn-danger (red text). Name the action.
 *
 * FORMS     <form class="form" method="post" data-busy="Saving…"> <?= csrf_field() ?> ...
 *             <div class="actions"><button class="btn btn-primary">Save</button></div> </form>
 *           data-busy disables the button and shows that text while sending. File forms need
 *           enctype="multipart/form-data".
 *           Field:   <div class="field has-error"> <label for="x">Name</label>
 *                      <p class="field-error" id="x-error">Give the gallery a name.</p>
 *                      <input id="x" name="x" type="text"> <p class="help">One sentence.</p> </div>
 *                    (has-error and .field-error only when invalid; add aria-describedby="x-error")
 *           Switch:  <label class="switch"><input type="checkbox" role="switch" name="visible" value="1">
 *                      <span class="switch-track" aria-hidden="true"></span>
 *                      <span>Show on website<small>Optional explanation</small></span></label>
 *           Choices: <fieldset class="field"><legend>Stars</legend><div class="choices">
 *                      <label><input type="radio" name="rating" value="1"><span>1 star</span></label>...
 *                    </div></fieldset>
 *           Image:   <div class="field"><label for="c">Cover image</label>
 *                      <img class="preview" id="c-preview" src="/..." alt="" (hidden if none)>
 *                      <input id="c" type="file" name="cover" accept="image/*" data-preview="c-preview"></div>
 *
 * PHOTOS    A contact sheet. Add sheet-three for three fixed columns (home grid, Work page order),
 *           sheet-natural to keep each photo's own shape. is-hidden dims a frame.
 *           <ul class="sheet" data-sortable="photos">
 *             <li class="frame" data-id="7">
 *               <img src="/uploads/..." alt="Photo 1" loading="lazy">     (may be wrapped in <a>)
 *               <p class="caption"><strong>Pune</strong><span>Gallery, 12 photos</span>
 *                  <span class="state">On website</span></p>           (optional; "state is-hidden">Hidden)
 *               <div class="controls">
 *                 <?= sort_controls() ?>                                (Drag, Earlier, Later)
 *                 <button type="button" class="btn" data-action="set_cover" data-params='{"gallery_id":1,"id":7}'
 *                         data-done="Cover changed">Use as cover</button>
 *                 <span class="badge">Cover</span>                      (instead of the button, on the cover)
 *                 <button type="button" class="btn btn-danger" data-action="delete_photo" data-params='{"id":7}'
 *                         data-confirm="Delete this photo?">Delete</button>
 *           </div></li></ul>
 *           Build data-params with e(json_encode([...])).
 *
 * ROWS      Same attributes as the sheet, for films and reviews:
 *           <ul class="rows" data-sortable="reviews"><li class="row" data-id="3">
 *             <img class="row-thumb" src="..." alt="">
 *             <div class="row-body"><h3><a href="...">Asha & Ravi</a></h3><p>Vapi, 5 stars</p>
 *                  <p class="state">On website</p></div>
 *             <div class="controls"><?= sort_controls() ?> ...buttons...</div></li></ul>
 *
 * ORDERING  data-sortable="<list>" (photos | work_grid | featured | slider | home | reviews) gives drag
 *           (by [data-drag] only, so phones can still scroll) and data-move="-1|1" buttons. Both post
 *           `reorder` with list and the data-id of every item, then say "Order saved".
 *
 * ACTIONS   data-action + data-params posts to action.php. With data-confirm (the question, naming what
 *           goes) a dialog opens first; optional data-confirm-body (what happens) and data-confirm-label
 *           (default "Delete"). data-done is the status message. data-redirect="/admin/" leaves the page.
 *
 * REFRESH   After an action or upload, every element with data-region and an id is re-read from the server
 *           and swapped in. Wrap each list, and its empty state, in <div id="photos" data-region>.
 *
 * UPLOAD    <div class="drop" data-upload="upload_photo" data-params='{"gallery_id":1}'>
 *             <p>Drag photos here, or</p>
 *             <label class="btn btn-primary">Add photos<input type="file" multiple
 *                    accept="image/jpeg,image/png,image/webp" class="visually-hidden"></label></div>
 *           Files go one per request in the field `file`, with per-file progress and errors.
 *
 * EMPTY     <div class="empty"><h2>No photos yet</h2><p>What to do next.</p></div>
 * STATUS    flash('Saved') before a redirect; admin.say(message, isError) from JavaScript.
 *
 * CONTRACT with action.php (admin.post(action, data) in admin.js):
 *   POST multipart to /admin/action.php with action, csrf and each data key; arrays arrive as ids[].
 *   Reply JSON {"ok":true} or {"ok":false,"error":"A sentence the studio owner understands."}.
 *   401 sends the browser to the login screen. Use a 4xx status with the same JSON for refusals.
 *   action.php: require this file, require_login(), then check_csrf($_POST['csrf'] ?? null).
 *   A request larger than PHP allows arrives with $_POST empty: say the file is too large, not "expired".
 */
require_once __DIR__ . '/../includes/auth.php';
start_session();

function asset(string $file): string {
    return '/admin/assets/' . $file . '?v=' . filemtime(__DIR__ . '/assets/' . $file); // sw.js is cache-first
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** True for a form POST from this admin. A false POST should re-show the form with FORM_EXPIRED. */
function form_ok(): bool {
    $token = $_POST['csrf'] ?? null;
    return $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($token) && check_csrf($token);
}
const FORM_EXPIRED = 'This page had been open for a while, or the file was too large. Please try again.';

/** A posted text field, trimmed; never an array. */
function posted(string $name): string {
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
}

/** Shown in the status bar on the next screen. */
function flash(string $message): void { $_SESSION['flash'] = $message; }

function redirect(string $to): never {
    header("Location: $to", true, 303);
    exit;
}

function sort_controls(): string {
    return '<button type="button" class="btn drag" data-drag aria-hidden="true" tabindex="-1">Drag</button>'
        . '<button type="button" class="btn" data-move="-1" aria-label="Move earlier">Earlier</button>'
        . '<button type="button" class="btn" data-move="1" aria-label="Move later">Later</button>';
}

function admin_header(string $title, string $nav = '', string $actions = '', ?array $back = null): void {
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    $links = [
        'galleries' => ['/admin/', 'Galleries'],
        'films' => ['/admin/films', 'Films'],
        'home' => ['/admin/home', 'Home page'],
        'reviews' => ['/admin/reviews', 'Reviews'],
        'account' => ['/admin/account', 'Account'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="theme-color" content="#000000">
<title><?= e($title) ?> | Vickygraphy admin</title>
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
<link rel="stylesheet" href="<?= e(asset('admin.css')) ?>">
</head>
<body class="<?= $nav === '' ? 'is-signed-out' : 'is-signed-in' ?>" data-flash="<?= e($flash) ?>">
<header class="rail">
    <a class="brand" href="/admin/"><img src="/assets/img/logo/Secondary-White.png" alt="Vickygraphy" width="831" height="239"></a>
    <?php if ($nav !== ''): ?>
    <button type="button" class="menu-button" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu" class="menu" aria-label="Admin">
        <ul>
            <?php foreach ($links as $key => [$href, $label]): ?>
            <li><a href="<?= $href ?>"<?= $key === $nav ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
            <?php endforeach; ?>
        </ul>
        <ul class="menu-end">
            <li><a href="/" target="_blank" rel="noopener">View website</a></li>
            <li><form method="post" action="/admin/logout"><?= csrf_field() ?><button>Log out</button></form></li>
        </ul>
    </nav>
    <?php endif; ?>
</header>
<main class="page">
    <?php if ($back): ?><a class="back" href="<?= e($back[0]) ?>"><?= e($back[1]) ?></a><?php endif; ?>
    <div class="page-head">
        <h1><?= e($title) ?></h1>
        <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
    </div>
<?php
}

function admin_footer(): void {
    ?>
</main>
<div class="status" hidden>
    <p role="status" aria-live="polite"></p>
    <button type="button">Dismiss</button>
</div>
<dialog class="confirm" aria-labelledby="confirm-title" aria-describedby="confirm-body">
    <form method="dialog">
        <h2 id="confirm-title"></h2>
        <p id="confirm-body"></p>
        <div class="actions">
            <button class="btn" value="cancel" autofocus>Cancel</button>
            <button class="btn btn-destroy" value="ok">Delete</button>
        </div>
    </form>
</dialog>
<script src="<?= e(asset('sortable.min.js')) ?>"></script>
<script src="<?= e(asset('admin.js')) ?>"></script>
</body>
</html>
<?php
}
