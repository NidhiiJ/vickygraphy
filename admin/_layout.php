<?php
/*
 * Admin shell and design system. Every screen looks like this:
 *
 *   require __DIR__ . '/_layout.php';
 *   require_login();
 *   // handle POST (form_ok()), then flash('Saved') and redirect(...)
 *   admin_header('Work gallery', 'work', '<a class="btn btn-primary" href="/admin/gallery">Add album</a>',
 *                ['/admin/', 'Work gallery']);   // 3rd: buttons beside the title, 4th: back link
 *   ...markup...
 *   admin_footer();
 *
 * $nav is grid | preview | reviews | featured | work | account, or '' for the logged-out screens.
 * Links and form actions are absolute (/admin/film?id=2). All output goes through e().
 *
 * LAYOUT    Content is centred and fills the width. Wrap forms and lists of settings in .panel.
 *           <div class="split"><aside class="panel">settings</aside><section class="panel">content</section></div>
 *           puts settings in a side column. <form class="form form-split panel"> takes two .col children.
 *
 * BUTTONS   .btn (outline)  .btn.btn-primary (solid)  .btn.btn-danger (red text). Name the action.
 *
 * FORMS     <form class="form" method="post" data-busy="Saving…"> <?= csrf_field() ?> ...
 *             <div class="actions"><button class="btn btn-primary">Save</button></div> </form>
 *           data-busy disables the button and shows that text while sending. File forms need
 *           enctype="multipart/form-data".
 *           text_field(), image_field() and switch_field() below print the markup described here, and
 *           posted_file() reads a chosen file. data-max-mb + data-too-large on a file input refuses a
 *           file in the browser, so the rest of the form is not lost to an oversized request.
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
 * PHOTOS    A contact sheet, two across on a phone. Add sheet-three for three fixed columns (home grid,
 *           Work page order), sheet-natural to keep each photo's own shape. is-hidden dims a frame.
 *           Put <?= sort_help() ?> above every sortable sheet or list.
 *           <ul class="sheet" data-sortable="photos">
 *             <li class="frame" data-id="7">
 *               <img src="/uploads/..." alt="Photo 1" loading="lazy">     (may be wrapped in <a>)
 *               <p class="caption"><strong>Pune</strong><span>Gallery, 12 photos</span>
 *                  <span class="state">On website</span></p>           (optional; "state is-hidden">Hidden)
 *               <div class="controls">
 *                 <?= sort_controls() ?>                                (earlier and later arrows)
 *                 <button type="button" class="btn" data-action="set_cover" data-params='{"gallery_id":1,"id":7}'
 *                         data-done="Cover changed">Use as cover</button>
 *                 <span class="badge">Cover</span>                      (instead of the button, on the cover)
 *                 When nobody has chosen a cover, the first photo is it: give the ul class="auto-cover",
 *                 render both the button and the badge in every frame, and CSS shows the right one.
 *                 <button type="button" class="btn btn-danger" data-action="delete_photo" data-params='{"id":7}'
 *                         data-confirm="Delete this photo?">Delete</button>
 *           </div></li></ul>
 *           Build data-params with e(json_encode([...])). The controls sit in one row; a narrow frame
 *           puts the arrows above the other buttons. Nothing else is needed for that.
 *
 * ROWS      Same attributes as the sheet, for films and reviews:
 *           <ul class="rows" data-sortable="reviews"><li class="row" data-id="3">
 *             <img class="row-thumb" src="..." alt="">
 *             <div class="row-body"><h3><a href="...">Asha & Ravi</a></h3><p>Vapi, 5 stars</p>
 *                  <p class="state">On website</p></div>
 *             <div class="controls"><?= sort_controls(true) ?> ...buttons...</div></li></ul>
 *           sort_controls(true) points the arrows up and down, for lists that run downwards.
 *
 * ORDERING  data-sortable="<list>" (photos | work_grid | featured | slider | home | reviews) makes the
 *           picture of each item (.frame img, .row-thumb) its drag handle, and runs the data-move="-1|1"
 *           buttons. On touch a press-and-hold starts the drag, so phones can still scroll. Both post
 *           `reorder` with list and ids (the data-id of every item, comma-joined), then say "Order saved".
 *
 * ACTIONS   data-action + data-params posts to action.php. With data-confirm (the question, naming what
 *           goes) a dialog opens first; optional data-confirm-body (what happens) and data-confirm-label
 *           (default "Delete"). data-done is the status message. data-redirect="/admin/" leaves the page.
 *           Inside a .frame or .row the dialog also shows that item's picture.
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
 *   POST multipart to /admin/action.php with action, csrf and each data key, all plain text fields.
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

/** True when PHP threw the whole form away for being too large, so there are no values to read. */
function form_too_large(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/** The temporary path of a chosen file, or null if none was chosen or it did not arrive (then $errors says why). */
function posted_file(string $name, array &$errors): ?string {
    $file = $_FILES[$name] ?? null;
    $code = is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])) return $file['tmp_name'];
    if ($code === UPLOAD_ERR_NO_FILE) return null;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        $errors[$name] = 'This file is too large for the website to accept. Export a smaller copy and choose it again.';
    } else {
        if ($code !== UPLOAD_ERR_PARTIAL) error_log("Upload failed with PHP error $code");
        $errors[$name] = 'The file did not arrive. Please choose it again.';
    }
    return null;
}

