<?php
// One film: /admin/film?id=3 edits it, /admin/film adds a new one.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$id = isset($_GET['id']) ? (int) (is_string($_GET['id']) ? $_GET['id'] : 0) : null;
$film = $id === null ? null : find_row('films', $id);
$back = $film && $film['featured_position'] === null && $film['grid_position'] !== null
    ? ['/admin/', 'Work gallery'] : ['/admin/films', 'Featured films'];

if ($id !== null && !$film) {
    http_response_code(404);
    admin_header('Film not found', 'featured', '', $back);
    echo '<p>This film has been deleted. Choose another from the list.</p>';
    admin_footer();
    exit;
}

$title = $film['title'] ?? '';
$link = $film['video_url'] ?? '';
$inFeatured = $film ? $film['featured_position'] !== null : true;
$inGrid = $film ? $film['grid_position'] !== null : true;
$visible = (bool) ($film['is_visible'] ?? true);
$removeClip = false;
$errors = [];

if (form_too_large()) {
    $errors['form'] = 'Those files are too large to send together. Use a smaller cover or clip and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = posted('title');
    $link = posted('video_url');
    $inFeatured = isset($_POST['in_featured']);
    $inGrid = isset($_POST['in_grid']);
    $visible = isset($_POST['visible']);
    $removeClip = isset($_POST['remove_clip']);

    if (!form_ok()) {
        $errors['form'] = FORM_EXPIRED;
    } else {
        $errors = film_problems($title, $link);
        $coverFile = posted_file('cover', $errors);
        $clipFile = posted_file('clip', $errors);
        if (!$film && !$coverFile && !isset($errors['cover'])) $errors['cover'] = 'Choose a cover picture for the film.';
    }

    if (!$errors) {
        $cover = $clip = null; // the files saved by this request
        $field = 'cover';
        try {
            if ($coverFile) [$cover] = save_photo($coverFile, 'films', [1600]);
            $field = 'clip';
            if ($clipFile) $clip = save_clip($clipFile);
            $saved = film_save($id, [
                'title' => $title,
                'video_url' => $link,
                'cover_path' => $cover ?? $film['cover_path'],
                'clip_path' => $clip ?? ($removeClip ? null : $film['clip_path'] ?? null),
                'is_visible' => $visible,
                'in_grid' => $inGrid,
                'in_featured' => $inFeatured,
            ]);
            $nowhere = !$inGrid && !$inFeatured;
            flash($nowhere ? 'Saved. This film is not shown anywhere on your website yet.' : ($film ? 'Saved' : 'Film added'));
            redirect("/admin/film?id=$saved");
        } catch (Throwable $ex) {
            delete_upload($cover);
            delete_upload($clip);
            if (!$ex instanceof UploadError) throw $ex;
            $errors[$field] = $ex->getMessage();
        }
    }

    // A browser cannot keep a chosen file when the form comes back, so say it has to be chosen again
    foreach (['cover', 'clip'] as $name) {
        if (($_FILES[$name]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !isset($errors[$name])) $errors[$name] = 'Choose this file again before saving.';
    }
}

admin_header($film['title'] ?? 'Add film', $back[0] === '/admin/' ? 'work' : 'featured', '', $back);
?>
<?php if ($film): ?>
<div class="editor-state">
    <?php if (!$film['is_visible']): ?>
    <span class="state is-hidden">Hidden</span>
    <?php elseif ($film['featured_position'] === null && $film['grid_position'] === null): ?>
    <span class="state is-hidden">Not shown anywhere on your website</span>
    <?php else: ?>
    <span class="state">On website</span> &middot; <span><?= e(film_places($film)) ?></span> &middot; <a href="/work" target="_blank" rel="noopener">View on website</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<form class="form form-split panel" method="post" action="/admin/film<?= $film ? "?id=$id" : '' ?>" enctype="multipart/form-data" data-busy="Saving…">
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="notice is-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
    <div class="col">
    <?php
    text_field('title', 'Name', $title, $errors, 'maxlength="' . TITLE_MAX . '"');
    text_field('video_url', 'Video link', $link, $errors, 'maxlength="' . VIDEO_LINK_MAX . '" inputmode="url" autocapitalize="none" spellcheck="false"',
        "Paste the sharing link from Google Drive, YouTube or Vimeo. For Drive, set sharing to 'Anyone with the link'.");
    switch_field('in_featured', 'Show in Featured films', $inFeatured, 'The large films at the top of your Work page.');
    switch_field('in_grid', 'Show in Work gallery', $inGrid, 'The grid of albums and videos below them.');
    switch_field('visible', 'Show on website', $visible, 'Turn off to hide the film without deleting it.');
    ?>
    </div>
    <div class="col">
    <?php
    image_field('cover', 'Cover image', $film['cover_path'] ?? null, $errors, 'The picture people see before they press play.');

    field_open('clip', 'Short preview clip (optional, MP4 up to 15 MB)', $errors);
    ?>
    <?php if (!empty($film['clip_path'])): ?>
    <video class="preview" src="/<?= e($film['clip_path']) ?>" controls muted preload="metadata"></video>
    <?php endif; ?>
    <input id="clip" type="file" name="clip" accept="video/mp4" data-max-mb="15" data-too-large="This clip is over 15 MB. Export a shorter or smaller copy and choose it again."<?= invalid_attributes('clip', $errors) ?>>
    <p class="help">It plays silently in Featured films. Without one, the cover image shows there.</p>
    </div>
    <?php
    if (!empty($film['clip_path'])) switch_field('remove_clip', 'Remove this clip', $removeClip);
    ?>
    </div>
    <div class="actions"><button class="btn btn-primary">Save</button></div>
</form>

<?php if ($film): ?>
<section class="section panel danger-zone" aria-labelledby="delete-title">
    <h2 id="delete-title">Delete this film</h2>
    <p>To take it off your website but keep it here, turn off "Show on website" instead.</p>
    <button type="button" class="btn btn-danger" data-action="delete_film" data-params="<?= e(json_encode(['id' => $id])) ?>"
            data-confirm="<?= e("Delete the film \"{$film['title']}\"?") ?>"
            data-confirm-body="It is removed from your website. The video itself stays where you uploaded it. This cannot be undone."
            data-confirm-label="Delete film" data-done="Film deleted" data-redirect="/admin/films">Delete film</button>
</section>
<?php endif; ?>
<?php
admin_footer();
