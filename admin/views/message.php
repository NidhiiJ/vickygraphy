		<h1><?= h($title) ?></h1>
		<p><?= h($text) ?></p>
<?php if ($user): ?>
		<p><a href="/admin/">Go to the Work page</a></p>
<?php endif; ?>