/** The label and error message that open a .field; the caller adds the input and closes the div. */
function field_open(string $name, string $label, array $errors): void {
    $error = $errors[$name] ?? '';
    echo '<div class="field' . ($error ? ' has-error' : '') . '">';
    echo '<label for="' . e($name) . '">' . e($label) . '</label>';
    if ($error) echo '<p class="field-error" id="' . e($name) . '-error">' . e($error) . '</p>';
}

/** The attributes that tie an invalid input to its message. */
function invalid_attributes(string $name, array $errors): string {
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . e($name) . '-error"' : '';
}

/** One line of text. $attributes is trusted HTML written by the screen. */
function text_field(string $name, string $label, string $value, array $errors, string $attributes = '', string $help = ''): void {
    field_open($name, $label, $errors);
    echo '<input id="' . e($name) . '" name="' . e($name) . '" type="text" value="' . e($value) . '" autocomplete="off" required ' . $attributes . invalid_attributes($name, $errors) . '>';
    if ($help) echo '<p class="help">' . e($help) . '</p>';
    echo '</div>';
}

/** A photo to choose, showing the one saved now. It is required until there is one. */
function image_field(string $name, string $label, ?string $current, array $errors, string $help): void {
    field_open($name, $label, $errors);
    echo '<img class="preview" id="' . e($name) . '-preview"' . ($current === null ? ' hidden' : ' src="/' . e($current) . '"') . ' alt="">';
    echo '<input id="' . e($name) . '" name="' . e($name) . '" type="file" accept="image/jpeg,image/png,image/webp" data-preview="' . e($name) . '-preview"'
        . ' data-max-mb="25" data-too-large="This photo is over 25 MB. Export a smaller copy and choose it again."'
        . ($current === null ? ' required' : '') . invalid_attributes($name, $errors) . '>';
    echo '<p class="help">' . e($help) . ($current === null ? '' : ' Choose a file only if you want to replace this one.') . '</p>';
    echo '</div>';
}

function switch_field(string $name, string $label, bool $on, string $note = ''): void {
    echo '<label class="switch"><input type="checkbox" role="switch" name="' . e($name) . '" value="1"' . ($on ? ' checked' : '') . '>'
        . '<span class="switch-track" aria-hidden="true"></span><span>' . e($label) . ($note ? '<small>' . e($note) . '</small>' : '') . '</span></label>';
}

/** Shown in the status bar on the next screen. */
function flash(string $message): void { $_SESSION['flash'] = $message; }

function redirect(string $to): never {
    header("Location: $to", true, 303);
    exit;
}

function sort_controls(bool $vertical = false): string {
    $arrows = $vertical
        ? [-1 => 'M9 15V3M4 8l5-5 5 5', 1 => 'M9 3v12M4 10l5 5 5-5']
        : [-1 => 'M15 9H3M8 4L3 9l5 5', 1 => 'M3 9h12M10 4l5 5-5 5'];
    $html = '';
    foreach ($arrows as $step => $path) {
        $label = $step < 0 ? 'Move earlier' : 'Move later';
        $html .= "<button type=\"button\" class=\"btn move\" data-move=\"$step\" aria-label=\"$label\" title=\"$label\">"
            . "<svg width=\"18\" height=\"18\" viewBox=\"0 0 18 18\" aria-hidden=\"true\"><path d=\"$path\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.75\"/></svg></button>";
    }
    return $html;
}

/** The one line of instructions that goes above anything that can be rearranged. */
function sort_help(string $thing = 'photo'): string {
    return '<p class="help sort-help">Drag a ' . e($thing) . ' to move it, or use the arrows.<span class="on-touch"> Press and hold it first.</span></p>';
}

function admin_header(string $title, string $nav = '', string $actions = '', ?array $back = null): void {
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    // Named after the pages of the website and the sections on them
    $pages = [
        'Home page' => [
            'grid' => ['/admin/home', 'Photo grid'],
            'preview' => ['/admin/preview', 'Work preview'],
            'reviews' => ['/admin/reviews', 'Reviews'],
        ],
        'Work page' => [
            'featured' => ['/admin/films', 'Featured films'],
            'work' => ['/admin/', 'Work gallery'],
        ],
    ];
    $link = fn(string $key, string $href, string $label) => '<li><a href="' . $href . '"' . ($key === $nav ? ' aria-current="page"' : '') . '>' . $label . '</a></li>';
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
        <div>
            <?php foreach ($pages as $page => $sections): $id = 'menu-' . strtok(strtolower($page), ' '); ?>
            <div class="menu-group">
                <p id="<?= $id ?>"><?= $page ?></p>
                <ul aria-labelledby="<?= $id ?>">
                    <?php foreach ($sections as $key => [$href, $label]) echo $link($key, $href, $label); ?>
                </ul>
            </div>
            <?php endforeach; ?>
            <ul class="menu-group"><?= $link('account', '/admin/account', 'Account') ?></ul>
        </div>
        <ul class="menu-end">
            <li><a href="/" target="_blank" rel="noopener">View website</a></li>
            <li><form method="post" action="/admin/logout"><?= csrf_field() ?><button>Log out</button></form></li>
        </ul>
    </nav>
    <?php endif; ?>
</header>
<main class="page">
    <header class="page-head">
        <div>
            <?php if ($back): ?><a class="back" href="<?= e($back[0]) ?>"><?= e($back[1]) ?></a><?php endif; ?>
            <h1><?= e($title) ?></h1>
        </div>
        <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
    </header>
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
        <img class="confirm-photo" alt="" hidden>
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
