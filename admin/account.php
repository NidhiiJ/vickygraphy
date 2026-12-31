<?php
require __DIR__ . '/_layout.php';
$user = require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typed = fn(string $name) => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    if (!form_ok()) {
        $errors['form'] = FORM_EXPIRED;
    } elseif ($typed('new') !== $typed('repeat')) {
        $errors['repeat'] = 'The two new passwords do not match. Type them again.';
    } else {
        $problem = change_password($user['id'], $typed('current'), $typed('new'));
        if ($problem === null) {
            flash('Password changed');
            redirect('/admin/account');
        }
        $errors[password_problem($typed('new')) === $problem ? 'new' : 'current'] = $problem;
    }
}

$fields = [
    'current' => ['Current password', 'current-password', ''],
    'new' => ['New password', 'new-password', 'At least ' . PASSWORD_MIN_LENGTH . ' characters. A few unrelated words are easy to remember.'],
    'repeat' => ['New password again', 'new-password', ''],
];

admin_header('Account', 'account');
?>
<form class="form panel narrow" method="post" data-busy="Saving…">
    <h2>Change password</h2>
    <p class="lead">You are logged in as <strong><?= e($user['username']) ?></strong>.</p>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="notice is-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
    <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden readonly>
    <?php foreach ($fields as $name => [$label, $autocomplete, $help]): $error = $errors[$name] ?? ''; ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <label for="<?= $name ?>"><?= $label ?></label>
        <?php if ($error): ?><p class="field-error" id="<?= $name ?>-error"><?= e($error) ?></p><?php endif; ?>
        <input id="<?= $name ?>" name="<?= $name ?>" type="password" autocomplete="<?= $autocomplete ?>" required<?= $error ? " autofocus aria-invalid=\"true\" aria-describedby=\"$name-error\"" : '' ?>>
        <?php if ($help): ?><p class="help"><?= e($help) ?></p><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <div class="actions"><button class="btn btn-primary">Change password</button></div>
</form>
<?php
admin_footer();
