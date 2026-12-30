		<img class="gate-logo" src="/assets/img/logo/Secondary-Black.png" alt="Vickygraphy">
		<h1>Sign in</h1>
		<form method="post" class="stack">
			<?= vg_csrf_field() ?>
			<label>Email
				<input type="email" name="email" value="<?= h(vg_param('email')) ?>" autocomplete="username" required autofocus>
			</label>
			<label>Password
				<input type="password" name="password" autocomplete="current-password" required>
			</label>
			<button class="button">Sign in</button>
		</form>
