(() => {
  const form = document.getElementById('keywordsForm');
  if (!form) return;

  const fileInput = document.getElementById('keywordsMedia');
  const preview = document.getElementById('keywordsPreview');
  const generateButton = document.getElementById('keywordsGenerate');
  const status = document.getElementById('keywordsStatus');
  const results = document.getElementById('keywordsResults');
  const keywordsOutput = document.getElementById('keywordsOutput');
  const hashtagsOutput = document.getElementById('hashtagsOutput');
  let previewUrl = '';

  const setStatus = (message, isError) => {
    status.textContent = message;
    status.classList.remove('hidden', 'border', 'border-red-100', 'bg-red-50', 'text-red-700', 'border-emerald-100', 'bg-emerald-50', 'text-emerald-700');
    status.classList.add('border', isError ? 'border-red-100' : 'border-emerald-100', isError ? 'bg-red-50' : 'bg-emerald-50', isError ? 'text-red-700' : 'text-emerald-700');
  };

  fileInput.addEventListener('change', () => {
    preview.replaceChildren();
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = '';
    const file = fileInput.files[0];
    if (!file) {
      preview.classList.add('hidden');
      return;
    }
    if (file.size > 20 * 1024 * 1024) {
      fileInput.value = '';
      preview.classList.add('hidden');
      setStatus('Choose a media file no larger than 20 MB.', true);
      return;
    }

    previewUrl = URL.createObjectURL(file);
    const media = file.type.startsWith('image/') ? document.createElement('img')
      : file.type.startsWith('video/') ? document.createElement('video')
        : file.type.startsWith('audio/') ? document.createElement('audio') : null;
    if (media) {
      media.src = previewUrl;
      media.className = file.type.startsWith('image/') ? 'mx-auto max-h-72 w-auto max-w-full rounded-lg object-contain' : 'w-full';
      if (media instanceof HTMLVideoElement || media instanceof HTMLAudioElement) {
        media.controls = true;
        media.preload = 'metadata';
      }
      preview.append(media);
    }
    const label = document.createElement('p');
    label.className = 'mt-2 truncate text-xs text-slate-500';
    label.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(1)} MB`;
    preview.append(label);
    preview.classList.remove('hidden');
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!fileInput.files[0]) {
      setStatus('Choose an image, audio, or video file first.', true);
      return;
    }
    if (!form.elements.provider_consent.checked) {
      setStatus('Confirm the Google Gemini data-sharing notice before generating.', true);
      return;
    }

    results.classList.add('hidden');
    generateButton.disabled = true;
    generateButton.textContent = 'Generating...';
    status.classList.add('hidden');
    try {
      const response = await fetch(`${window.location.pathname.replace(/[^/]*$/, '')}api/media_ai.php`, {
        method: 'POST',
        body: new FormData(form),
        headers: {'Accept': 'application/json'}
      });
      let payload;
      try {
        payload = await response.json();
      } catch {
        throw new Error('The server returned an invalid response. Please try again; if it persists, contact the site administrator.');
      }
      if (!response.ok) throw new Error(payload.error || 'Could not generate results. Please try again.');
      const keywords = Array.isArray(payload.keywords) ? payload.keywords : [];
      const hashtags = Array.isArray(payload.hashtags) ? payload.hashtags : [];
      if (!keywords.length && !hashtags.length) throw new Error('No usable results were returned. Try another file.');
      keywordsOutput.value = keywords.join(', ');
      hashtagsOutput.value = hashtags.map((tag) => `#${tag}`).join(' ');
      results.classList.remove('hidden');
      setStatus('Your results are ready. Edit, copy, or download them below.', false);
    } catch (error) {
      setStatus(error instanceof Error ? error.message : 'Could not reach the server. Please try again.', true);
    } finally {
      generateButton.disabled = form.dataset.hasGeminiKey !== 'true';
      generateButton.textContent = 'Generate keywords & hashtags';
    }
  });

  document.getElementById('keywordsCopy').addEventListener('click', async () => {
    try {
      const resultText = `Keywords\n${keywordsOutput.value}\n\nHashtags\n${hashtagsOutput.value}`;
      await navigator.clipboard.writeText(resultText);
      setStatus('Keywords and hashtags copied.', false);
    } catch {
      setStatus('Could not access the clipboard. Copy the results manually.', true);
    }
  });

  const copyResult = async (value, label) => {
    if (!value.trim()) {
      setStatus(`There are no ${label.toLowerCase()} to copy.`, true);
      return;
    }
    try {
      await navigator.clipboard.writeText(value.trim());
      setStatus(`${label} copied.`, false);
    } catch {
      setStatus(`Could not access the clipboard. Copy the ${label.toLowerCase()} manually.`, true);
    }
  };

  document.getElementById('copyKeywords').addEventListener('click', () => copyResult(keywordsOutput.value, 'Keywords'));
  document.getElementById('copyHashtags').addEventListener('click', () => copyResult(hashtagsOutput.value, 'Hashtags'));

  document.getElementById('keywordsDownload').addEventListener('click', () => {
    const resultText = `Keywords\n${keywordsOutput.value}\n\nHashtags\n${hashtagsOutput.value}`;
    const url = URL.createObjectURL(new Blob([resultText], {type: 'text/plain;charset=utf-8'}));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'lightningroot-keywords-hashtags.txt';
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  });

  window.addEventListener('beforeunload', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
  });
})();
