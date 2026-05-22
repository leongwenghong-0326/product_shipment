<?php
require __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin/admin_dashboard.php' : 'user_dashboard.php');
}

$message = '';
$error = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    remember_old($_POST);

    if ($login === '') {
        $error = 'Enter your username or email address.';
    } else {
        $result = create_reset_token($login);

        if (!$result) {
            $error = 'No account was found for that login.';
        } else {
            clear_old();
            $message = 'A reset token has been generated. In this local app, the reset link is shown below.';
            $resetLink = 'reset_password.php?token=' . urlencode($result['token']);
        }
    }
}

render_header('Forgot Password', 'Generate a password reset token for a local workflow');
?>
<div class="card">
    <h2>Forgot password</h2>
    <p class="help">This local app does not send email. It generates a secure token and displays the reset link on screen.</p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?php echo h($message); ?></div>
        <div class="badge"><a class="link-muted" href="<?php echo h($resetLink); ?>"><?php echo h($resetLink); ?></a></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="post" class="form-grid">
        <div class="form-group" style="grid-column: 1 / -1;">
            <label for="login">Username or email</label>
            <input id="login" name="login" value="<?php echo h(old('login')); ?>" required>
        </div>
        <div class="actions" style="grid-column: 1 / -1;">
            <button type="submit">Create reset link</button>
            <a class="btn btn-secondary" href="login.php">Back to login</a>
        </div>
    </form>
</div>
<?php render_footer(); ?>
