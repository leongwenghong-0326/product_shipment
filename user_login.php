<?php
require __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin/admin_dashboard.php' : 'user_dashboard.php');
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
        } elseif (($user['role'] ?? '') !== 'user') {
            $error = 'This login page is for warehouse users only.';
        } else {
            login_user($user);
            clear_old();
            flash('success', 'Welcome back, ' . $user['full_name'] . '.');
            redirect('user_dashboard.php');
        }
    }
}

render_header('User Login', 'Sign in with a warehouse user account');
?>
<div class="hero">
    <div>
        <h1>User login</h1>
        <p>Warehouse users enter their own counting records and only manage the data they created.</p>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">Password control</span><span class="value">Show / hide</span></div>
        <div class="stat"><span class="muted">Access</span><span class="value">User only</span></div>
    </div>
</div>

<div class="card">
    <h2>User access</h2>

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
            <a class="btn btn-secondary" href="user_register.php">Register as user</a>
            <a class="btn btn-secondary" href="forgot_password.php">Forgot password</a>
        </div>
    </form>
</div>
<script>
    document.querySelector('[data-toggle-password]').addEventListener('change', function () {
        document.getElementById('password').type = this.checked ? 'text' : 'password';
    });
</script>
<?php render_footer(); ?>
