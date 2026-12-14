<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? post_string('token')
    : (isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '');
$tokenHash = preg_match('/^[a-f0-9]{64}$/i', $token) ? hash('sha256', $token) : '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = post_string('new_password');
    $confirmation = post_string('password_confirmation');
    if (!csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($tokenHash === '') {
        $error = 'This password reset link is invalid or has expired. Request a new link.';
    } elseif (($passwordError = strong_password_error($newPassword)) !== null) {
        $error = $passwordError;
    } elseif ($newPassword !== $confirmation) {
        $error = 'The password confirmation does not match.';
    } else {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('
            SELECT user_id FROM password_reset_tokens
            WHERE token_hash = :token_hash AND expires_at > NOW()
            FOR UPDATE
        ');
        $stmt->execute([':token_hash' => $tokenHash]);
        $userId = (int)$stmt->fetchColumn();
        if ($userId < 1) {
            $pdo->rollBack();
            $error = 'This password reset link is invalid or has expired. Request a new link.';
        } else {
            $stmt = $pdo->prepare('
                UPDATE users
                SET password_hash = :password_hash, must_change_password = FALSE
                WHERE id = :id
            ');
            $stmt->execute([
                ':password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id' => $userId,
            ]);
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id')
                ->execute([':user_id' => $userId]);
            $pdo->commit();
            log_activity($pdo, $userId, 'password_reset');
            header('Location: ' . public_url('login.php?reset=success'));
            exit;
        }
    }
}

if ($tokenHash !== '' && !$success) {
    $stmt = $pdo->prepare('SELECT 1 FROM password_reset_tokens WHERE token_hash = :token_hash AND expires_at > NOW()');
    $stmt->execute([':token_hash' => $tokenHash]);
    $success = (bool)$stmt->fetchColumn();
}

$pageTitle = 'Reset Password';
$pageDescription = 'Choose a new password for your LightningRoot account.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="mx-auto max-w-lg px-4 py-12 sm:py-16">
  <?php render_breadcrumbs(); ?>
  <div class="mb-8 text-center">
    <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-600">Account recovery</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Reset your password</h1>
    <p class="mt-2 text-sm leading-6 text-slate-500">Choose a strong new password for your account.</p>
  </div>
  <?php if ($error): ?><p role="alert" class="mb-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($success): ?>
    <form method="post" class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/50 sm:p-8">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
      <label class="block"><span class="text-sm font-semibold text-slate-700">New password</span><span class="relative mt-1.5 block"><input id="resetNewPassword" name="new_password" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="resetNewPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="resetNewPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span><span class="mt-1 block text-xs text-slate-500">At least 8 characters, with uppercase and lowercase letters, a number, and a symbol.</span></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Confirm new password</span><span class="relative mt-1.5 block"><input id="resetPasswordConfirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="resetPasswordConfirmation" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="resetPasswordConfirmation" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411"/></svg></button></span></label>
      <button class="w-full rounded-xl bg-brand-600 py-3 font-bold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2">Save new password</button>
    </form>
  <?php else: ?>
    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-lg shadow-slate-200/50 sm:p-8">
      <?php if (!$error): ?><p role="alert" class="text-sm text-red-700">This password reset link is invalid or has expired. Request a new link.</p><?php endif; ?>
      <a href="<?= htmlspecialchars(public_url('forgot-password.php'), ENT_QUOTES, 'UTF-8') ?>" class="mt-4 inline-flex rounded-xl bg-brand-600 px-5 py-3 text-sm font-bold text-white hover:bg-brand-700">Request a new link</a>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
