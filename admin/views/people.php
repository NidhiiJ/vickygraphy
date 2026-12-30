		<div class="head">
			<div>
				<h1>Logins</h1>
				<p>Everyone here can edit the whole site and manage logins.</p>
			</div>
		</div>
		<ul class="people">
<?php foreach ($people as $person): ?>
			<li>
				<span><strong><?= h($person['name']) ?></strong><?= $person['id'] === $user['id'] ? ' (you)' : '' ?><br><?= h($person['email']) ?></span>
<?php if ($person['id'] !== $user['id']): ?>
				<form method="post" data-confirm="Remove the login for <?= h($person['name']) ?>?"><?= vg_csrf_field() ?>
					<input type="hidden" name="id" value="<?= (int) $person['id'] ?>">
					<button class="button button-danger" name="action" value="person-remove">Remove</button>
				</form>
<?php endif; ?>
			</li>
<?php endforeach; ?>
		</ul>
		<div class="columns">
			<section>
				<h2>Add a login</h2>
				<form method="post" class="stack">
					<?= vg_csrf_field() ?>
					<label>Name <input name="name" value="<?= h(vg_param('name')) ?>" maxlength="100" autocomplete="off" required></label>
					<label>Email <input type="email" name="email" value="<?= h(vg_param('email')) ?>" autocomplete="off" required></label>
					<label>Temporary password
						<input type="password" name="password" autocomplete="new-password" minlength="<?= VG_MIN_PASSWORD ?>" aria-describedby="temp-help" required>
						<small id="temp-help">At least <?= VG_MIN_PASSWORD ?> characters. They can change it here after signing in.</small>
					</label>
					<button class="button" name="action" value="person-add">Add login</button>
				</form>
			</section>
			<section>
				<h2>Change your password</h2>
				<form method="post" class="stack">
					<?= vg_csrf_field() ?>
					<label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
					<label>New password
						<input type="password" name="password" autocomplete="new-password" minlength="<?= VG_MIN_PASSWORD ?>" aria-describedby="new-help" required>
						<small id="new-help">At least <?= VG_MIN_PASSWORD ?> characters.</small>
					</label>
					<button class="button" name="action" value="password-change">Change password</button>
				</form>
			</section>
		</div>
