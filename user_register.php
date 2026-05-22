<?php
require __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin/admin_dashboard.php' : 'user_dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    remember_old($_POST);

    if ($fullName === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = :username OR email = :email');
        $stmt->execute(['username' => $username, 'email' => $email]);

        if ($stmt->fetchColumn() > 0) {
            $error = 'Username or email is already registered.';
        } else {
            create_user([
                'full_name' => $fullName,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'role' => 'user',
            ]);

            clear_old();
            flash('success', 'User account registered. You can now log in.');
            redirect('user_login.php');
        }
    }
}

render_header('User Register', 'Create a warehouse user account only');
?>
<div class="hero">
    <div>
        <h1>User registration</h1>
        <p>This page creates warehouse user accounts only, keeping the admin and user paths separate.</p>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">Role</span><span class="value">User only</span></div>
        <div class="stat"><span class="muted">Password visibility</span><span class="value">Show / hide</span></div>
    </div>
</div>

<div class="card">
    <h2>Create user account</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="post" class="form-grid">
        <div class="form-group">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" value="<?php echo h(old('full_name')); ?>" required>
        </div>
        <div class="form-group">
            <label for="username">Username</label>
            <input id="username" name="username" value="<?php echo h(old('username')); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?php echo h(old('email')); ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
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
            <button type="submit">Register user</button>
            <a class="btn btn-secondary" href="user_login.php">Back to user login</a>
        </div>
    </form>
</div>
<script>
    document.querySelector('[data-toggle-password]').addEventListener('change', function () {
        const type = this.checked ? 'text' : 'password';
        document.getElementById('password').type = type;
        document.getElementById('confirm_password').type = type;
    });
</script>
<?php render_footer(); ?>
