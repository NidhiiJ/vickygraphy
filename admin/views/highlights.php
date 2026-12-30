		<div class="head">
			<div>
				<h1>Highlights</h1>
				<p>Choose the work that gets the most attention. Drag to change the order.</p>
			</div>
		</div>
<?php
$lists = [
	['home', 'project', 'Homepage work preview', 'The sliding pictures on the homepage. To change a picture, open the project.', $projects, 'on_home', 'Add a project'],
	['featured', 'film', 'Featured Films', 'The large films at the top of the Work page.', $films, 'is_featured', 'Add a film'],
];
foreach ($lists as [$list, $type, $heading, $help, $rows, $flag, $addLabel]):
	$on = array_filter($rows, fn($r) => $r[$flag]);
	$off = array_filter($rows, fn($r) => !$r[$flag]);
	usort($off, fn($a, $b) => strnatcasecmp($a['title'], $b['title']));
?>
		<section>
			<h2><?= h($heading) ?></h2>
			<p><?= h($help) ?></p>
<?php if (!$on): ?>
			<p class="empty">Nothing here yet, so this part of the page is empty.</p>
<?php endif; ?>
			<ul class="sheet" data-sort="<?= $list ?>">
<?php foreach ($on as $row): ?>
				<li class="frame<?= $row['is_visible'] ? '' : ' is-hidden' ?>" data-item="<?= $type ?>-<?= (int) $row['id'] ?>">
					<a class="frame-link" href="<?= h(vg_url($type, ['id' => $row['id']])) ?>">
						<span class="frame-picture"><?php if ($row['image']): ?><img src="<?= h(vg_thumb($row['image'])) ?>" loading="lazy" alt="" draggable="false"><?php endif; ?></span>
						<span class="frame-name"><?= h($row['title']) ?></span>
<?php if (!$row['is_visible']): ?>
						<span class="frame-note">Hidden from the site</span>
<?php endif; ?>
					</a>
					<form method="post" class="frame-tools"><?= vg_csrf_field() ?>
						<input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><input type="hidden" name="list" value="<?= $list ?>">
						<button class="chip" name="action" value="highlight" aria-label="Remove <?= h($row['title']) ?>">Remove</button>
					</form>
					<?php $moveName = $row['title']; require __DIR__ . '/move.php'; ?>
				</li>
<?php endforeach; ?>
			</ul>
<?php if ($off): ?>
			<form method="post" class="inline"><?= vg_csrf_field() ?>
				<input type="hidden" name="list" value="<?= $list ?>"><input type="hidden" name="on" value="1">
				<label><?= h($addLabel) ?>
					<select name="id">
<?php foreach ($off as $row): ?>
						<option value="<?= (int) $row['id'] ?>"><?= h($row['title']) ?></option>
<?php endforeach; ?>
					</select>
				</label>
				<button class="button button-quiet" name="action" value="highlight">Add</button>
			</form>
<?php endif; ?>
		</section>
<?php endforeach; ?>
