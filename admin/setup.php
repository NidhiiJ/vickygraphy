<?php
// Run once: creates the tables and the login, and copies the existing website content into the database.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/import.php';

function is_set_up(): bool {
    try {
        return db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (PDOException $ex) {
        if ($ex->getCode() === '42S02') return false; // no tables yet
        throw $ex;
    }
}

try {
    $done = is_set_up();
} catch (PDOException $ex) {
    error_log('Setup: ' . $ex->getMessage());
    http_response_code(503);
    admin_header('Set up');
    echo '<p class="notice is-error" role="alert">The database did not answer. Check the details in config.php, then reload this page.</p>';
    admin_footer();
    exit;
}

if ($done) {
    http_response_code(403);
    admin_header('Already set up');
    echo '<p>This admin already has a login.</p><p><a class="btn btn-primary" href="/admin/login">Go to log in</a></p>';
    admin_footer();
    exit;
}

$errors = [];
$username = posted('username');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $setupKey = (string) (load_config()['setup_key'] ?? '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!form_ok()) {
        $errors['form'] = FORM_EXPIRED;
    } else {
        if ($setupKey === '' || !hash_equals($setupKey, posted('key'))) $errors['key'] = 'That setup key is not right. It is the setup_key line in config.php.';
        if ($username === '' || mb_strlen($username) > 60) $errors['username'] = 'Choose a username of up to 60 characters.';
        if ($problem = password_problem($password)) $errors['password'] = $problem;
    }
    if (!$errors) {
        create_schema();
        if (!has_content()) run_import();
        create_user($username, $password);
        flash('Your admin is ready. Log in with your new password.');
        redirect('/admin/login');
    }
}

/** One labelled input with its error message. */
function setup_field(string $name, string $label, string $type, string $value, array $errors, string $help = '', string $extra = ''): void {
    $error = $errors[$name] ?? '';
    ?>
    <div class="field<?= $error ? ' has-error' : '' ?>">
        <label for="<?= $name ?>"><?= e($label) ?></label>
        <?php if ($error): ?><p class="field-error" id="<?= $name ?>-error"><?= e($error) ?></p><?php endif; ?>
        <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= e($value) ?>" required <?= $extra ?><?= $error ? " aria-invalid=\"true\" aria-describedby=\"$name-error\"" : '' ?>>
        <?php if ($help): ?><p class="help"><?= e($help) ?></p><?php endif; ?>
    </div>
    <?php
}

admin_header('Set up your admin');
?>
<p class="lead">Do this once. It creates your login and brings in the photos and films already on your website.</p>
<form class="form" method="post" data-busy="Setting up…">
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="notice is-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
    <?php
    setup_field('key', 'Setup key', 'password', '', $errors, 'The person who installed the website has it.', 'autocomplete="off"');
    setup_field('username', 'Choose a username', 'text', $username, $errors, '', 'autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="60"');
    setup_field('password', 'Choose a password', 'password', '', $errors, 'At least ' . PASSWORD_MIN_LENGTH . ' characters. A few unrelated words are easy to remember.', 'autocomplete="new-password"');
    ?>
    <div class="actions"><button class="btn btn-primary">Set up</button></div>
</form>
<?php
admin_footer();
