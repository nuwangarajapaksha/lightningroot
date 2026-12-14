<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (password_change_pending()) {
    header('Location: ' . public_url('change-password.php'));
    exit;
}

$error = '';
$notice = ($_GET['reset'] ?? '') === 'success' ? 'Your password has been reset. You can now sign in with your new password.' : '';
$loginIdentifier = '';
$csrfToken = csrf_token();
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginIdentifier = trim(post_string('login_identifier'));
    $password = post_string('password');

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        if (filter_var($loginIdentifier, FILTER_VALIDATE_EMAIL)) {
            $stmt = $pdo->prepare('
                SELECT id, name, first_name, last_name, email, mobile_number, password_hash, role, status,
                    CASE WHEN must_change_password THEN 1 ELSE 0 END AS must_change_password
                FROM users WHERE lower(email) = lower(:identifier)
            ');
            $stmt->execute([':identifier' => $loginIdentifier]);
        } else {
            $mobileNumber = normalize_phone($loginIdentifier);
            $stmt = $pdo->prepare('
                SELECT id, name, first_name, last_name, email, mobile_number, password_hash, role, status,
                    CASE WHEN must_change_password THEN 1 ELSE 0 END AS must_change_password
                FROM users WHERE mobile_number = :mobile
            ');
            $stmt->execute([':mobile' => $mobileNumber ?? '']);
        }

        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && $user['status'] !== 'active') {
            $error = 'This account is inactive. Please contact an administrator.';
        } elseif ($user && password_verify($password, $user['password_hash'])) {
            unset($user['password_hash']);
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);
            log_activity($pdo, (int)$user['id'], 'login');
            if ((int)$user['must_change_password'] === 1) {
                unset($_SESSION['user']);
                $_SESSION['password_change_required_user_id'] = (int)$user['id'];
                $redirect = public_url('change-password.php');
            } else {
                unset($_SESSION['password_change_required_user_id']);
                $_SESSION['user'] = $user;
                $redirect = public_url($user['role'] === 'admin' ? 'admin/index.php' : 'analyze.php');
            }
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true, 'redirect' => $redirect]);
                exit;
            }
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email/mobile number or password.';
        }
    }
}

if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(422);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $error]);
    exit;
}

$pageTitle = 'Log In';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="mx-auto max-w-lg px-4 py-12 sm:py-16">
  <div class="mb-8 text-center">
    <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-2xl">⚡</span>
    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900">Welcome back</h1>
    <p class="mt-2 text-sm text-slate-500">Log in to continue to your LightningRoot account.</p>
  </div>
  <?php if ($error): ?><p role="alert" class="mb-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($notice): ?><p role="status" class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <form method="post" class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/50 sm:p-8">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label class="block"><span class="text-sm font-semibold text-slate-700">Email or mobile number</span><input name="login_identifier" type="text" autocomplete="username" required autofocus value="<?= htmlspecialchars($loginIdentifier, ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com or +1 555 123 4567" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
    <label class="block"><span class="text-sm font-semibold text-slate-700">Password</span><span class="relative mt-1.5 block"><input id="loginPassword" name="password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="loginPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="loginPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span></label>
    <div class="-mt-2 text-right"><a href="<?= htmlspecialchars(public_url('forgot-password.php'), ENT_QUOTES, 'UTF-8') ?>" class="text-sm font-semibold text-brand-600 hover:text-brand-800">Forgot password?</a></div>
    <button class="w-full rounded-xl bg-brand-600 py-3 font-bold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2">Log in</button>
    <p class="text-center text-sm text-slate-500">New to LightningRoot? <a href="<?= htmlspecialchars(public_url('register.php'), ENT_QUOTES, 'UTF-8') ?>" data-auth-open="register" class="font-semibold text-brand-600 hover:text-brand-800">Create an account</a></p>
  </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
