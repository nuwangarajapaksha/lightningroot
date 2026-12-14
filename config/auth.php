<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array {
    if (password_change_pending()) {
        return null;
    }

    return $_SESSION['user'] ?? null;
}

function password_change_pending(): bool {
    return isset($_SESSION['password_change_required_user_id'])
        && (int)$_SESSION['password_change_required_user_id'] > 0;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_is_valid(): bool {
    return isset($_SESSION['csrf_token'], $_POST['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function post_string(string $key): string {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
}

function normalize_phone(string $phone): ?string {
    $phone = trim($phone);
    if ($phone === '' || !preg_match('/^\+?[0-9\s().-]+$/', $phone)) {
        return null;
    }

    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 7 || strlen($digits) > 15) {
        return null;
    }

    return '+' . $digits;
}

function strong_password_error(string $password): ?string {
    if (strlen($password) < 8) {
        return 'Use at least 8 characters for your password.';
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
        return 'Include an uppercase letter, a lowercase letter, a number, and a symbol.';
    }

    return null;
}

function issue_password_reset_token(PDO $pdo, int $userId): string {
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('
        INSERT INTO password_reset_tokens (user_id, token_hash, created_at, expires_at)
        VALUES (:user_id, :token_hash, NOW(), NOW() + INTERVAL \'1 hour\')
        ON CONFLICT (user_id) DO UPDATE
        SET token_hash = EXCLUDED.token_hash,
            created_at = NOW(),
            expires_at = EXCLUDED.expires_at
    ');
    $stmt->execute([':user_id' => $userId, ':token_hash' => hash('sha256', $token)]);

    return $token;
}

function revoke_password_reset_token(PDO $pdo, int $userId, string $token): void {
    $stmt = $pdo->prepare('
        DELETE FROM password_reset_tokens
        WHERE user_id = :user_id AND token_hash = :token_hash
    ');
    $stmt->execute([':user_id' => $userId, ':token_hash' => hash('sha256', $token)]);
}

function public_url(string $path = ''): string {
    $scriptPath = parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH) ?: '';
    $base = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
    foreach (['/admin', '/api'] as $internalPath) {
        if (substr($base, -strlen($internalPath)) === $internalPath) {
            $base = substr($base, 0, -strlen($internalPath));
            break;
        }
    }
    if ($base === '/') {
        $base = '';
    }

    return $base . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function require_login(): void {
    if (password_change_pending()) {
        header('Location: ' . public_url('change-password.php'));
        exit;
    }
    if (!current_user()) {
        header('Location: ' . public_url('login.php'));
        exit;
    }
}

function require_admin(): void {
    if (password_change_pending()) {
        header('Location: ' . public_url('change-password.php'));
        exit;
    }
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') {
        header('Location: ' . public_url('login.php'));
        exit;
    }
}
