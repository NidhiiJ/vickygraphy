<?php
// Home page: the photo grid.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$photos = admin_home_photos();

admin_header('Photo grid', 'grid', '<a class="btn" href="/" target="_blank" rel="noopener">View on website</a>');
?>
    <p class="lead">Home page: the three columns of photos near the top, arranged as they appear there.</p>
    <div class="drop" data-upload="upload_home">
        <p>Drag photos here, or</p>
        <label class="btn btn-primary">Add photos<input type="file" multiple accept="image/jpeg,image/png,image/webp" class="visually-hidden"></label>
    </div>

    <div id="photos" data-region>
        <?php if (!$photos): ?>
        <div class="empty">
            <h2>No photos yet</h2>
            <p>Press "Add photos" and choose as many as you like. Three or more fill all the columns.</p>
        </div>
        <?php else: ?>
        <?= sort_help() ?>
        <ul class="sheet sheet-three sheet-natural" data-sortable="home">
            <?php foreach ($photos as $i => $photo): ?>
            <li class="frame" data-id="<?= (int) $photo['id'] ?>">
                <img src="/<?= e($photo['path']) ?>" alt="Photo <?= $i + 1 ?>" loading="lazy">
                <div class="controls">
                    <?= sort_controls() ?>
                    <button type="button" class="btn btn-danger" data-action="delete_home" data-params="<?= e(json_encode(['id' => $photo['id']])) ?>" data-confirm="Delete this photo?" data-confirm-body="It is removed from your home page. This cannot be undone." data-done="Photo deleted">Delete</button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

<?php
admin_footer();
