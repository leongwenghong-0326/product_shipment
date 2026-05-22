<?php
require __DIR__ . '/../bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin_dashboard.php' : '../user_dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    remember_old($_POST);

    if ($login === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } else {
        $user = authenticate_user($login, $password);

        if (!$user) {
            $error = 'Invalid login credentials.';
        } elseif (($user['role'] ?? '') !== 'admin') {
            $error = 'This login page is for admin accounts only.';
        } else {
            login_user($user);
            clear_old();
            flash('success', 'Welcome back, ' . $user['full_name'] . '.');
            redirect('admin_dashboard.php');
        }
    }
}

render_header('Admin Login', 'Sign in with an admin account');
?>
<div class="hero">
    <div>
        <h1>Admin login</h1>
        <p>Admins manage shipment master data, review all counting records, and check quantity mismatches.</p>
        <p class="help">Default admin account: username <strong>admin</strong>, password <strong>Admin@123</strong>.</p>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">Password control</span><span class="value">Show / hide</span></div>
        <div class="stat"><span class="muted">Access</span><span class="value">Admin only</span></div>
    </div>
</div>

<div class="card">
    <h2>Admin access</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="post" class="form-grid">
        <div class="form-group" style="grid-column: 1 / -1;">
            <label for="login">Username or email</label>
            <input id="login" name="login" value="<?php echo h(old('login')); ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
        </div>
        <div class="form-group" style="align-self: end;">
            <label class="password-toggle"><input type="checkbox" data-toggle-password> Show password</label>
        </div>
        <div class="actions" style="grid-column: 1 / -1;">
            <button type="submit">Login</button>
            <a class="btn btn-secondary" href="../forgot_password.php">Forgot password</a>
        </div>
    </form>
</div>
<script>
    document.querySelector('[data-toggle-password]').addEventListener('change', function () {
        document.getElementById('password').type = this.checked ? 'text' : 'password';
    });
</script>
<?php render_footer(); ?>
