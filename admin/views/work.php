		<div class="head">
			<div>
				<h1>Work page</h1>
				<p>Tiles appear here in the same order as on the site. Drag one to move it, or open it to edit.</p>
			</div>
			<div class="head-actions">
				<button class="button" type="button" data-open="add-project">Add project</button>
				<a class="button button-quiet" href="<?= h(vg_url('film')) ?>">Add film</a>
			</div>
		</div>

		<dialog id="add-project" aria-labelledby="add-project-title">
			<form method="post" class="stack">
				<?= vg_csrf_field() ?>
				<h2 id="add-project-title">Add project</h2>
				<label>Name
					<input name="title" maxlength="150" placeholder="Jaipur" required>
				</label>
				<div class="row">
					<button class="button" name="action" value="project-create">Add project</button>
					<button class="button button-quiet" type="button" data-close>Cancel</button>
				</div>
			</form>
		</dialog>

<?php if (!$tiles): ?>
		<p class="empty">No projects or films yet. Add a project to start the page.</p>
<?php endif; ?>
		<ul class="sheet" data-sort="grid">
<?php foreach ($tiles as $tile): ?>
			<li class="frame<?= $tile['is_visible'] ? '' : ' is-hidden' ?>" data-item="<?= h($tile['type'] . '-' . $tile['id']) ?>">
				<a class="frame-link" href="<?= h(vg_url($tile['type'], ['id' => $tile['id']])) ?>">
					<span class="frame-picture"><?php if ($tile['image']): ?><img src="<?= h(vg_thumb($tile['image'])) ?>" loading="lazy" alt="" draggable="false"><?php endif; ?></span>
					<span class="frame-name"><?= h($tile['title']) ?></span>
					<span class="frame-note"><?php
						if ($tile['type'] === 'film') {
							$note = 'Film';
						} elseif (!$tile['photo_count']) {
							$note = 'No photos, so not on the site yet';
						} else {
							$note = $tile['photo_count'] . ($tile['photo_count'] == 1 ? ' photo' : ' photos');
						}
						echo h($tile['is_visible'] ? $note : "Hidden. $note");
					?></span>
				</a>
				<?php $moveName = $tile['title']; require __DIR__ . '/move.php'; ?>
			</li>
<?php endforeach; ?>
		</ul>
