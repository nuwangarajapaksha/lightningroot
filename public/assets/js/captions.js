(() => {
  const form = document.getElementById('captionsForm');
  if (!form) return;

  const fileInput = document.getElementById('captionsMedia');
  const preview = document.getElementById('captionsPreview');
  const status = document.getElementById('captionsStatus');
  const imageLanguageField = document.getElementById('imageCaptionLanguageField');
  const subtitleLanguageField = document.getElementById('subtitleLanguageField');
  const subtitleSettings = document.getElementById('subtitleSettings');
  const imageEditor = document.getElementById('imageCaptionEditor');
  const subtitleEditor = document.getElementById('subtitleEditor');
  const segmentsContainer = document.getElementById('subtitleSegments');
  let previewUrl = '';
  let currentImage = null;

  const setStatus = (message, isError) => {
    status.textContent = message;
    status.classList.remove('hidden', 'border', 'border-red-100', 'bg-red-50', 'text-red-700', 'border-emerald-100', 'bg-emerald-50', 'text-emerald-700');
    status.classList.add('border', isError ? 'border-red-100' : 'border-emerald-100', isError ? 'bg-red-50' : 'bg-emerald-50', isError ? 'text-red-700' : 'text-emerald-700');
  };

  const addSegment = (segment = {start: 0, end: 2, text: ''}) => {
    const row = document.createElement('div');
    row.className = 'rounded-xl border border-slate-200 bg-slate-50 p-3';
    row.dataset.subtitleSegment = '';

    const times = document.createElement('div');
    times.className = 'grid grid-cols-2 gap-3';
    [['Start (seconds)', segment.start], ['End (seconds)', segment.end]].forEach(([label, value], index) => {
      const wrapper = document.createElement('label');
      wrapper.className = 'block min-w-0';
      const title = document.createElement('span');
      title.className = 'text-xs font-semibold text-slate-600';
      title.textContent = label;
      const input = document.createElement('input');
      input.type = 'number';
      input.min = '0';
      input.step = '0.001';
      input.value = Number(value).toString();
      input.dataset.time = index === 0 ? 'start' : 'end';
      input.className = 'mt-1 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm';
      wrapper.append(title, input);
      times.append(wrapper);
    });

    const textLabel = document.createElement('label');
    textLabel.className = 'mt-3 block';
    const textTitle = document.createElement('span');
    textTitle.className = 'text-xs font-semibold text-slate-600';
    textTitle.textContent = 'Subtitle text';
    const textarea = document.createElement('textarea');
    textarea.rows = 2;
    textarea.maxLength = 2000;
    textarea.value = typeof segment.text === 'string' ? segment.text : '';
    textarea.dataset.subtitleText = '';
    textarea.className = 'mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm';
    textLabel.append(textTitle, textarea);

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'mt-2 text-xs font-semibold text-red-600 hover:text-red-800';
    remove.textContent = 'Remove segment';
    remove.addEventListener('click', () => row.remove());

    row.append(times, textLabel, remove);
    segmentsContainer.append(row);
  };

  const formatTime = (seconds, separator) => {
    const milliseconds = Math.max(0, Math.round(seconds * 1000));
    const hours = Math.floor(milliseconds / 3600000);
    const minutes = Math.floor((milliseconds % 3600000) / 60000);
    const wholeSeconds = Math.floor((milliseconds % 60000) / 1000);
    const remainder = milliseconds % 1000;
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(wholeSeconds).padStart(2, '0')}${separator}${String(remainder).padStart(3, '0')}`;
  };

  const readSegments = () => {
    const maxWords = Number(form.elements.subtitle_max_words.value);
    const maxLines = Number(form.elements.subtitle_max_lines.value);
    const maxDuration = Number(form.elements.subtitle_max_duration.value);
    const segments = Array.from(segmentsContainer.querySelectorAll('[data-subtitle-segment]')).map((row) => ({
      start: Number(row.querySelector('[data-time="start"]').value),
      end: Number(row.querySelector('[data-time="end"]').value),
      text: row.querySelector('[data-subtitle-text]').value.trim()
    }));
    let previousStart = -1;
    for (const segment of segments) {
      if (!Number.isFinite(segment.start) || !Number.isFinite(segment.end) || segment.start < 0
        || segment.end <= segment.start || segment.start < previousStart || !segment.text) {
        throw new Error('Each subtitle needs text, a valid start and end time, and chronological start times.');
      }
      const wordCount = segment.text.split(/\s+/u).filter(Boolean).length;
      const lineCount = segment.text.split(/\r\n|\r|\n/).length;
      if (wordCount > maxWords) throw new Error(`Each subtitle can contain at most ${maxWords} words.`);
      if (lineCount > maxLines) throw new Error(`Each subtitle can contain at most ${maxLines} lines.`);
      if (segment.end - segment.start > maxDuration + 0.001) {
        throw new Error(`Each subtitle can stay on screen for at most ${maxDuration} seconds.`);
      }
      previousStart = segment.start;
    }
    if (!segments.length) throw new Error('Add at least one subtitle segment first.');
    return segments;
  };

  const downloadText = (contents, filename, mimeType) => {
    const url = URL.createObjectURL(new Blob([contents], {type: mimeType}));
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  };

  fileInput.addEventListener('change', () => {
    preview.replaceChildren();
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = '';
    currentImage = null;
    imageLanguageField.classList.add('hidden');
    subtitleLanguageField.classList.add('hidden');
    subtitleSettings.classList.add('hidden');
    imageEditor.classList.add('hidden');
    subtitleEditor.classList.add('hidden');
    segmentsContainer.replaceChildren();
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
    const isImage = file.type.startsWith('image/');
    const media = isImage ? document.createElement('img')
      : file.type.startsWith('video/') ? document.createElement('video')
        : file.type.startsWith('audio/') ? document.createElement('audio') : null;
    if (media) {
      media.src = previewUrl;
      media.className = isImage ? 'mx-auto max-h-72 w-auto max-w-full rounded-lg object-contain' : 'w-full';
      if (media instanceof HTMLVideoElement || media instanceof HTMLAudioElement) {
        media.controls = true;
        media.preload = 'metadata';
      }
      preview.append(media);
      if (isImage) currentImage = media;
    }
    const label = document.createElement('p');
    label.className = 'mt-2 truncate text-xs text-slate-500';
    label.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(1)} MB`;
    preview.append(label);
    preview.classList.remove('hidden');

    if (isImage) {
      imageLanguageField.classList.remove('hidden');
      imageEditor.classList.remove('hidden');
      document.getElementById('imageCaption').value = '';
      document.getElementById('imageAltText').value = '';
    } else {
      subtitleLanguageField.classList.remove('hidden');
      subtitleSettings.classList.remove('hidden');
      subtitleEditor.classList.remove('hidden');
      addSegment();
    }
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

    const generateButton = document.getElementById('captionsGenerate');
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
      if (!response.ok) throw new Error(payload.error || 'Could not generate captions. Please try again.');
      if (payload.mediaType === 'image') {
        imageEditor.classList.remove('hidden');
        document.getElementById('imageCaption').value = payload.caption || '';
        document.getElementById('imageAltText').value = payload.altText || '';
        setStatus('Caption and alt text are ready to edit.', false);
      } else if (Array.isArray(payload.segments)) {
        subtitleEditor.classList.remove('hidden');
        segmentsContainer.replaceChildren();
        payload.segments.forEach(addSegment);
        if (!payload.segments.length) addSegment();
        setStatus(payload.segments.length ? 'Transcript ready. Edit the timing and text, then export.' : 'No speech was detected. Add subtitle segments manually.', false);
      } else {
        throw new Error('Gemini returned content in an unexpected format.');
      }
    } catch (error) {
      setStatus(error instanceof Error ? error.message : 'Could not reach the server. Please try again.', true);
    } finally {
      generateButton.disabled = form.dataset.hasGeminiKey !== 'true';
      generateButton.textContent = 'Generate captions or subtitles';
    }
  });

  document.getElementById('addSubtitle').addEventListener('click', () => addSegment());

  document.getElementById('downloadSrt').addEventListener('click', () => {
    try {
      const contents = readSegments().map((segment, index) => `${index + 1}\n${formatTime(segment.start, ',')} --> ${formatTime(segment.end, ',')}\n${segment.text}`).join('\n\n');
      downloadText(`${contents}\n`, 'lightningroot-subtitles.srt', 'application/x-subrip;charset=utf-8');
    } catch (error) {
      setStatus(error.message, true);
    }
  });

  document.getElementById('downloadVtt').addEventListener('click', () => {
    try {
      const contents = readSegments().map((segment) => `${formatTime(segment.start, '.')} --> ${formatTime(segment.end, '.')}\n${segment.text}`).join('\n\n');
      downloadText(`WEBVTT\n\n${contents}\n`, 'lightningroot-subtitles.vtt', 'text/vtt;charset=utf-8');
    } catch (error) {
      setStatus(error.message, true);
    }
  });

  document.getElementById('copyImageCaption').addEventListener('click', async () => {
    const text = document.getElementById('imageCaption').value.trim();
    if (!text) {
      setStatus('Write a caption before copying it.', true);
      return;
    }
    try {
      await navigator.clipboard.writeText(text);
      setStatus('Image caption copied.', false);
    } catch (error) {
      setStatus('Could not access the clipboard. Copy the caption manually.', true);
    }
  });

  document.getElementById('downloadCaptionedImage').addEventListener('click', () => {
    const caption = document.getElementById('imageCaption').value.trim();
    if (!currentImage || !currentImage.complete || !currentImage.naturalWidth || !caption) {
      setStatus('Choose an image and write a caption before exporting.', true);
      return;
    }

    const scale = Math.min(1, 3000 / Math.max(currentImage.naturalWidth, currentImage.naturalHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(currentImage.naturalWidth * scale);
    canvas.height = Math.round(currentImage.naturalHeight * scale);
    const context = canvas.getContext('2d');
    if (!context) {
      setStatus('Your browser could not prepare the captioned image.', true);
      return;
    }
    context.drawImage(currentImage, 0, 0, canvas.width, canvas.height);
    const padding = Math.max(4, Math.min(18, Math.round(Math.min(canvas.width, canvas.height) * 0.035)));
    const fontSize = Math.max(8, Math.min(42, Math.round(Math.min(canvas.width * 0.034, canvas.height * 0.12))));
    context.font = `600 ${fontSize}px system-ui, sans-serif`;
    const maxWidth = Math.max(1, canvas.width - padding * 2);
    const words = caption.split(/\s+/);
    const lines = [];
    let line = '';
    words.forEach((word) => {
      const candidate = line ? `${line} ${word}` : word;
      if (line && context.measureText(candidate).width > maxWidth) {
        lines.push(line);
        line = word;
      } else {
        line = candidate;
      }
    });
    if (line) lines.push(line);
    const lineHeight = fontSize * 1.35;
    const maximumLines = Math.max(1, Math.floor((canvas.height - padding * 2) / lineHeight));
    if (lines.length > maximumLines) {
      lines.length = maximumLines;
      let finalLine = lines[maximumLines - 1];
      while (finalLine && context.measureText(`${finalLine}…`).width > maxWidth) {
        finalLine = Array.from(finalLine).slice(0, -1).join('');
      }
      lines[maximumLines - 1] = `${finalLine}…`;
    }
    const boxHeight = lines.length * lineHeight + padding * 1.5;
    context.fillStyle = 'rgba(15, 23, 42, 0.82)';
    context.fillRect(0, canvas.height - boxHeight, canvas.width, boxHeight);
    context.fillStyle = '#ffffff';
    context.textBaseline = 'middle';
    lines.forEach((text, index) => context.fillText(text, padding, canvas.height - boxHeight + padding + lineHeight * (index + 0.5)));
    canvas.toBlob((blob) => {
      if (!blob) {
        setStatus('Could not export the captioned image.', true);
        return;
      }
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'lightningroot-captioned-image.png';
      link.click();
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }, 'image/png');
  });

  window.addEventListener('beforeunload', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
  });
})();
