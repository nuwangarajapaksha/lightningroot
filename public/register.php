<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$error = '';
$firstName = '';
$lastName = '';
$email = '';
$mobileInput = '';
$mobileNumber = '';
$csrfToken = csrf_token();
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim(post_string('first_name'));
    $lastName = trim(post_string('last_name'));
    $email = strtolower(trim(post_string('email')));
    $mobileInput = trim(post_string('mobile_number'));
    $mobileNumber = normalize_phone($mobileInput) ?? '';
    $password = post_string('password');
    $passwordConfirmation = post_string('password_confirmation');

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($firstName === '' || strlen($firstName) > 80 || $lastName === '' || strlen($lastName) > 80) {
        $error = 'Enter a first and last name, each no longer than 80 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $error = 'Enter a valid email address.';
    } elseif ($mobileNumber === '') {
        $error = 'Enter a valid mobile number with 7 to 15 digits, including country code if applicable.';
    } elseif (($passwordError = strong_password_error($password)) !== null) {
        $error = $passwordError;
    } elseif ($password !== $passwordConfirmation) {
        $error = 'The password confirmation does not match.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE lower(email) = lower(:email) OR mobile_number = :mobile');
        $stmt->execute([':email' => $email, ':mobile' => $mobileNumber]);
        if ($stmt->fetch()) {
            $error = 'An account already uses that email address or mobile number.';
        } else {
            $fullName = $firstName . ' ' . $lastName;
            $stmt = $pdo->prepare('
                INSERT INTO users (name, first_name, last_name, email, mobile_number, password_hash)
                VALUES (:name, :first_name, :last_name, :email, :mobile, :password_hash)
                RETURNING id, name, first_name, last_name, email, mobile_number, role, status
            ');
            try {
                $stmt->execute([
                    ':name' => $fullName,
                    ':first_name' => $firstName,
                    ':last_name' => $lastName,
                    ':email' => $email,
                    ':mobile' => $mobileNumber,
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                log_activity($pdo, (int)$user['id'], 'register');
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => true, 'redirect' => public_url('analyze.php')]);
                    exit;
                }
                header('Location: ' . public_url('analyze.php'));
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23505') {
                    throw $e;
                }
                $error = 'That email address or mobile number is already in use.';
            }
        }
    }
}

if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(422);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $error]);
    exit;
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="mx-auto max-w-2xl px-4 py-12 sm:py-16">
  <div class="mx-auto max-w-lg">
    <div class="mb-8 text-center">
      <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-2xl">⚡</span>
      <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900">Create your account</h1>
      <p class="mt-2 text-sm text-slate-500">Set up your LightningRoot profile in a minute.</p>
    </div>
    <?php if ($error): ?><p role="alert" class="mb-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="post" class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-lg shadow-slate-200/50 sm:p-8">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="block"><span class="text-sm font-semibold text-slate-700">First name</span><input name="first_name" type="text" autocomplete="given-name" maxlength="80" required value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
        <label class="block"><span class="text-sm font-semibold text-slate-700">Last name</span><input name="last_name" type="text" autocomplete="family-name" maxlength="80" required value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      </div>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Email address</span><input name="email" type="email" autocomplete="email" maxlength="180" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Mobile number</span><input name="mobile_number" type="tel" autocomplete="tel" inputmode="tel" required value="<?= htmlspecialchars($mobileInput ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="+1 555 123 4567" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><span class="mt-1 block text-xs text-slate-500">Include your country code; you can also use this to log in.</span></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Password</span><span class="relative mt-1.5 block"><input id="registerPassword" name="password" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="registerPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="registerPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span><span class="mt-1 block text-xs text-slate-500">At least 8 characters, with uppercase and lowercase letters, a number, and a symbol.</span></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Confirm password</span><span class="relative mt-1.5 block"><input id="passwordConfirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="passwordConfirmation" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="passwordConfirmation" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span></label>
      <button class="w-full rounded-xl bg-brand-600 py-3 font-bold text-white shadow-sm shadow-brand-200 transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2">Create account</button>
      <p class="text-center text-sm text-slate-500">Already have an account? <a href="<?= htmlspecialchars(public_url('login.php'), ENT_QUOTES, 'UTF-8') ?>" data-auth-open="login" class="font-semibold text-brand-600 hover:text-brand-800">Log in</a></p>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
