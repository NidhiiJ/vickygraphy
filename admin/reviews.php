<?php
// The couple reviews on the home page, in the order they are shown.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$reviews = admin_reviews();
$showing = array_filter($reviews, fn($r) => $r['is_visible']);

admin_header('Reviews', 'reviews', '<a class="btn btn-primary" href="/admin/review">Add review</a>');
?>
<?php if (!$showing): ?>
<p class="notice">No reviews are showing, so the reviews section is hidden on your home page.</p>
<?php endif; ?>
<?php if (!$reviews): ?>
<div class="empty">
    <h2>No reviews yet</h2>
    <p>Press "Add review", type what a couple said and add their photo.</p>
</div>
<?php else: ?>
<p class="lead">Choose a review to change or delete it. They appear on your home page in this order.</p>
<?= sort_help('photo') ?>
<ul class="rows" data-sortable="reviews">
    <?php foreach ($reviews as $review): ?>
    <li class="row" data-id="<?= (int) $review['id'] ?>">
        <img class="row-thumb" src="/<?= e($review['image_path']) ?>" alt="" loading="lazy">
        <div class="row-body">
            <h3><a href="/admin/review?id=<?= (int) $review['id'] ?>"><?= e($review['couple']) ?></a></h3>
            <p><?= e($review['location']) ?>, <?= (int) $review['rating'] ?> <?= $review['rating'] == 1 ? 'star' : 'stars' ?></p>
            <p><span class="state<?= $review['is_visible'] ? '' : ' is-hidden' ?>"><?= $review['is_visible'] ? 'On website' : 'Hidden' ?></span></p>
        </div>
        <div class="controls"><?= sort_controls(true) ?></div>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php
admin_footer();
