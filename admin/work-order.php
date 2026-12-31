<?php
// The order of the Work Gallery grid: galleries and films mixed, three across as on the website.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$items = admin_work_grid();

admin_header('Arrange the Work page', 'galleries', '<a class="btn" href="/work" target="_blank" rel="noopener">View on website</a>', ['/admin/', 'All galleries']);
?>
<?php if (!$items): ?>
<div class="empty">
    <h2>Nothing to arrange yet</h2>
    <p>Add a gallery or a film first.</p>
</div>
<?php else: ?>
<p class="lead">This is the order of the photos and videos on your Work page. Hidden ones are not on your website, so the others close the gap.</p>
<?= sort_help('picture') ?>
<ul class="sheet sheet-three" data-sortable="work_grid">
    <?php foreach ($items as $item): ?>
    <li class="frame<?= $item['visible'] ? '' : ' is-hidden' ?>" data-id="<?= e($item['id']) ?>">
        <?php if ($item['image'] !== null): ?>
        <img src="/<?= e($item['image']) ?>" alt="" loading="lazy">
        <?php else: ?>
        <span class="cover-empty">No photos yet</span>
        <?php endif; ?>
        <p class="caption">
            <strong><?= e($item['title']) ?></strong>
            <span><?= e($item['kind']) ?></span>
            <?php if (!$item['visible']): ?><span class="state is-hidden">Hidden</span><?php endif; ?>
        </p>
        <div class="controls"><?= sort_controls() ?></div>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php
admin_footer();
