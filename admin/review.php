<?php
// One review: /admin/review?id=3 edits it, /admin/review adds a new one.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';
require_login();

$id = isset($_GET['id']) ? (int) (is_string($_GET['id']) ? $_GET['id'] : 0) : null;
$review = $id === null ? null : find_row('reviews', $id);
$back = ['/admin/reviews', 'All reviews'];

if ($id !== null && !$review) {
    http_response_code(404);
    admin_header('Review not found', 'reviews', '', $back);
    echo '<p>This review has been deleted. Choose another from the list.</p>';
    admin_footer();
    exit;
}

$couple = $review['couple'] ?? '';
$location = $review['location'] ?? '';
$rating = (string) ($review['rating'] ?? '');
$message = $review['message'] ?? '';
$visible = (bool) ($review['is_visible'] ?? true);
$errors = [];

if (form_too_large()) {
    $errors['form'] = 'That photo is too large to send. Export a smaller copy and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $couple = posted('couple');
    $location = posted('location');
    $rating = posted('rating');
    $message = str_replace("\r\n", "\n", posted('message')); // so a new line counts as one character
    $visible = isset($_POST['visible']);

    if (!form_ok()) {
        $errors['form'] = FORM_EXPIRED;
    } else {
        $errors = review_problems($couple, $location, $rating, $message);
        $photoFile = posted_file('photo', $errors);
        if (!$review && !$photoFile && !isset($errors['photo'])) $errors['photo'] = 'Choose a photo of the couple.';
    }

    if (!$errors) {
        $photo = null; // saved by this request
        try {
            if ($photoFile) [$photo] = save_photo($photoFile, 'reviews', [1600]);
            $saved = review_save($id, [
                'couple' => $couple,
                'location' => $location,
                'rating' => $rating,
                'message' => $message,
                'image_path' => $photo ?? $review['image_path'],
                'is_visible' => $visible,
            ]);
            flash($review ? 'Saved' : 'Review added');
            redirect("/admin/review?id=$saved");
        } catch (Throwable $ex) {
            delete_upload($photo);
            if (!$ex instanceof UploadError) throw $ex;
            $errors['photo'] = $ex->getMessage();
        }
    }

    // A browser cannot keep a chosen file when the form comes back, so say it has to be chosen again
    if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !isset($errors['photo'])) $errors['photo'] = 'Choose this file again before saving.';
}

admin_header($review['couple'] ?? 'Add review', 'reviews', '', $back);
?>
<?php if ($review): ?>
<div class="editor-state">
    <?php if (!$review['is_visible']): ?>
    <span class="state is-hidden">Hidden</span>
    <?php else: ?>
    <span class="state">On website</span> &middot; <a href="/" target="_blank" rel="noopener">View on website</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<form class="form form-split panel" method="post" action="/admin/review<?= $review ? "?id=$id" : '' ?>" enctype="multipart/form-data" data-busy="Saving…">
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="notice is-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
    <div class="col">
    <?php
    text_field('couple', "Couple's names", $couple, $errors, 'maxlength="' . TITLE_MAX . '"');
    text_field('location', 'Wedding or shoot location', $location, $errors, 'maxlength="' . TITLE_MAX . '"');
    ?>
    <fieldset class="field<?= isset($errors['rating']) ? ' has-error' : '' ?>"<?= isset($errors['rating']) ? ' aria-describedby="rating-error"' : '' ?>>
        <legend>Star rating</legend>
        <?php if (isset($errors['rating'])): ?><p class="field-error" id="rating-error"><?= e($errors['rating']) ?></p><?php endif; ?>
        <div class="choices">
            <?php for ($stars = 1; $stars <= 5; $stars++): ?>
            <label><input type="radio" name="rating" value="<?= $stars ?>" required<?= $rating === (string) $stars ? ' checked' : '' ?>><span><?= $stars ?> <?= $stars === 1 ? 'star' : 'stars' ?></span></label>
            <?php endfor; ?>
        </div>
    </fieldset>
    <?php field_open('message', 'Their words', $errors); ?>
        <textarea id="message" name="message" maxlength="<?= REVIEW_MAX ?>" required<?= invalid_attributes('message', $errors) ?>><?= e($message) ?></textarea>
        <p class="help">No quotation marks needed. 2 to 4 sentences fits best.</p>
    </div>
    </div>
    <div class="col">
    <?php
    image_field('photo', 'Photo', $review['image_path'] ?? null, $errors, 'A portrait (tall) photo works best.');
    switch_field('visible', 'Show on website', $visible);
    ?>
    </div>
    <div class="actions"><button class="btn btn-primary">Save</button></div>
</form>

<?php if ($review): ?>
<section class="section panel danger-zone" aria-labelledby="delete-title">
    <h2 id="delete-title">Delete this review</h2>
    <p>To take it off your website but keep it here, turn off "Show on website" instead.</p>
    <button type="button" class="btn btn-danger" data-action="delete_review" data-params="<?= e(json_encode(['id' => $id])) ?>"
            data-confirm="<?= e("Delete the review from {$review['couple']}?") ?>"
            data-confirm-body="The review and its photo are removed from your website. This cannot be undone."
            data-confirm-label="Delete review" data-done="Review deleted" data-redirect="/admin/reviews">Delete review</button>
</section>
<?php endif; ?>
<?php
admin_footer();
