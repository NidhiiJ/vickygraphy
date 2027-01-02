<?php
// One album of the Work gallery: /admin/gallery?id=3. Without an id it asks for a name and makes a new one.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$id = isset($_GET['id']) ? (int) (is_string($_GET['id']) ? $_GET['id'] : 0) : null;
$gallery = $id === null ? null : find_row('galleries', $id);
$back = ['/admin/', 'Work gallery'];

if ($id !== null && !$gallery) {
    http_response_code(404);
    admin_header('Album not found', 'work', '', $back);
    echo '<p>This album has been deleted. Choose another from the list.</p>';
    admin_footer();
    exit;
}

$title = $gallery['title'] ?? '';
$visible = (bool) ($gallery['is_visible'] ?? true);
$inSlider = isset($gallery['slider_position']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = posted('title');
    $visible = isset($_POST['visible']);
    $inSlider = isset($_POST['slider']);
    if (!form_ok()) {
        $errors['form'] = FORM_EXPIRED;
    } elseif ($problem = gallery_title_problem($title)) {
        $errors['title'] = $problem;
    } elseif ($gallery) {
        gallery_update($id, $title, $visible, $inSlider);
        flash('Saved');
        redirect("/admin/gallery?id=$id");
    } else {
        $new = gallery_create($title);
        flash('Album created. Now add its photos.');
        redirect("/admin/gallery?id=$new");
    }
}

/** The name box, with the reason beside it when it will not do. */
function name_field(string $value, array $errors, string $help, bool $focus): void {
    $error = $errors['title'] ?? '';
    ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <label for="title">Name</label>
        <?php if ($error): ?><p class="field-error" id="title-error"><?= e($error) ?></p><?php endif; ?>
        <input id="title" name="title" type="text" value="<?= e($value) ?>" maxlength="<?= TITLE_MAX ?>" autocomplete="off" required<?= $focus || $error ? ' autofocus' : '' ?><?= $error ? ' aria-invalid="true" aria-describedby="title-error"' : '' ?>>
        <?php if ($help): ?><p class="help"><?= e($help) ?></p><?php endif; ?>
    </div>
    <?php
}

if (!$gallery) {
    admin_header('New album', 'work', '', $back);
    ?>
    <form class="form panel narrow" method="post" data-busy="Creating…">
        <?= csrf_field() ?>
        <?php if (isset($errors['form'])): ?><p class="notice is-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
        <?php name_field($title, $errors, 'For example the couple or the place. You add the photos next.', true); ?>
        <div class="actions"><button class="btn btn-primary">Create album</button></div>
    </form>
    <?php
    admin_footer();
    exit;
}

$photos = gallery_photos($id);
$count = count($photos);
$counted = $count . ($count === 1 ? ' photo' : ' photos');

// The chosen cover, else the imported one, else the first photo
$coverId = null;
foreach ($photos as $photo) {
    if ($photo['id'] === $gallery['cover_photo_id']) $coverId = $photo['id'];
}
if ($coverId === null && $gallery['cover_path'] !== null) {
    foreach ($photos as $photo) {
        if ($photo['path'] === $gallery['cover_path']) $coverId = $photo['id'];
    }
}
$autoCover = $coverId === null && $gallery['cover_path'] === null;

admin_header($gallery['title'], 'work', '', $back);
?>
<div class="editor-state" id="state" data-region>
    <?php if (!$gallery['is_visible']): ?>
    <span class="state is-hidden">Hidden</span>
    <?php elseif (!$count): ?>
    <span>Add photos to show this on your website</span>
    <?php else: ?>
    <span class="state">On website</span> &middot; <a href="/work-single.php?project=<?= e(rawurlencode($gallery['slug'])) ?>" target="_blank" rel="noopener">View on website</a>
    <?php endif; ?>
</div>

<div class="split<?= $count ? '' : ' is-new' ?>">
<aside>
<form class="form panel" method="post" action="/admin/gallery?id=<?= $id ?>" data-busy="Saving…">
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="notice is-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
    <?php name_field($title, $errors, '', false); ?>
    <label class="switch">
        <input type="checkbox" role="switch" name="visible" value="1"<?= $visible ? ' checked' : '' ?>>
        <span class="switch-track" aria-hidden="true"></span>
        <span>Show on website</span>
    </label>
    <label class="switch">
        <input type="checkbox" role="switch" name="slider" value="1"<?= $inSlider ? ' checked' : '' ?>>
        <span class="switch-track" aria-hidden="true"></span>
        <span>Show in Work preview<small>Home page: the sliding "A preview of our work" pictures.</small></span>
    </label>
    <div class="actions"><button class="btn btn-primary">Save</button></div>
</form>

<section class="panel danger-zone" aria-labelledby="delete-title">
    <h2 id="delete-title">Delete this album</h2>
    <p>To take it off your website but keep the photos, turn off "Show on website" instead.</p>
    <div id="delete" data-region>
        <button type="button" class="btn btn-danger" data-action="delete_gallery" data-params="<?= e(json_encode(['id' => $id])) ?>"
                data-confirm="<?= e("Delete the album \"{$gallery['title']}\"?") ?>"
                data-confirm-body="<?= e(($count ? "The album and its $counted are" : 'The album is') . ' removed from your website. This cannot be undone.') ?>"
                data-confirm-label="Delete album" data-done="Album deleted" data-redirect="/admin/">Delete album</button>
    </div>
</section>
</aside>

<section class="panel" aria-labelledby="photos-title">
    <h2 id="photos-title">Photos</h2>
    <div class="drop" data-upload="upload_photo" data-params="<?= e(json_encode(['gallery_id' => $id])) ?>">
        <p>Drag photos here, or</p>
        <label class="btn btn-primary">Add photos<input type="file" multiple accept="image/jpeg,image/png,image/webp" class="visually-hidden"></label>
    </div>

    <div id="photos" data-region>
        <?php if (!$photos): ?>
        <div class="empty">
            <h2>No photos yet</h2>
            <p>Press "Add photos" and choose as many as you like. JPEG, PNG or WebP, straight from the camera is fine.</p>
        </div>
        <?php else: ?>
        <p class="help sort-help"><?= e($counted) ?>. The cover is the picture shown for this album on your website.</p>
        <?= sort_help() ?>
        <ul class="sheet<?= $autoCover ? ' auto-cover' : '' ?>" data-sortable="photos">
            <?php foreach ($photos as $i => $photo): ?>
            <li class="frame" data-id="<?= (int) $photo['id'] ?>">
                <img src="/<?= e($photo['thumb_path']) ?>" alt="Photo <?= $i + 1 ?>" loading="lazy">
                <div class="controls">
                    <?= sort_controls() ?>
                    <?php if ($autoCover || $photo['id'] === $coverId): ?><span class="badge">Cover</span><?php endif; ?>
                    <?php if ($photo['id'] !== $coverId): ?>
                    <button type="button" class="btn" data-action="set_cover" data-params="<?= e(json_encode(['gallery_id' => $id, 'id' => $photo['id']])) ?>" data-done="Cover changed">Use as cover</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-danger" data-action="delete_photo" data-params="<?= e(json_encode(['id' => $photo['id']])) ?>" data-confirm="Delete this photo?" data-confirm-body="It is removed from this album and your website. This cannot be undone." data-done="Photo deleted">Delete</button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</section>
</div>
<?php
admin_footer();
