<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/gemini.php';
require_login();

$user = current_user();
$stmt = $pdo->prepare('SELECT id, first_name, last_name, email, mobile_number, password_hash FROM users WHERE id = :id');
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
    http_response_code(404);
    die('User profile not found.');
}

$error = '';
$success = '';
$keyError = '';
$keySuccess = '';
$csrfToken = csrf_token();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_string('action') === 'save_gemini_key') {
    $apiKey = trim(post_string('gemini_api_key'));
    if (!csrf_is_valid()) {
        $keyError = 'Your session expired. Refresh the page and try again.';
    } elseif (strlen($apiKey) < 20 || strlen($apiKey) > 512 || preg_match('/[\r\n]/', $apiKey)) {
        $keyError = 'Enter a valid Gemini API key.';
    } else {
        try {
            save_gemini_api_key($pdo, (int)$profile['id'], $apiKey);
            $keySuccess = 'Your Gemini API key has been stored securely.';
        } catch (PDOException $e) {
            app_log('error', 'Could not store user Gemini API key', [
                'user_id' => (int)$profile['id'],
                'reason' => $e->getMessage(),
            ]);
            $keyError = 'Could not save the key to the database. Please check the database setup and try again.';
        } catch (RuntimeException $e) {
            app_log('error', 'Could not store user Gemini API key', [
                'user_id' => (int)$profile['id'],
                'reason' => $e->getMessage(),
            ]);
            if (strpos($e->getMessage(), 'USER_API_KEY_ENCRYPTION_KEY') !== false
                || strpos($e->getMessage(), 'The API-key encryption secret') === 0) {
                $keyError = 'Secure storage needs USER_API_KEY_ENCRYPTION_KEY: set a stable, randomly generated secret of at least 32 characters in your local .env file or server environment, then refresh this page and try again. Restart Apache only if you configured it in Apache settings. This is separate from your Gemini API key.';
            } elseif (strpos($e->getMessage(), 'OpenSSL support is required') === 0) {
                $keyError = 'Secure storage needs the PHP OpenSSL extension enabled. Enable it, restart PHP/Apache, and try again.';
            } else {
                $keyError = 'Secure Gemini key storage is not available. Please contact the site administrator.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && post_string('action') === 'remove_gemini_key') {
    if (!csrf_is_valid()) {
        $keyError = 'Your session expired. Refresh the page and try again.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM user_ai_credentials WHERE user_id = :user_id AND provider = :provider');
        $stmt->execute([':user_id' => (int)$profile['id'], ':provider' => 'google_gemini']);
        $keySuccess = 'Your Gemini API key has been removed.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim(post_string('first_name'));
    $lastName = trim(post_string('last_name'));
    $email = strtolower(trim(post_string('email')));
    $mobileInput = trim(post_string('mobile_number'));
    $mobileNumber = normalize_phone($mobileInput);
    $currentPassword = post_string('current_password');
    $newPassword = post_string('new_password');
    $passwordConfirmation = post_string('password_confirmation');

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($firstName === '' || strlen($firstName) > 80 || $lastName === '' || strlen($lastName) > 80) {
        $error = 'Enter a first and last name, each no longer than 80 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $error = 'Enter a valid email address.';
    } elseif ($mobileNumber === null) {
        $error = 'Enter a valid mobile number with 7 to 15 digits, including country code if applicable.';
    } elseif ($newPassword !== '' && !password_verify($currentPassword, $profile['password_hash'])) {
        $error = 'Enter your current password to set a new password.';
    } elseif ($newPassword !== '' && ($passwordError = strong_password_error($newPassword)) !== null) {
        $error = $passwordError;
    } elseif ($newPassword !== '' && $newPassword !== $passwordConfirmation) {
        $error = 'The new password confirmation does not match.';
    } elseif ($newPassword === '' && $passwordConfirmation !== '') {
        $error = 'Enter a new password before confirming it.';
    } else {
        $stmt = $pdo->prepare('
            SELECT id FROM users
            WHERE id <> :id AND (lower(email) = lower(:email) OR mobile_number = :mobile)
            LIMIT 1
        ');
        $stmt->execute([
            ':id' => $profile['id'],
            ':email' => $email,
            ':mobile' => $mobileNumber,
        ]);
        if ($stmt->fetch()) {
            $error = 'That email address or mobile number is already in use.';
        } else {
            $fullName = $firstName . ' ' . $lastName;
            $passwordSql = $newPassword === '' ? '' : ', password_hash = :password_hash';
            $params = [
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':email' => $email,
                ':mobile' => $mobileNumber,
                ':name' => $fullName,
                ':id' => $profile['id'],
            ];
            if ($newPassword !== '') {
                $params[':password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }

            try {
                if ($newPassword !== '') {
                    $pdo->beginTransaction();
                }
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET first_name = :first_name, last_name = :last_name,
                        email = :email, mobile_number = :mobile, name = :name$passwordSql
                    WHERE id = :id
                ");
                $stmt->execute($params);
                if ($newPassword !== '') {
                    $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id')
                        ->execute([':user_id' => (int)$profile['id']]);
                    $pdo->commit();
                }
                $profile = array_merge($profile, [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'mobile_number' => $mobileNumber,
                ]);
                $_SESSION['user'] = array_merge($_SESSION['user'], [
                    'name' => $fullName,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'mobile_number' => $mobileNumber,
                ]);
                log_activity($pdo, (int)$profile['id'], $newPassword === '' ? 'profile_update' : 'profile_update_password');
                $success = 'Your profile has been updated.';
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e->getCode() !== '23505') {
                    throw $e;
                }
                $error = 'That email address or mobile number is already in use.';
            }
        }
    }

    if ($error !== '') {
        $profile['first_name'] = $firstName;
        $profile['last_name'] = $lastName;
        $profile['email'] = $email;
        $profile['mobile_number'] = $mobileInput;
    }
}

$pageTitle = 'My Profile';
$hasGeminiKey = user_has_gemini_api_key($pdo, (int)$profile['id']);
require_once __DIR__ . '/../includes/header.php';
?>
<section class="mx-auto w-full max-w-3xl min-w-0 px-3 py-8 sm:px-6 sm:py-14">
  <?php render_breadcrumbs(); ?>
  <div class="mb-8">
    <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-600">Account settings</p>
    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Your profile</h1>
    <p class="mt-2 text-slate-500">Update your personal details and keep your sign-in information current.</p>
  </div>
  <section class="mb-8 rounded-2xl border border-brand-100 bg-brand-50/60 p-4 sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-700">AI media tools</p>
        <h2 class="mt-1 text-lg font-bold text-slate-900">Google Gemini API key</h2>
        <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Add your own key to generate keywords, hashtags, captions, and subtitles. The key is encrypted before it is saved and is never shown again.</p>
      </div>
      <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold <?= $hasGeminiKey ? 'bg-emerald-100 text-emerald-700' : 'bg-white text-slate-600' ?>">
        <?= $hasGeminiKey ? 'Key saved' : 'No key saved' ?>
      </span>
    </div>
    <p class="mt-3 text-xs leading-5 text-slate-500">When you generate content, the selected media is sent to Google Gemini using your key. Google’s free tier may use prompts and media to improve its products; review Google’s current data terms and pricing before use. <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 underline">Get a Gemini API key</a>.</p>
    <?php if ($keyError): ?><p role="alert" class="mt-4 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($keyError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($keySuccess): ?><p role="status" class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($keySuccess, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="post" class="mt-4 flex flex-col gap-3 sm:flex-row">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="action" value="save_gemini_key">
      <label class="min-w-0 flex-1"><span class="sr-only">Gemini API key</span><input name="gemini_api_key" type="password" autocomplete="off" maxlength="512" required placeholder="Paste your Gemini API key" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      <button class="rounded-xl bg-brand-600 px-5 py-3 text-sm font-bold text-white hover:bg-brand-700">Save key</button>
    </form>
    <?php if ($hasGeminiKey): ?>
      <form method="post" class="mt-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="remove_gemini_key">
        <button class="text-sm font-semibold text-red-600 hover:text-red-800">Remove saved key</button>
      </form>
    <?php endif; ?>
  </section>
  <?php if ($error): ?><p role="alert" class="mb-5 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($success): ?><p role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <form method="post" class="min-w-0 space-y-8 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-8">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="action" value="update_profile">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Personal details</h2>
      <p class="mt-1 text-sm text-slate-500">Keep your contact details up to date.</p>
      <div class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
        <label class="block min-w-0"><span class="text-sm font-semibold text-slate-700">First name</span><input name="first_name" type="text" autocomplete="given-name" maxlength="80" required value="<?= htmlspecialchars((string)$profile['first_name'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
        <label class="block min-w-0"><span class="text-sm font-semibold text-slate-700">Last name</span><input name="last_name" type="text" autocomplete="family-name" maxlength="80" required value="<?= htmlspecialchars((string)$profile['last_name'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
        <label class="block min-w-0"><span class="text-sm font-semibold text-slate-700">Mobile number</span><input name="mobile_number" type="tel" autocomplete="tel" inputmode="tel" required value="<?= htmlspecialchars((string)$profile['mobile_number'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
        <label class="block min-w-0 sm:col-span-2"><span class="text-sm font-semibold text-slate-700">Email address</span><input name="email" type="email" autocomplete="email" maxlength="180" required value="<?= htmlspecialchars((string)$profile['email'], ENT_QUOTES, 'UTF-8') ?>" class="mt-1.5 w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      </div>
    </div>
    <div class="border-t border-slate-100 pt-7">
      <h2 class="text-lg font-bold text-slate-900">Change password</h2>
      <p class="mt-1 text-sm text-slate-500">Leave these fields blank to keep your current password.</p>
      <div class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
        <label class="block min-w-0 sm:col-span-2"><span class="text-sm font-semibold text-slate-700">Current password</span><span class="relative mt-1.5 block"><input id="profileCurrentPassword" name="current_password" type="password" autocomplete="current-password" class="w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="profileCurrentPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="profileCurrentPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span></label>
        <label class="block min-w-0"><span class="text-sm font-semibold text-slate-700">New password</span><span class="relative mt-1.5 block"><input id="profileNewPassword" name="new_password" type="password" autocomplete="new-password" minlength="8" class="w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="profileNewPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="profileNewPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span><span class="mt-1 block text-xs text-slate-500">At least 8 characters, with uppercase and lowercase letters, a number, and a symbol.</span></label>
        <label class="block min-w-0"><span class="text-sm font-semibold text-slate-700">Confirm new password</span><span class="relative mt-1.5 block"><input id="profilePasswordConfirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" class="w-full min-w-0 rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="profilePasswordConfirmation" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="profilePasswordConfirmation" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span></label>
      </div>
    </div>
    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
      <a href="<?= htmlspecialchars(public_url('analyze.php'), ENT_QUOTES, 'UTF-8') ?>" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
      <button class="rounded-xl bg-brand-600 px-5 py-3 text-sm font-bold text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2">Save changes</button>
    </div>
  </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
