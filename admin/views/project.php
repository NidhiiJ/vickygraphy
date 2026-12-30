		<p class="back"><a href="/admin/">Work page</a></p>
		<div class="head">
			<div>
				<h1><?= h($project['title']) ?></h1>
				<p><?php if (!$project['is_visible']): ?>Hidden from the site.<?php elseif (!$photos): ?>Not on the site yet. It appears once it has a photo.<?php else: ?>Showing on the site. <a href="/work-single.php?project=<?= h($project['slug']) ?>" target="_blank" rel="noopener">View project page</a><?php endif; ?></p>
			</div>
			<div class="head-actions">
				<form method="post"><?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $project['id'] ?>"><input type="hidden" name="type" value="project">
					<input type="hidden" name="show" value="<?= $project['is_visible'] ? 0 : 1 ?>">
					<button class="button button-quiet" name="action" value="visibility"><?= $project['is_visible'] ? 'Hide from site' : 'Show on site' ?></button>
				</form>
				<form method="post" data-confirm="Delete <?= h($project['title']) ?> and all its photos? This can't be undone."><?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
					<button class="button button-danger" name="action" value="project-delete">Delete project</button>
				</form>
			</div>
		</div>

		<form method="post" class="inline">
			<?= vg_csrf_field() ?>
			<input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
			<label>Name
				<input name="title" value="<?= h($project['title']) ?>" maxlength="150" required>
			</label>
			<button class="button button-quiet" name="action" value="project-save">Save name</button>
		</form>

		<h2>Photos</h2>
		<label class="drop" data-upload="<?= (int) $project['id'] ?>">
			<input type="file" accept="image/jpeg,image/png,image/webp" multiple>
			<strong>Add photos</strong>
			<span>Choose files or drop them here. JPG, PNG or WebP, up to 40 MB each. Large photos are resized for the web.</span>
		</label>
		<ul class="uploads" aria-live="polite"></ul>

		<ul class="sheet sheet-photos" data-sort="photos">
<?php foreach ($photos as $photo) { require __DIR__ . '/photo.php'; } ?>
		</ul>
