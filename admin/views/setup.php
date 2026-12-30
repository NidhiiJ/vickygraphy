		<img class="gate-logo" src="/assets/img/logo/Secondary-Black.png" alt="Vickygraphy">
		<h1><?= h($title) ?></h1>
		<p>This creates your login and copies the current projects and films into the database. It works once.</p>
		<form method="post" class="stack">
			<?= vg_csrf_field() ?>
			<label>Setup key
				<input type="password" name="key" autocomplete="off" required>
			</label>
			<label>Your name
				<input name="name" value="<?= h(vg_param('name')) ?>" autocomplete="name" maxlength="100" required>
			</label>
			<label>Email
				<input type="email" name="email" value="<?= h(vg_param('email')) ?>" autocomplete="username" required>
			</label>
			<label>Password
				<input type="password" name="password" autocomplete="new-password" minlength="<?= VG_MIN_PASSWORD ?>" aria-describedby="pw" required>
				<small id="pw">At least <?= VG_MIN_PASSWORD ?> characters.</small>
			</label>
			<button class="button">Create login</button>
		</form>
