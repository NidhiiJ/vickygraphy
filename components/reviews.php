<?php
$reviews = require BASE_PATH . '/website-data/review-data.php';
?>
<!-- REVIEWS START -->
<section class="reviews-section" aria-label="Reviews from our couples">
	<h2 class="preview-text reviews-heading">
		<span class="reviews-line"><span class="small">kind</span> <span class="big">words</span></span>
		<span class="reviews-line no-sm"><span class="small">from our</span> <span class="big">couples</span></span>
	</h2>

	<div class="reviews-frame">
		<div class="reviews-stage" aria-live="polite">
			<?php foreach ($reviews as $review): ?>
			<figure class="review">
				<div class="review-image">
					<img src="<?= htmlspecialchars($review['image']) ?>" loading="lazy" alt="<?= htmlspecialchars($review['couple']) ?>">
				</div>
				<div class="review-body">
					<div class="review-stars" role="img" aria-label="Rated <?= (int) $review['rating'] ?> out of 5">
						<?php for ($star = 1; $star <= 5; $star++): ?>
						<i class="<?= $star <= $review['rating'] ? 'fa-solid' : 'fa-regular' ?> fa-star" aria-hidden="true"></i>
						<?php endfor; ?>
					</div>
					<blockquote class="review-message">&ldquo;<?= htmlspecialchars($review['message']) ?>&rdquo;</blockquote>
					<figcaption class="review-author">
						<span class="review-couple"><?= htmlspecialchars($review['couple']) ?></span>
						<span class="review-location"><?= htmlspecialchars($review['location']) ?></span>
					</figcaption>
				</div>
			</figure>
			<?php endforeach; ?>
		</div>

		<div class="reviews-nav">
			<button type="button" class="reviews-arrow reviews-prev" aria-label="Previous review"></button>
			<span class="reviews-count">01 / <?= str_pad((string) count($reviews), 2, '0', STR_PAD_LEFT) ?></span>
			<button type="button" class="reviews-arrow reviews-next" aria-label="Next review"></button>
		</div>
	</div>
</section>
<!-- REVIEWS END -->
