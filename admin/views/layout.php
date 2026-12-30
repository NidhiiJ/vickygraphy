<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?= h($title) ?> | Vickygraphy admin</title>
	<link rel="icon" href="/favicon.ico">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700&family=Poppins:wght@400;500;600&display=swap">
	<link rel="stylesheet" href="<?= h(vg_asset('admin/assets/admin.css')) ?>">
	<script src="<?= h(vg_asset('assets/vendor/sortable/Sortable.min.js')) ?>" defer></script>
	<script src="<?= h(vg_asset('admin/assets/admin.js')) ?>" defer></script>
</head>
<body data-csrf="<?= h(vg_csrf()) ?>">
<?php if ($user): ?>
	<header class="bar">
		<a class="bar-logo" href="/admin/"><img src="/assets/img/logo/Secondary-Black.png" alt="Vickygraphy admin"></a>
		<nav class="bar-nav" aria-label="Admin">
			<a href="/admin/"<?= in_array($page, ['', 'project', 'film'], true) ? ' aria-current="page"' : '' ?>>Work page</a>
			<a href="<?= h(vg_url('highlights')) ?>"<?= $page === 'highlights' ? ' aria-current="page"' : '' ?>>Highlights</a>
			<a href="<?= h(vg_url('people')) ?>"<?= $page === 'people' ? ' aria-current="page"' : '' ?>>Logins</a>
		</nav>
		<div class="bar-end">
			<a href="/work" target="_blank" rel="noopener">View site</a>
			<form method="post"><?= vg_csrf_field() ?><button class="link" name="action" value="logout">Sign out</button></form>
		</div>
	</header>
<?php endif; ?>
	<main class="<?= $user ? 'page' : 'gate' ?>">
<?php if ($error): ?>
		<p class="notice notice-error" role="alert"><?= h($error) ?></p>
<?php endif; ?>
<?= $content ?>
	</main>
	<div class="toast" role="status" aria-live="polite" data-message="<?= h($flash) ?>"></div>
</body>
</html>
