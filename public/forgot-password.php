<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/mailer.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$error = '';
$notice = '';
$email = '';
$csrfToken = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim(post_string('email')));
    if (!csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $error = 'Enter a valid email address.';
    } else {
        try {
            assert_password_reset_mail_configured();
        } catch (RuntimeException $e) {
            app_log('error', 'Password recovery email is not configured', ['reason' => $e->getMessage()]);
            http_response_code(503);
            $error = 'Password recovery email is not configured. Please contact the site administrator.';
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare('SELECT id, email FROM users WHERE lower(email) = lower(:email) AND status = :status');
                $stmt->execute([':email' => $email, ':status' => 'active']);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $recentToken = $pdo->prepare("
                        SELECT 1 FROM password_reset_tokens
                        WHERE user_id = :user_id AND created_at > NOW() - INTERVAL '5 minutes'
                    ");
                    $recentToken->execute([':user_id' => (int)$user['id']]);
                    if (!$recentToken->fetchColumn()) {
                        $token = issue_password_reset_token($pdo, (int)$user['id']);

                        try {
                            send_password_reset_email($user['email'], $token);
                        } catch (PHPMailer\PHPMailer\Exception $e) {
                            revoke_password_reset_token($pdo, (int)$user['id'], $token);
                            app_log('error', 'Password recovery email delivery failed', [
                                'user_id' => (int)$user['id'],
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                $notice = 'If an active account uses that email address and email delivery succeeds, a password reset link will arrive shortly. Check your spam folder or contact support if needed.';
                $email = '';
            } catch (PDOException $e) {
                app_log('error', 'Password recovery request could not be processed', ['exception' => $e->getMessage()]);
                http_response_code(500);
                $error = 'We could not process the password recovery request. Please try again later.';
            } catch (RuntimeException $e) {
                app_log('error', 'Password recovery request could not be processed', ['reason' => $e->getMessage()]);
                http_response_code(500);
                $error = 'We could not process the password recovery request. Please try again later.';
            }
        }
    }
}

$pageTitle = 'Forgot Password';
$pageDescription = 'Request a secure password reset link for your LightningRoot account.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="mx-auto max-w-lg px-4 py-12 sm:py-16">
  <?php render_breadcrumbs(); ?>
  <div class="mb-8 text-center">
    <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-600">Account recovery</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Forgot your password?</h1>
    <p class="mt-2 text-sm leading-6 text-slate-500">Enter the email address on your account. We’ll send a time-limited reset link if it matches an active account.</p>
  </div>
  <?php if ($error): ?><p role="alert" class="mb-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($notice): ?><p role="status" class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <form method="post" class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/50 sm:p-8">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label class="block"><span class="text-sm font-semibold text-slate-700">Email address</span><input name="email" type="email" autocomplete="email" maxlength="180" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
    <button class="w-full rounded-xl bg-brand-600 py-3 font-bold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2">Send reset link</button>
    <p class="text-center text-sm text-slate-500"><a href="<?= htmlspecialchars(public_url('login.php'), ENT_QUOTES, 'UTF-8') ?>" class="font-semibold text-brand-600 hover:text-brand-800">Back to sign in</a></p>
  </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
