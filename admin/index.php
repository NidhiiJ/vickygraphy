<?php
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$galleries = admin_galleries();

admin_header('Galleries', 'galleries', '<a class="btn btn-primary" href="/admin/gallery">New gallery</a>');
?>
<?php if (!$galleries): ?>
<div class="empty">
    <h2>No galleries yet</h2>
    <p>Press "New gallery", give it a name, then add its photos.</p>
</div>
<?php else: ?>
<p class="lead">Choose a gallery to change its name or photos. <a href="/admin/work-order">Arrange the Work page</a></p>
<ul class="sheet">
    <?php foreach ($galleries as $gallery): ?>
    <li class="frame<?= $gallery['is_visible'] ? '' : ' is-hidden' ?>">
        <a href="/admin/gallery?id=<?= (int) $gallery['id'] ?>">
            <?php if ($gallery['image'] !== null): ?>
            <img src="/<?= e($gallery['image']) ?>" alt="" loading="lazy">
            <?php else: ?>
            <span class="cover-empty">No photos yet</span>
            <?php endif; ?>
            <p class="caption">
                <strong><?= e($gallery['title']) ?></strong>
                <span><?= (int) $gallery['photos'] ?> <?= $gallery['photos'] == 1 ? 'photo' : 'photos' ?></span>
                <?php if (!$gallery['is_visible']): ?>
                <span class="state is-hidden">Hidden</span>
                <?php elseif (!$gallery['photos']): ?>
                <span>Add photos to show this on your website</span>
                <?php else: ?>
                <span class="state">On website</span>
                <?php endif; ?>
            </p>
        </a>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php
admin_footer();
