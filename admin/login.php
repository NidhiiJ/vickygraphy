<?php
require __DIR__ . '/_layout.php';

$error = '';
$username = posted('username');
if (current_user()) redirect('/admin/');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!form_ok()) {
        $error = FORM_EXPIRED;
    } else {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $result = attempt_login($username, $password, $_SERVER['REMOTE_ADDR'] ?? '');
        if ($result === 'ok') redirect('/admin/');
        $error = $result === 'locked'
            ? 'Too many wrong tries. Wait ' . LOGIN_WINDOW_MINUTES . ' minutes, then try again.'
            : 'That username and password do not match. Check for typos and try again.';
    }
}

admin_header('Log in');
?>
<form class="form" method="post" data-busy="Logging in…">
    <?= csrf_field() ?>
    <?php if ($error): ?><p class="notice is-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required<?= $username === '' ? ' autofocus' : '' ?>>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required<?= $username !== '' ? ' autofocus' : '' ?>>
    </div>
    <div class="actions"><button class="btn btn-primary">Log in</button></div>
</form>
<?php
admin_footer();
