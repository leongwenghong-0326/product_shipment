<?php
require __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin/admin_dashboard.php' : 'user_dashboard.php');
}

render_header('Register', 'Choose the account type you want to create');
?>
<div class="hero">
    <div>
        <h1>Register</h1>
        <p>Admin accounts and warehouse user accounts now use separate registration pages.</p>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">Admin registration</span><span class="value">Separate page</span></div>
        <div class="stat"><span class="muted">User registration</span><span class="value">Separate page</span></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Admin access</h2>
        <p class="help">Admin accounts are preloaded. Use the default admin login instead.</p>
        <div class="actions">
            <a class="btn" href="admin/admin_login.php">Go to admin login</a>
        </div>
    </div>
    <div class="card">
        <h2>User registration</h2>
        <p class="help">Create a warehouse user account for counting records.</p>
        <div class="actions">
            <a class="btn" href="user_register.php">Go to user register</a>
        </div>
    </div>
</div>
<?php render_footer(); ?>
