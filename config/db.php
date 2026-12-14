<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/logger.php';

// LightningRoot — PostgreSQL connection
// Update these with your real credentials (or use environment variables in production).
try {
    $DB_HOST = required_env('DB_HOST');
    $DB_PORT = required_env('DB_PORT');
    $DB_NAME = required_env('DB_NAME');
    $DB_USER = required_env('DB_USER');
    $DB_PASS = required_env('DB_PASS');
} catch (RuntimeException $e) {
    app_log('error', 'Database configuration is incomplete', ['error' => $e->getMessage()]);
    http_response_code(500);
    die('Database configuration is incomplete.');
}

try {
    $pdo = new PDO(
        "pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME",
        $DB_USER,
        $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    app_log('error', 'Database connection failed', ['exception' => $e->getMessage()]);
    http_response_code(500);
    die('Database connection failed. Please try again later.');
}

// Keep existing installations compatible with account activation controls.
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'active'");
    $pdo->exec('ALTER TABLE users ALTER COLUMN name TYPE VARCHAR(161)');
    $pdo->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS first_name VARCHAR(80)');
    $pdo->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS last_name VARCHAR(80)');
    $pdo->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS mobile_number VARCHAR(20)');
    $pdo->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS must_change_password BOOLEAN NOT NULL DEFAULT FALSE');
    $pdo->exec("
        UPDATE users
        SET first_name = left(COALESCE(NULLIF(trim(first_name), ''), NULLIF(split_part(trim(name), ' ', 1), ''), 'User'), 80),
            last_name = left(COALESCE(NULLIF(trim(last_name), ''), NULLIF(trim(regexp_replace(trim(name), '^\\S+\\s*', '')), ''), ''), 80)
        WHERE first_name IS NULL OR trim(first_name) = ''
           OR last_name IS NULL
    ");
    $duplicateEmails = $pdo->query('
        SELECT 1 FROM users GROUP BY lower(email) HAVING COUNT(*) > 1 LIMIT 1
    ')->fetchColumn();
    if (!$duplicateEmails) {
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email_lower ON users (lower(email))');
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_mobile_number ON users (mobile_number) WHERE mobile_number IS NOT NULL');
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_ai_credentials (
            user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
            provider VARCHAR(40) NOT NULL,
            encrypted_api_key TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT NOW()
        )
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_reset_tokens (
            user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
            token_hash CHAR(64) NOT NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT NOW(),
            expires_at TIMESTAMP NOT NULL
        )
    ");
} catch (PDOException $e) {
    app_log('error', 'Could not ensure user profile columns exist', ['exception' => $e->getMessage()]);
    http_response_code(500);
    die('Database migration failed. Please try again later.');
}

// Simple activity logger used across the site
function log_activity(PDO $pdo, ?int $userId, string $action, array $meta = []): void {
    $stmt = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta, ip_address) VALUES (:uid, :action, :meta, :ip)');
    $stmt->execute([
        ':uid' => $userId,
        ':action' => $action,
        ':meta' => json_encode($meta),
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}
