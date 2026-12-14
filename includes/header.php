<?php
require_once __DIR__ . '/../config/auth.php';
$u = current_user();
$passwordChangePending = password_change_pending();
$authCsrfToken = $u ? '' : csrf_token();

$publicUrl = public_url();
$pageDescription = $pageDescription ?? 'LightningRoot is building practical browser-based tools for images and documents, starting with professional Image Analysis Gauges.';
$pageCanonical = $pageCanonical ?? ($publicUrl . ($_SERVER['REQUEST_URI'] ?? '/'));
$pageCanonical = strtok($pageCanonical, '?');
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$currentPage = basename($currentScript);
$isAdminPage = strpos($currentScript, '/admin/') !== false;
$breadcrumbItems = [['label' => 'Home', 'url' => (!$isAdminPage && $currentPage === 'index.php') ? null : public_url('index.php')]];
if ($isAdminPage) {
  $breadcrumbItems[] = ['label' => 'Admin Panel', 'url' => $currentPage === 'index.php' ? null : public_url('admin/index.php')];
  if ($currentPage !== 'index.php') {
    $breadcrumbItems[] = ['label' => $pageTitle ?? 'Admin', 'url' => null];
  }
} elseif ($currentPage !== 'index.php') {
  $breadcrumbItems[] = ['label' => $pageTitle ?? 'Page', 'url' => null];
}

function render_breadcrumbs(bool $dark = false): void {
  global $breadcrumbItems;
  $mutedClass = $dark ? 'text-slate-400 hover:text-white' : 'text-slate-500 hover:text-brand-600';
  $currentClass = $dark ? 'text-brand-200' : 'text-brand-700';
  echo '<nav class="mb-6" aria-label="Breadcrumb"><ol class="flex items-center gap-2 overflow-x-auto whitespace-nowrap text-sm">';
  foreach ($breadcrumbItems as $index => $item) {
    if ($index > 0) {
      echo '<li class="' . ($dark ? 'text-slate-600' : 'text-slate-300') . '" aria-hidden="true">/</li>';
    }
    if ($item['url'] === null) {
      echo '<li><span class="font-semibold ' . $currentClass . '" aria-current="page">' . htmlspecialchars($item['label']) . '</span></li>';
    } else {
      echo '<li><a href="' . htmlspecialchars($item['url']) . '" class="' . $mutedClass . ' transition">' . htmlspecialchars($item['label']) . '</a></li>';
    }
  }
  echo '</ol></nav>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — LightningRoot' : 'LightningRoot — Document and Image Tools' ?></title>
<meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
<link rel="canonical" href="<?= htmlspecialchars($pageCanonical) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= htmlspecialchars(($pageTitle ?? 'LightningRoot') . ' — LightningRoot') ?>">
<meta property="og:description" content="<?= htmlspecialchars($pageDescription) ?>">
<meta property="og:url" content="<?= htmlspecialchars($pageCanonical) ?>">
<meta name="twitter:card" content="summary">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          brand: {
            50:'#eef6ff',100:'#d9ecff',200:'#bcdcff',300:'#8ec4ff',
            400:'#59a3ff',500:'#3480ff',600:'#1e5ef5',700:'#1748d6',
            800:'#193dac',900:'#193887',950:'#132458'
          }
        },
        fontFamily: { sans: ['Inter','ui-sans-serif','system-ui','sans-serif'] }
      }
    }
  }
