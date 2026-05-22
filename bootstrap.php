<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'product_shipment');
define('DB_USER', 'root');
define('DB_PASS', 'Hong2007');

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    return $pdo;
}

function ensure_default_admin(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $loaded = true;

    $countStmt = db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    if ((int) $countStmt->fetchColumn() > 0) {
        return;
    }

    $stmt = db()->prepare('INSERT INTO users (full_name, username, email, password, role, created_at, updated_at) VALUES (:full_name, :username, :email, :password, :role, NOW(), NOW())');
    $stmt->execute([
        'full_name' => 'Default Admin',
        'username' => 'admin',
        'email' => 'admin@local.test',
        'password' => password_hash('Admin@123', PASSWORD_DEFAULT),
        'role' => 'admin',
    ]);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function app_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $directory = rtrim(dirname($scriptName), '/');

    if (basename($directory) === 'admin') {
        return rtrim(dirname($directory), '/');
    }

    return $directory;
}

function app_url(string $path): string
{
    $basePath = app_base_path();

    return ($basePath === '' ? '' : $basePath) . '/' . ltrim($path, '/');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_role(string $role): void
{
    $user = current_user();

    if ($user === null || ($user['role'] ?? '') !== $role) {
        redirect('login.php');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $value = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $value;
}

function old(string $key, string $default = ''): string
{
    return $_SESSION['old'][$key] ?? $default;
}

function remember_old(array $values): void
{
    $_SESSION['old'] = $values;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function login_user(array $user): void
{
    $_SESSION['user'] = [
        'id' => $user['id'],
        'full_name' => $user['full_name'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function generate_token(int $length = 32): string
{
    return bin2hex(random_bytes((int) ceil($length / 2)));
}

function find_user_by_login(string $login): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1');
    $stmt->execute([
        'username' => $login,
        'email' => $login,
    ]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function find_user_by_email_or_username(string $value): ?array
{
    return find_user_by_login($value);
}

function create_user(array $data): int
{
    $stmt = db()->prepare('INSERT INTO users (full_name, username, email, password, role, created_at, updated_at) VALUES (:full_name, :username, :email, :password, :role, NOW(), NOW())');
    $stmt->execute([
        'full_name' => $data['full_name'],
        'username' => $data['username'],
        'email' => $data['email'],
        'password' => password_hash($data['password'], PASSWORD_DEFAULT),
        'role' => $data['role'],
    ]);

    return (int) db()->lastInsertId();
}

function authenticate_user(string $login, string $password): ?array
{
    $user = find_user_by_login($login);

    if (!$user || !password_verify($password, $user['password'])) {
        return null;
    }

    return $user;
}

function create_reset_token(string $login): ?array
{
    $user = find_user_by_login($login);

    if (!$user) {
        return null;
    }

    $token = generate_token(32);
    $expires = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:s');

    $stmt = db()->prepare('UPDATE users SET reset_token = :token, reset_expires = :expires, updated_at = NOW() WHERE id = :id');
    $stmt->execute([
        'token' => $token,
        'expires' => $expires,
        'id' => $user['id'],
    ]);

    return [
        'user' => $user,
        'token' => $token,
        'expires' => $expires,
    ];
}

function find_user_by_reset_token(string $token): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE reset_token = :token AND reset_expires > NOW() LIMIT 1');
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function update_password_for_user(int $userId, string $password): void
{
    $stmt = db()->prepare('UPDATE users SET password = :password, reset_token = NULL, reset_expires = NULL, updated_at = NOW() WHERE id = :id');
    $stmt->execute([
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'id' => $userId,
    ]);
}

function inbound_status(array $shipment): array
{
    $countedQuantity = $shipment['total_counted_quantity'] ?? null;
    $hasCount = !empty($shipment['count_record_id']);
    $matches = $hasCount && ((string) $countedQuantity === (string) $shipment['total_product_quantity']);

    return [
        'has_count' => $hasCount,
        'matches' => $matches,
        'count_label' => $hasCount ? 'Counted' : 'Not counted yet',
        'count_class' => $hasCount ? 'dot-green' : 'dot-red',
        'qty_label' => $hasCount ? ($matches ? 'Quantity matches' : 'Quantity mismatch') : 'No comparison yet',
        'qty_class' => $hasCount ? ($matches ? 'dot-blue' : 'dot-orange') : 'dot-red',
    ];
}

function render_header(string $title, string $subtitle = ''): void
{
    $user = current_user();
    $userName = $user['full_name'] ?? 'Guest';
    $role = $user['role'] ?? 'visitor';
    $flashSuccess = flash('success');
    $flashError = flash('error');
    $path = basename($_SERVER['PHP_SELF'] ?? '');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . '</title>';
    echo '<link rel="stylesheet" href="' . h(app_url('style.css')) . '">';
    echo '</head><body>';
    echo '<div class="page-shell">';
    echo '<header class="topbar">';
    echo '<div><div class="brand">Product Inbound Shipment Counting Record</div><div class="subtitle">' . h($subtitle) . '</div></div>';
    echo '<nav class="nav">';
    if (is_logged_in()) {
        echo '<span class="nav-chip">' . h($userName) . ' · ' . h(strtoupper($role)) . '</span>';
        if ($role === 'admin') {
            echo '<a href="' . h(app_url('admin/admin_dashboard.php')) . '"' . ($path === 'admin_dashboard.php' ? ' class="active"' : '') . '>Admin</a>';
        } else {
            echo '<a href="' . h(app_url('user_dashboard.php')) . '"' . ($path === 'user_dashboard.php' ? ' class="active"' : '') . '>User</a>';
        }
        echo '<a href="' . h(app_url('logout.php')) . '">Logout</a>';
    } else {
        echo '<a href="' . h(app_url('admin/admin_login.php')) . '">Admin Login</a><a href="' . h(app_url('user_login.php')) . '">User Login</a><a href="' . h(app_url('user_register.php')) . '">User Register</a><a href="' . h(app_url('forgot_password.php')) . '">Forgot Password</a>';
    }
    echo '</nav></header>';

    if ($flashSuccess) {
        echo '<div class="alert alert-success">' . h($flashSuccess) . '</div>';
    }
    if ($flashError) {
        echo '<div class="alert alert-error">' . h($flashError) . '</div>';
    }

    echo '<main class="content">';
}

function render_footer(): void
{
    clear_old();
    echo '</main></div></body></html>';
}

function filter_clause(array &$params, string $alias = 's'): string
{
    $clauses = [];

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $clauses[] = "({$alias}.product_name LIKE :search_name OR {$alias}.inbound_shipment_number LIKE :search_number)";
        $params['search_name'] = '%' . $search . '%';
        $params['search_number'] = '%' . $search . '%';
    }

    $filter = $_GET['filter'] ?? '';
    if ($filter === 'today') {
        $clauses[] = "DATE({$alias}.inbound_date) = CURDATE()";
    } elseif ($filter === 'daily') {
        $clauses[] = "DATE({$alias}.created_at) = CURDATE()";
    } elseif ($filter === 'past7') {
        $clauses[] = "DATE({$alias}.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    }

    return $clauses ? 'WHERE ' . implode(' AND ', $clauses) : '';
}

ensure_default_admin();
