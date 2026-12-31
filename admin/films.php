<?php
// All films, and the order of the Featured Films list on the Work page.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$films = admin_films();
$featured = array_filter($films, fn($f) => $f['featured_position'] !== null);
usort($featured, fn($a, $b) => [$a['featured_position'], $a['id']] <=> [$b['featured_position'], $b['id']]);

/** "On website", or why it is not. */
function film_state(array $film): void {
    if (!$film['is_visible']) echo '<span class="state is-hidden">Hidden</span>';
    elseif ($film['featured_position'] === null && $film['grid_position'] === null) echo '<span class="state is-hidden">Not on website</span>';
    else echo '<span class="state">On website</span>';
}

admin_header('Films', 'films', '<a class="btn btn-primary" href="/admin/film">Add film</a>');
?>
<?php if (!$films): ?>
<div class="empty">
    <h2>No films yet</h2>
    <p>Press "Add film", paste the video's sharing link and choose a cover picture.</p>
</div>
<?php else: ?>
<p class="lead">Choose a film to change its name, link or cover. <a href="/admin/work-order">Arrange the Work page</a></p>
<ul class="sheet">
    <?php foreach ($films as $film): ?>
    <li class="frame<?= $film['is_visible'] ? '' : ' is-hidden' ?>">
        <a href="/admin/film?id=<?= (int) $film['id'] ?>">
            <img src="/<?= e($film['cover_path']) ?>" alt="" loading="lazy">
            <p class="caption">
                <strong><?= e($film['title']) ?></strong>
                <span><?= e(film_places($film)) ?></span>
                <?php film_state($film); ?>
            </p>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<section class="section" aria-labelledby="featured-title">
    <h2 id="featured-title">Featured Films order</h2>
    <?php if (!$featured): ?>
    <div class="empty">
        <h2>No featured films</h2>
        <p>Open a film and turn on "Show in Featured Films" to put it at the top of your Work page.</p>
    </div>
    <?php else: ?>
    <p class="lead">These play at the top of your Work page, first one first.</p>
    <?= sort_help('film') ?>
    <ul class="rows" data-sortable="featured">
        <?php foreach ($featured as $film): ?>
        <li class="row" data-id="<?= (int) $film['id'] ?>">
            <img class="row-thumb" src="/<?= e($film['cover_path']) ?>" alt="" loading="lazy">
            <div class="row-body">
                <h3><a href="/admin/film?id=<?= (int) $film['id'] ?>"><?= e($film['title']) ?></a></h3>
                <p><?php film_state($film); ?></p>
            </div>
            <div class="controls"><?= sort_controls(true) ?></div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php
admin_footer();
