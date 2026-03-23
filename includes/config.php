<?php
// ── includes/config.php ──────────────────────────────────────
// Update these values to match your MySQL setup
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // ← change to your DB username
define('DB_PASS', '');              // ← change to your DB password
define('DB_NAME', 'shoply');
define('DB_PORT', 3306);

define('SITE_NAME', 'Shoply');
define('SITE_URL',  'http://localhost/shoply'); // ← adjust as needed

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                        DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:20px;color:#c0392b;">
                 <h2>Database Connection Failed</h2>
                 <p>' . htmlspecialchars($e->getMessage()) . '</p>
                 <p>Please check your database credentials in <code>includes/config.php</code>.</p>
                 </div>');
        }
    }
    return $pdo;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isLoggedIn() && !empty($_SESSION['is_admin']);
}

function requireLogin(string $redirect = 'login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit;
    }
}

function flash(string $key, string $msg = ''): string {
    if ($msg) {
        $_SESSION['flash'][$key] = $msg;
        return '';
    }
    $out = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $out;
}

function cartCount(): int {
    return array_sum($_SESSION['cart'] ?? []);
}
