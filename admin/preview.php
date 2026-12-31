<?php
// Home page: the "A preview of our work" slider.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$slides = admin_slider();
$others = array_filter(admin_galleries(), fn($g) => $g['slider_position'] === null);

admin_header('Work preview', 'preview', '<a class="btn" href="/" target="_blank" rel="noopener">View on website</a>');
?>
<p class="lead">Home page: the sliding "A preview of our work" pictures. Each one is an album from your Work gallery and opens that album when clicked.</p>
<div id="preview" data-region>
<?php if (!$slides): ?>
<div class="empty">
    <h2>No albums in the Work preview</h2>
    <p>Choose an album below and press "Add to preview".</p>
</div>
<?php else: ?>
<?= sort_help('album') ?>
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
        <div class="controls">
            <?= sort_controls(true) ?>
            <button type="button" class="btn btn-danger" data-action="remove_slide" data-params="<?= e(json_encode(['id' => $slide['id']])) ?>" data-done="Removed from preview">Remove</button>
        </div>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

<section class="section" aria-labelledby="add-title">
    <h2 id="add-title">Add to the preview</h2>
    <?php if (!$others): ?>
    <p class="lead">All your albums are in the preview. To show something new, <a href="/admin/gallery">add an album</a> first.</p>
    <?php else: ?>
    <p class="lead">Albums not in the preview yet. To show something new, <a href="/admin/gallery">add an album</a> first.</p>
    <ul class="sheet">
        <?php foreach ($others as $album): ?>
        <li class="frame<?= $album['is_visible'] ? '' : ' is-hidden' ?>">
            <?php if ($album['image'] !== null): ?>
            <img src="/<?= e($album['image']) ?>" alt="" loading="lazy">
            <?php else: ?>
            <span class="cover-empty">No photos yet</span>
            <?php endif; ?>
            <p class="caption">
                <strong><?= e($album['title']) ?></strong>
                <?php if (!$album['is_visible']): ?><span class="state is-hidden">Hidden</span><?php endif; ?>
            </p>
            <div class="controls">
                <?php if ($album['photos']): ?>
                <button type="button" class="btn" data-action="add_slide" data-params="<?= e(json_encode(['id' => $album['id']])) ?>" data-done="Added to preview">Add to preview</button>
                <?php else: ?>
                <a class="btn" href="/admin/gallery?id=<?= (int) $album['id'] ?>">Add photos first</a>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
</div>
<?php
admin_footer();
