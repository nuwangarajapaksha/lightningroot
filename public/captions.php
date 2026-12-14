<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/gemini.php';

$user = current_user();
$hasGeminiKey = $user ? user_has_gemini_api_key($pdo, (int)$user['id']) : false;
$languages = gemini_supported_languages();
$pageTitle = 'Caption and Subtitle Tool';
$pageDescription = 'Create and edit image captions, alt text, and audio or video subtitles with LightningRoot.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
  <?php render_breadcrumbs(); ?>
  <div class="mx-auto mb-9 max-w-3xl text-center">
    <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand-600">AI media tools</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Captions &amp; subtitles</h1>
    <p class="mt-3 text-slate-600">Choose a language for generated image captions or audio/video subtitles, then edit your results and export SRT or WebVTT.</p>
  </div>

  <?php if (!$user): ?>
    <div class="mx-auto max-w-2xl rounded-2xl border border-brand-100 bg-brand-50 p-6 text-center sm:p-8">
      <h2 class="text-xl font-bold text-slate-900">Sign in to get started</h2>
      <p class="mt-2 text-sm leading-6 text-slate-600">Create an account or sign in, then add your own Gemini API key in your profile to generate captions and transcripts.</p>
      <button type="button" data-auth-open="login" class="mt-5 rounded-xl bg-brand-600 px-5 py-3 text-sm font-bold text-white hover:bg-brand-700">Sign in or create account</button>
    </div>
  <?php else: ?>
    <div class="grid gap-6 lg:grid-cols-[.9fr_1.1fr]">
      <form id="captionsForm" data-has-gemini-key="<?= $hasGeminiKey ? 'true' : 'false' ?>" class="min-w-0 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="tool" value="captions">
        <label class="block">
          <span class="text-sm font-bold text-slate-800">Choose an image, audio, or video</span>
          <input id="captionsMedia" name="media" type="file" accept="image/jpeg,image/png,image/webp,audio/mpeg,audio/wav,audio/mp4,audio/ogg,audio/webm,video/mp4,video/webm,video/quicktime,.jpg,.jpeg,.png,.webp,.mp3,.wav,.m4a,.ogg,.mp4,.webm,.mov" required class="mt-2 block w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
          <span class="mt-1 block text-xs text-slate-500">JPG, PNG, WebP, MP3, WAV, M4A, OGG, MP4, WebM, or MOV. Maximum 20 MB.</span>
        </label>
        <div id="captionsPreview" class="hidden overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-3"></div>
        <label id="imageCaptionLanguageField" class="hidden block">
          <span class="text-sm font-bold text-slate-800">Caption and alt text language</span>
          <select name="caption_language" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100">
            <?php foreach ($languages as $language): ?>
              <option value="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
          <span class="mt-1 block text-xs text-slate-500">Choose the language for the generated image caption and alt text.</span>
        </label>
        <label id="subtitleLanguageField" class="hidden block">
          <span class="text-sm font-bold text-slate-800">Subtitle language</span>
          <select name="subtitle_language" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100">
            <?php foreach ($languages as $language): ?>
              <option value="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
          <span class="mt-1 block text-xs text-slate-500">Spoken words will be translated to this language when needed.</span>
        </label>
        <fieldset id="subtitleSettings" class="hidden space-y-4 rounded-xl border border-slate-200 p-4">
          <legend class="px-1 text-sm font-bold text-slate-800">Subtitle limits</legend>
          <p class="text-xs leading-5 text-slate-500">Set the maximum words, lines, and display time for each subtitle. Longer speech will be split into additional captions.</p>
          <div class="grid gap-4 sm:grid-cols-3">
            <label class="block">
              <span class="text-sm font-semibold text-slate-700">Max words per caption</span>
              <input name="subtitle_max_words" type="number" min="1" max="50" step="1" value="10" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </label>
            <label class="block">
              <span class="text-sm font-semibold text-slate-700">Max lines per caption</span>
              <input name="subtitle_max_lines" type="number" min="1" max="4" step="1" value="2" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </label>
            <label class="block">
              <span class="text-sm font-semibold text-slate-700">Max time (seconds)</span>
              <input name="subtitle_max_duration" type="number" min="1" max="30" step="0.5" value="6" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </label>
          </div>
        </fieldset>
        <label class="block">
          <span class="text-sm font-bold text-slate-800">Optional context</span>
          <textarea name="context" rows="3" maxlength="1200" placeholder="Audience, tone, or special terminology..." class="mt-2 w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></textarea>
        </label>
        <div class="rounded-xl border border-amber-100 bg-amber-50 p-4">
          <label class="flex items-start gap-3 text-sm leading-5 text-amber-950">
            <input name="provider_consent" value="google_gemini" type="checkbox" required class="mt-1 h-4 w-4 shrink-0 accent-brand-600">
            <span>I agree to send this selected media and optional context to Google Gemini using my API key. Google’s free tier may use prompts and media to improve its products; I have reviewed Google’s data terms and pricing.</span>
          </label>
        </div>
        <?php if (!$hasGeminiKey): ?>
          <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">AI generation is disabled until you save your Gemini API key in <a href="<?= htmlspecialchars(public_url('profile.php'), ENT_QUOTES, 'UTF-8') ?>" class="font-semibold text-brand-700 underline">your profile</a>. You can still create captions and subtitle segments manually.</p>
        <?php endif; ?>
        <button id="captionsGenerate" type="submit" <?= !$hasGeminiKey ? 'disabled' : '' ?> class="w-full rounded-xl bg-brand-600 px-5 py-3 font-bold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">Generate captions or subtitles</button>
        <p id="captionsStatus" role="status" aria-live="polite" class="hidden rounded-xl px-4 py-3 text-sm"></p>
      </form>

      <div class="min-w-0 space-y-6">
        <section id="imageCaptionEditor" class="hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="imageCaptionTitle">
          <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-600">Image caption</p>
          <h2 id="imageCaptionTitle" class="mt-1 text-xl font-extrabold text-slate-900">Caption and alt text</h2>
          <label class="mt-5 block"><span class="text-sm font-semibold text-slate-700">Caption</span><textarea id="imageCaption" maxlength="500" rows="3" placeholder="Write a caption for your image..." class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></textarea></label>
          <label class="mt-4 block"><span class="text-sm font-semibold text-slate-700">Alt text</span><textarea id="imageAltText" maxlength="500" rows="2" placeholder="Describe the important visual content for accessibility..." class="mt-1.5 w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100"></textarea></label>
          <div class="mt-5 flex flex-wrap gap-2"><button id="copyImageCaption" type="button" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Copy caption</button><button id="downloadCaptionedImage" type="button" class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-700">Download captioned image</button></div>
        </section>

        <section id="subtitleEditor" class="hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="subtitleTitle">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-600">Subtitle editor</p><h2 id="subtitleTitle" class="mt-1 text-xl font-extrabold text-slate-900">Edit timed segments</h2></div>
            <button id="addSubtitle" type="button" class="rounded-lg border border-brand-200 px-3 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">Add segment</button>
          </div>
          <div id="subtitleSegments" class="mt-5 space-y-3"></div>
          <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-5"><button id="downloadSrt" type="button" class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-700">Download SRT</button><button id="downloadVtt" type="button" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Download WebVTT</button></div>
        </section>
      </div>
    </div>
  <?php endif; ?>
</section>
<?php if ($user): ?><script src="<?= htmlspecialchars(public_url('assets/js/captions.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= (int)filemtime(__DIR__ . '/assets/js/captions.js') ?>" defer></script><?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