</script>
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" crossorigin="anonymous">
<style>
  body{font-family:'Inter',sans-serif;}
  .gauge-canvas{background:#0b1220;border-radius:0.5rem;}
</style>
</head>
<body class="bg-white text-slate-800 antialiased">

<header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-slate-100 shadow-sm">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <a href="<?= htmlspecialchars($publicUrl) ?>/index.php" class="flex items-center gap-2">
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white font-bold">⚡</span>
        <span class="text-xl font-extrabold text-brand-900">Lightning<span class="text-brand-600">Root</span></span>
      </a>

      <nav class="hidden lg:flex items-center gap-4 text-xs font-medium text-slate-600 xl:text-sm">
        <a href="<?= htmlspecialchars($publicUrl) ?>/index.php" class="hover:text-brand-600 transition">Home</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/converter.php" class="hover:text-brand-600 transition">Converter</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/analyze.php" class="hover:text-brand-600 transition">Image Gauges</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/keywords.php" class="hover:text-brand-600 transition">Keywords</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/captions.php" class="hover:text-brand-600 transition">Captions</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/about.php" class="hover:text-brand-600 transition">About</a>
      </nav>

      <div class="hidden md:flex items-center gap-3">
        <?php if ($u): ?>
          <?php if ($u['role'] === 'admin'): ?>
            <a href="<?= htmlspecialchars($publicUrl) ?>/admin/index.php" class="text-sm font-semibold text-brand-700 hover:text-brand-900">Admin Panel</a>
          <?php endif; ?>
          <a href="<?= htmlspecialchars($publicUrl) ?>/profile.php" class="text-sm text-slate-500 hover:text-brand-700">Hi, <?= htmlspecialchars($u['first_name'] ?? $u['name']) ?></a>
          <a href="<?= htmlspecialchars($publicUrl) ?>/logout.php" class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200 transition">Log out</a>
        <?php elseif ($passwordChangePending): ?>
          <a href="<?= htmlspecialchars($publicUrl) ?>/change-password.php" class="text-sm font-semibold text-brand-700 hover:text-brand-900">Finish password reset</a>
          <a href="<?= htmlspecialchars($publicUrl) ?>/logout.php" class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200 transition">Log out</a>
        <?php else: ?>
          <a href="<?= htmlspecialchars($publicUrl) ?>/login.php" data-auth-open="login" class="text-sm font-semibold text-slate-600 hover:text-brand-600">Log in</a>
          <a href="<?= htmlspecialchars($publicUrl) ?>/register.php" data-auth-open="register" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 transition shadow-sm">Sign up free</a>
        <?php endif; ?>
      </div>

      <button id="mobileMenuBtn" class="lg:hidden inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Toggle navigation menu" aria-controls="mobileMenu" aria-expanded="false">
        <svg id="iconOpen" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
        <svg id="iconClose" class="h-6 w-6 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
      </button>
    </div>
  </div>

  <div id="mobileMenu" class="hidden lg:hidden border-t border-slate-100 bg-white">
    <div class="px-4 py-3 space-y-1 text-sm font-medium">
      <a href="<?= htmlspecialchars($publicUrl) ?>/index.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Home</a>
      <a href="<?= htmlspecialchars($publicUrl) ?>/converter.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">File Converter</a>
      <a href="<?= htmlspecialchars($publicUrl) ?>/analyze.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Image Gauges</a>
      <a href="<?= htmlspecialchars($publicUrl) ?>/keywords.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Keywords &amp; Hashtags</a>
      <a href="<?= htmlspecialchars($publicUrl) ?>/captions.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Captions &amp; Subtitles</a>
      <a href="<?= htmlspecialchars($publicUrl) ?>/about.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">About</a>
      <div class="border-t border-slate-100 my-2"></div>
      <?php if ($u): ?>
        <?php if ($u['role'] === 'admin'): ?>
          <a href="<?= htmlspecialchars($publicUrl) ?>/admin/index.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-brand-700 font-semibold">Admin Panel</a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars($publicUrl) ?>/profile.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">My profile</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/logout.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Log out</a>
      <?php elseif ($passwordChangePending): ?>
        <a href="<?= htmlspecialchars($publicUrl) ?>/change-password.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-brand-700 font-semibold">Finish password reset</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/logout.php" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Log out</a>
      <?php else: ?>
        <a href="<?= htmlspecialchars($publicUrl) ?>/login.php" data-auth-open="login" class="block rounded-lg px-3 py-2 hover:bg-brand-50 text-slate-700">Log in</a>
        <a href="<?= htmlspecialchars($publicUrl) ?>/register.php" data-auth-open="register" class="block rounded-lg px-3 py-2 bg-brand-600 text-white font-semibold">Sign up free</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<?php if (!$u && !$passwordChangePending): ?>
<div id="authModal" class="fixed inset-0 z-[100] hidden items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm" aria-hidden="true">
  <section class="relative my-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl sm:p-8" role="dialog" aria-modal="true" aria-labelledby="authModalTitle">
    <button type="button" data-auth-close class="absolute right-4 top-4 rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close dialog">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
    </button>
    <div class="pr-8">
      <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">LightningRoot account</p>
      <h2 id="authModalTitle" data-auth-title class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Welcome back</h2>
      <p data-auth-description class="mt-1 text-sm text-slate-500">Sign in to continue to your account.</p>
    </div>
    <div class="mt-6 grid grid-cols-2 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Account access">
      <button type="button" data-auth-tab="login" role="tab" aria-selected="true" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-700">Sign in</button>
      <button type="button" data-auth-tab="register" role="tab" aria-selected="false" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-500">Create account</button>
    </div>
    <p data-auth-error role="alert" class="mt-4 hidden rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm text-red-700"></p>
    <form data-auth-form="login" method="post" action="<?= htmlspecialchars(public_url('login.php')) ?>" class="mt-5 space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <label class="block"><span class="text-sm font-semibold text-slate-700">Email or mobile number</span><input name="login_identifier" type="text" autocomplete="username" required placeholder="you@example.com or +1 555 123 4567" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Password</span><span class="relative mt-1.5 block"><input id="popupLoginPassword" name="password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="popupLoginPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="popupLoginPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span></label>
      <button type="submit" class="w-full rounded-xl bg-brand-600 py-3 font-bold text-white transition hover:bg-brand-700 disabled:cursor-wait disabled:opacity-70">Sign in</button>
    </form>
    <p class="mt-2 text-right text-sm"><a href="<?= htmlspecialchars(public_url('forgot-password.php'), ENT_QUOTES, 'UTF-8') ?>" class="font-semibold text-brand-600 hover:text-brand-800">Forgot password?</a></p>
    <form data-auth-form="register" method="post" action="<?= htmlspecialchars(public_url('register.php')) ?>" class="mt-5 hidden space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <div class="grid grid-cols-2 gap-3">
        <label class="block"><span class="text-sm font-semibold text-slate-700">First name</span><input name="first_name" type="text" autocomplete="given-name" maxlength="80" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
        <label class="block"><span class="text-sm font-semibold text-slate-700">Last name</span><input name="last_name" type="text" autocomplete="family-name" maxlength="80" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      </div>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Email address</span><input name="email" type="email" autocomplete="email" maxlength="180" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Mobile number</span><input name="mobile_number" type="tel" autocomplete="tel" inputmode="tel" required placeholder="+1 555 123 4567" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Password</span><span class="relative mt-1.5 block"><input id="popupRegisterPassword" name="password" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="popupRegisterPassword" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="popupRegisterPassword" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span><span class="mt-1 block text-xs text-slate-500">At least 8 characters, with uppercase and lowercase letters, a number, and a symbol.</span></label>
      <label class="block"><span class="text-sm font-semibold text-slate-700">Confirm password</span><span class="relative mt-1.5 block"><input id="popupRegisterConfirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 pr-12 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"><button type="button" data-password-toggle="popupRegisterConfirmation" class="absolute inset-y-0 right-0 inline-flex items-center justify-center rounded-r-xl px-3 text-brand-600 hover:bg-brand-50" aria-controls="popupRegisterConfirmation" aria-label="Show password" title="Show password"><svg data-password-show class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg><svg data-password-hide class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 2.458 12C3.732 16.057 7.523 19 12 19c1.28 0 2.508-.238 3.64-.672M6.228 6.228A10.45 10.45 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a10.52 10.52 0 0 1-4.132 5.411M6.228 6.228 3 3m3.228 3.228 12.544 12.544M9.88 9.88a3 3 0 0 0 4.24 4.24"/></svg></button></span></label>
      <button type="submit" class="w-full rounded-xl bg-brand-600 py-3 font-bold text-white transition hover:bg-brand-700 disabled:cursor-wait disabled:opacity-70">Create account</button>
    </form>
    <p class="mt-5 text-center text-sm text-slate-500"><span data-auth-switch-copy>New to LightningRoot?</span> <button type="button" data-auth-switch class="font-semibold text-brand-600 hover:text-brand-800">Create an account</button></p>
  </section>
</div>
<?php endif; ?>
<script>
  const btn = document.getElementById('mobileMenuBtn');
  const menu = document.getElementById('mobileMenu');
  const iconOpen = document.getElementById('iconOpen');
  const iconClose = document.getElementById('iconClose');
  btn.addEventListener('click', () => {
    menu.classList.toggle('hidden');
    iconOpen.classList.toggle('hidden');
    iconClose.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', menu.classList.contains('hidden') ? 'false' : 'true');
  });
</script>
<script>
  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');
    if (!button) return;
    const password = document.getElementById(button.getAttribute('aria-controls'));
    const isVisible = password.type === 'text';
    password.type = isVisible ? 'password' : 'text';
    button.querySelector('[data-password-show]').classList.toggle('hidden', !isVisible);
    button.querySelector('[data-password-hide]').classList.toggle('hidden', isVisible);
    button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
    button.setAttribute('title', isVisible ? 'Show password' : 'Hide password');
  });
