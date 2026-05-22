<?php
require __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'user';
    redirect($role === 'admin' ? 'admin/admin_dashboard.php' : 'user_dashboard.php');
}

render_header('Login', 'Choose the account type you want to sign in with');
?>
<div class="hero">
    <div>
        <h1>Sign in</h1>
        <p>Admin and warehouse users now have separate login entry points so each group stays on its own path.</p>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">Admin access</span><span class="value">Separate login</span></div>
        <div class="stat"><span class="muted">User access</span><span class="value">Separate login</span></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Admin login</h2>
        <p class="help">Use the admin account to manage inbound shipment master records and audit user counting activity.</p>
        <p class="help">Default admin credentials are preloaded for first use.</p>
        <div class="actions">
            <a class="btn" href="admin/admin_login.php">Go to admin login</a>
        </div>
    </div>
    <div class="card">
        <h2>User login</h2>
        <p class="help">Use a warehouse user account to enter and manage your own counting records.</p>
        <div class="actions">
            <a class="btn" href="user_login.php">Go to user login</a>
        </div>
    </div>
</div>
<?php render_footer(); ?>
