<?php
// The home page: its photo grid and the "A preview of our work" slider.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$photos = admin_home_photos();
$slides = admin_slider();

admin_header('Home page', 'home', '<a class="btn" href="/" target="_blank" rel="noopener">View on website</a>');
?>
<section aria-labelledby="grid-title">
    <h2 id="grid-title">Photo grid</h2>
    <p class="lead">The three columns of photos near the top of your home page, arranged as they appear there.</p>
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
</section>

<section class="section" aria-labelledby="slider-title">
    <h2 id="slider-title">Work preview slider</h2>
    <p class="lead">The sliding "A preview of our work" pictures. To add a gallery, <a href="/admin/">open it</a> and turn on "Show in home page slider".</p>
    <?php if (!$slides): ?>
    <div class="empty">
        <h2>No galleries in the slider</h2>
        <p>Open a gallery, turn on "Show in home page slider" and press "Save".</p>
    </div>
    <?php else: ?>
    <?= sort_help('gallery') ?>
    <ul class="rows" data-sortable="slider">
        <?php foreach ($slides as $slide): ?>
        <li class="row" data-id="<?= (int) $slide['id'] ?>">
            <?php if ($slide['slide'] !== null): ?>
            <img class="row-thumb" src="/<?= e($slide['slide']) ?>" alt="" loading="lazy">
            <?php else: ?>
            <span class="row-thumb"></span>
            <?php endif; ?>
            <div class="row-body">
                <h3><a href="/admin/gallery?id=<?= (int) $slide['id'] ?>"><?= e($slide['title']) ?></a></h3>
                <?php if (!$slide['is_visible']): ?>
                <p><span class="state is-hidden">Hidden</span></p>
                <?php elseif (!$slide['photos']): ?>
                <p>Add photos to show this on your website</p>
                <?php else: ?>
                <p><span class="state">On website</span></p>
                <?php endif; ?>
            </div>
            <div class="controls"><?= sort_controls(true) ?></div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php
admin_footer();
