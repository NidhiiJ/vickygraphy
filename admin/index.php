<?php
// Work page: the Work gallery grid. Albums and films mixed, three across, in the website's order.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$items = admin_work_grid();

admin_header('Work gallery', 'work', '<a class="btn" href="/work" target="_blank" rel="noopener">View on website</a>'
    . '<a class="btn" href="/admin/film">Add film</a><a class="btn btn-primary" href="/admin/gallery">Add album</a>');
?>
<?php if (!$items): ?>
<div class="empty">
    <h2>Nothing here yet</h2>
    <p>Press "Add album", give it a name, then add its photos.</p>
</div>
<?php else: ?>
<p class="lead">Work page: the grid of albums and videos, in the order visitors see it. Choose one to change it.</p>
<?= sort_help('picture') ?>
<ul class="sheet sheet-three" data-sortable="work_grid">
    <?php foreach ($items as $item): ?>
    <li class="frame<?= $item['visible'] ? '' : ' is-hidden' ?>" data-id="<?= e($item['id']) ?>">
        <a href="<?= e($item['href']) ?>" draggable="false">
            <?php if ($item['image'] !== null): ?>
            <img src="/<?= e($item['image']) ?>" alt="" loading="lazy">
            <?php else: ?>
            <span class="cover-empty">No photos yet</span>
            <?php endif; ?>
            <p class="caption">
                <strong><?= e($item['title']) ?></strong>
                <span><?= e($item['detail']) ?></span>
                <?php if (!$item['visible']): ?><span class="state is-hidden">Hidden</span><?php endif; ?>
            </p>
        </a>
        <div class="controls"><?= sort_controls() ?></div>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php
admin_footer();
