		<p class="back"><a href="/admin/">Work page</a></p>
		<div class="head">
			<div>
				<h1><?= h($title) ?></h1>
<?php if ($film): ?>
				<p><?= $film['is_visible'] ? 'Showing on the site.' : 'Hidden from the site.' ?></p>
<?php endif; ?>
			</div>
<?php if ($film): ?>
			<div class="head-actions">
				<form method="post"><?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $film['id'] ?>"><input type="hidden" name="type" value="film">
					<input type="hidden" name="show" value="<?= $film['is_visible'] ? 0 : 1 ?>">
					<button class="button button-quiet" name="action" value="visibility"><?= $film['is_visible'] ? 'Hide from site' : 'Show on site' ?></button>
				</form>
				<form method="post" data-confirm="Delete <?= h($film['title']) ?>? This can't be undone."><?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $film['id'] ?>">
					<button class="button button-danger" name="action" value="film-delete">Delete film</button>
				</form>
			</div>
<?php endif; ?>
		</div>

		<form method="post" enctype="multipart/form-data" class="stack film-form">
			<?= vg_csrf_field() ?>
			<input type="hidden" name="id" value="<?= (int) ($film['id'] ?? 0) ?>">
			<label>Name
				<input name="title" value="<?= h($error ? vg_param('title') : $film['title'] ?? '') ?>" maxlength="150" aria-describedby="name-help" required>
				<small id="name-help">For your own reference. Visitors don't see it.</small>
			</label>
			<label>Video link
				<input type="url" name="link" value="<?= h($error ? vg_param('link') : $film['embed_url'] ?? '') ?>" aria-describedby="link-help" required>
				<small id="link-help">A Google Drive, YouTube or Vimeo link. On Drive, set sharing to "Anyone with the link".</small>
			</label>
			<label>Cover picture
<?php if ($film): ?>
				<img class="poster" src="<?= h(vg_thumb($film['poster_path'])) ?>" alt="Current cover">
<?php endif; ?>
				<input type="file" name="poster" accept="image/jpeg,image/png,image/webp" aria-describedby="poster-help"<?= $film ? '' : ' required' ?>>
				<small id="poster-help"><?= $film ? 'Choose a file only to replace the current cover.' : 'JPG, PNG or WebP, up to 40 MB.' ?></small>
			</label>
			<button class="button" name="action" value="film-save"><?= $film ? 'Save film' : 'Add film' ?></button>
		</form>
