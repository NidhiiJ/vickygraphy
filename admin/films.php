<?php
// Work page: the Featured films at the top, then any other films.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$films = admin_films();
$others = array_filter($films, fn($f) => $f['featured_position'] === null);
$featured = array_filter($films, fn($f) => $f['featured_position'] !== null);
usort($featured, fn($a, $b) => [$a['featured_position'], $a['id']] <=> [$b['featured_position'], $b['id']]);

/** "On website", or why it is not. */
function film_state(array $film): void {
    if (!$film['is_visible']) echo '<span class="state is-hidden">Hidden</span>';
    elseif ($film['featured_position'] === null && $film['grid_position'] === null) echo '<span class="state is-hidden">Not on website</span>';
    else echo '<span class="state">On website</span>';
}

admin_header('Featured films', 'featured', '<a class="btn" href="/work" target="_blank" rel="noopener">View on website</a>'
    . '<a class="btn btn-primary" href="/admin/film">Add film</a>');

/** One film as a row; arrows only where the order matters. */
function film_row(array $film, bool $sortable): void {
    ?>
    <li class="row" data-id="<?= (int) $film['id'] ?>">
        <img class="row-thumb" src="/<?= e($film['cover_path']) ?>" alt="" loading="lazy">
        <div class="row-body">
            <h3><a href="/admin/film?id=<?= (int) $film['id'] ?>"><?= e($film['title']) ?></a></h3>
            <p><?php film_state($film); ?></p>
        </div>
        <?php if ($sortable): ?><div class="controls"><?= sort_controls(true) ?></div><?php endif; ?>
    </li>
    <?php
}
?>
<p class="lead">Work page: the large films at the top, first one first. Choose a film to change its name, link or cover.</p>
<?php if (!$featured): ?>
<div class="empty">
    <h2>No featured films</h2>
    <p>Press "Add film", or open a film and turn on "Show in Featured films".</p>
</div>
<?php else: ?>
<?= sort_help('film') ?>
<ul class="rows" data-sortable="featured">
    <?php foreach ($featured as $film) film_row($film, true); ?>
</ul>
<?php endif; ?>

<?php if ($others): ?>
<section class="section" aria-labelledby="others-title">
    <h2 id="others-title">Other films</h2>
    <p class="lead">These are not in Featured films.</p>
    <ul class="rows">
        <?php foreach ($others as $film) film_row($film, false); ?>
    </ul>
</section>
<?php endif; ?>
<?php
admin_footer();
