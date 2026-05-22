<?php
require __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin/admin_dashboard.php' : 'user_dashboard.php');
}

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$error = '';
$success = '';
$user = $token !== '' ? find_user_by_reset_token($token) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$user) {
        $error = 'This reset token is invalid or expired.';
    } elseif ($password === '' || $confirmPassword === '') {
        $error = 'Please fill in both password fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        update_password_for_user((int) $user['id'], $password);
        flash('success', 'Password updated successfully. You can log in now.');
        redirect('login.php');
    }
}

render_header('Reset Password', 'Choose a new password for your account');
?>
<div class="card">
    <h2>Reset password</h2>
    <p class="help">Use the token generated from the forgot password page to set a new password.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <?php if (!$user && $token !== ''): ?>
        <div class="alert alert-error">The link is invalid or has expired.</div>
    <?php elseif ($user): ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="token" value="<?php echo h($token); ?>">
            <div class="form-group">
                <label for="password">New password</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm password</label>
                <input id="confirm_password" type="password" name="confirm_password" required>
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label class="password-toggle"><input type="checkbox" data-toggle-password> Show password</label>
            </div>
            <div class="actions" style="grid-column: 1 / -1;">
                <button type="submit">Update password</button>
                <a class="btn btn-secondary" href="login.php">Back to login</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<script>
    const toggle = document.querySelector('[data-toggle-password]');
    if (toggle) {
        toggle.addEventListener('change', function () {
            const type = this.checked ? 'text' : 'password';
            document.getElementById('password').type = type;
            document.getElementById('confirm_password').type = type;
        });
    }
</script>
<?php render_footer(); ?>
