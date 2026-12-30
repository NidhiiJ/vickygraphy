			<li class="frame" data-item="photo-<?= (int) $photo['id'] ?>">
				<a class="frame-link" href="/<?= h(str_replace('%2F', '/', rawurlencode($photo['path']))) ?>" target="_blank" rel="noopener" aria-label="Open photo full size">
					<span class="frame-picture"><img src="<?= h(vg_thumb($photo['path'])) ?>" loading="lazy" alt="" draggable="false"></span>
				</a>
				<form method="post" action="<?= h(vg_url('project', ['id' => $project['id']])) ?>" class="frame-tools">
					<?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $photo['id'] ?>">
					<input type="hidden" name="action" value="photo-use">
					<button class="chip" name="as" value="cover"<?= $photo['path'] === $project['cover_path'] ? ' disabled' : '' ?>><?= $photo['path'] === $project['cover_path'] ? 'Cover' : 'Make cover' ?></button>
<?php if ($project['on_home']): ?>
					<button class="chip" name="as" value="home"<?= $photo['path'] === $project['home_path'] ? ' disabled' : '' ?>><?= $photo['path'] === $project['home_path'] ? 'On homepage' : 'Use on homepage' ?></button>
<?php endif; ?>
				</form>
				<form method="post" action="<?= h(vg_url('project', ['id' => $project['id']])) ?>" class="frame-tools" data-confirm="Delete this photo? This can't be undone.">
					<?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $photo['id'] ?>">
					<button class="chip chip-danger" name="action" value="photo-delete">Delete</button>
				</form>
				<?php $moveName = 'photo'; require __DIR__ . '/move.php'; ?>
			</li>