</script>
<?php if (!$u && !$passwordChangePending): ?>
<script>
  (() => {
    const modal = document.getElementById('authModal');
    const forms = Array.from(document.querySelectorAll('[data-auth-form]'));
    const tabs = Array.from(document.querySelectorAll('[data-auth-tab]'));
    const errorBox = modal.querySelector('[data-auth-error]');
    const title = modal.querySelector('[data-auth-title]');
    const description = modal.querySelector('[data-auth-description]');
    const switchCopy = modal.querySelector('[data-auth-switch-copy]');
    const switchButton = modal.querySelector('[data-auth-switch]');
    let activeMode = 'login';
    let returnFocus = null;

    const setMode = (mode) => {
      activeMode = mode;
      forms.forEach((form) => form.classList.toggle('hidden', form.dataset.authForm !== mode));
      tabs.forEach((tab) => {
        const selected = tab.dataset.authTab === mode;
        tab.setAttribute('aria-selected', selected ? 'true' : 'false');
        tab.classList.toggle('bg-white', selected);
        tab.classList.toggle('shadow-sm', selected);
        tab.classList.toggle('text-brand-700', selected);
        tab.classList.toggle('text-slate-500', !selected);
      });
      title.textContent = mode === 'login' ? 'Welcome back' : 'Create your account';
      description.textContent = mode === 'login' ? 'Sign in to continue to your account.' : 'Create an account to get started.';
      switchCopy.textContent = mode === 'login' ? 'New to LightningRoot?' : 'Already have an account?';
      switchButton.textContent = mode === 'login' ? 'Create an account' : 'Sign in';
      errorBox.textContent = '';
      errorBox.classList.add('hidden');
    };

    const openModal = (mode, trigger) => {
      const mobileMenu = document.getElementById('mobileMenu');
      returnFocus = mobileMenu && mobileMenu.contains(trigger) ? document.getElementById('mobileMenuBtn') : trigger;
      setMode(mode);
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('overflow-hidden');
      const firstInput = modal.querySelector(`[data-auth-form="${mode}"] input:not([type="hidden"])`);
      if (firstInput) firstInput.focus();
    };

    const closeModal = () => {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('overflow-hidden');
      if (returnFocus) returnFocus.focus();
    };

    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-auth-open]');
      if (!trigger) return;
      event.preventDefault();
      openModal(trigger.dataset.authOpen, trigger);
      const mobileMenu = document.getElementById('mobileMenu');
      if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
        mobileMenu.classList.add('hidden');
        document.getElementById('iconOpen').classList.remove('hidden');
        document.getElementById('iconClose').classList.add('hidden');
      }
    });
    tabs.forEach((tab) => tab.addEventListener('click', () => setMode(tab.dataset.authTab)));
    switchButton.addEventListener('click', () => setMode(activeMode === 'login' ? 'register' : 'login'));
    modal.querySelectorAll('[data-auth-close]').forEach((button) => button.addEventListener('click', closeModal));
    modal.addEventListener('click', (event) => {
      if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
    forms.forEach((form) => form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('button[type="submit"], button:not([type])');
      const originalLabel = submit.textContent;
      submit.disabled = true;
      submit.textContent = 'Please wait...';
      errorBox.textContent = '';
      errorBox.classList.add('hidden');
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
        });
        const result = await response.json();
        if (result.ok && result.redirect) {
          window.location.assign(result.redirect);
          return;
        }
        errorBox.textContent = result.error || 'Unable to complete sign in. Please try again.';
      } catch (error) {
        errorBox.textContent = 'Unable to reach the server. Please try again.';
      } finally {
        submit.disabled = false;
        submit.textContent = originalLabel;
        errorBox.classList.remove('hidden');
      }
    }));
  })();
</script>
<?php endif; ?>
<script>
  window.trackLightningEvent = (event) => {
    const data = new URLSearchParams({event, page: window.location.pathname});
    fetch('<?= htmlspecialchars(public_url('api/track.php')) ?>', {method: 'POST', body: data, keepalive: true}).catch(() => {});
  };
  window.trackLightningEvent('page_view');
</script>
<main>
