<?php
// Home page: the "A preview of our work" slider.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$slides = admin_slider();

admin_header('Work preview', 'preview', '<a class="btn" href="/" target="_blank" rel="noopener">View on website</a>');
?>
<p class="lead">Home page: the sliding "A preview of our work" pictures. To add an album, <a href="/admin/">open it</a> and turn on "Show in Work preview".</p>
<?php if (!$slides): ?>
<div class="empty">
    <h2>No albums in the Work preview</h2>
    <p>Open an album, turn on "Show in Work preview" and press "Save".</p>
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
        <div class="controls"><?= sort_controls(true) ?></div>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php
admin_footer();
