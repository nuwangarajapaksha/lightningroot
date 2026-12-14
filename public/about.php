<?php
$pageTitle = 'About';
$pageDescription = 'Explore LightningRoot capabilities: image analysis, file conversion, keyword generation, captions, and subtitles.';
require_once __DIR__ . '/../includes/header.php';

$live = ['Image Analysis Gauges', 'File Format Conversion', 'Keyword & Hashtag Generator', 'Captions & Subtitles', 'Histogram','RGB Histogram','Luma Histogram','Waveform Monitor','RGB Parade','Vectorscope','False Color','Zebra Pattern','Clipping Detection','Focus Peaking','Sharpness Meter','Blur Detection','Noise Meter','SNR Meter','Contrast Meter','Dynamic Range Meter','Color Distribution','Cumulative Histogram','FFT / Frequency Spectrum','Edge Detection','Gradient / Saliency Map'];
$categories = [
  // 'Histograms & Distributions' => ['Histogram','RGB Histogram','Luma Histogram','2D Histogram','Joint Histogram','Cumulative Histogram','CDF','Grayscale Histogram','Color Histogram','Color Distribution'],
  // 'Waveform & Scopes' => ['Waveform Monitor','Luma Waveform','RGB Waveform','YC Waveform','RGB Parade','Parade','YCbCr Parade','Vectorscope','YUV Vectorscope','Chroma Waveform','IRE Meter','Exposure Meter'],
  // 'Exposure & Clipping' => ['Zebra Pattern','False Color','Clipping Warning','Highlight Warning','Shadow Warning','RGB Clipping Indicator'],
  // 'Sharpness & Focus' => ['Focus Peaking','Edge Detection','Sharpness Meter','Laplacian / Variance Sharpness','Blur Detection','MTF','Local Contrast Meter'],
  // 'Noise & Signal Quality' => ['Noise Meter','SNR','Noise Distribution'],
  // 'Composition Guides' => ['Grid','Rule of Thirds Grid','Golden Ratio Grid','Golden Spiral','Center Crosshair','Horizon Level','Aspect-Ratio Guides','Safe Area Guides','Crop Guides','Perspective Grid','Leading-Line Guides'],
  // 'Profiles & Curves' => ['Intensity Profile','Pixel-Value Plot','RGB Channel Profile','Gamma Curve','Tone Curve','Transfer Curve','Entropy Measurement','Contrast Measurement','Dynamic Range Measurement'],
  // 'Frequency Analysis' => ['Wavelet Analysis','FFT','Frequency Spectrum','Power Spectrum','Fourier Magnitude Spectrum'],
  // 'Maps & Vision' => ['Edge-Density Map','Gradient Magnitude','Heat Map','Saliency Map','Depth Map','Optical-Flow Visualization'],
  'Services' => ['Image Analysis Gauges', 'File Format Conversion', 'Keyword & Hashtag Generator', 'Captions & Subtitles', 'Document Scanning', 'Image Editing', 'PDF Tools', 'API Access'],
];
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
  <?php render_breadcrumbs(); ?>
  <div class="max-w-3xl mx-auto text-center mb-14">
    <h1 class="text-3xl font-bold text-slate-900 mb-4">About LightningRoot</h1>
    <p class="text-slate-600 leading-relaxed mb-4">LightningRoot.com is a home for practical, browser-based image and file tools, including professional image analysis gauges and a converter for common image, PDF, document, media, archive, and spreadsheet formats.</p>
    <p class="text-slate-600 leading-relaxed">Every gauge runs directly in your browser: nothing is uploaded unless you choose to save a result to your account, which helps keep your files private and analysis instant.</p>
  </div>

  <div class="max-w-3xl mx-auto mb-12">
    <h2 class="text-2xl font-bold text-slate-900 text-center mb-3">Capabilities and roadmap</h2>
    <p class="text-center text-slate-600">Image analysis, file conversion, and Gemini-powered media tools are live. AI tools only send selected media to Google after you confirm.</p>
  </div>

  <div class="space-y-10">
    <?php foreach ($categories as $category => $items): ?>
      <section>
        <h3 class="text-lg font-semibold text-brand-800 mb-4"><?= htmlspecialchars($category) ?></h3>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <?php foreach ($items as $item): $isLive = in_array($item, $live, true); ?>
            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-4 py-3 bg-white">
              <span class="text-sm text-slate-700"><?= htmlspecialchars($item) ?></span>
              <?php if ($isLive): ?>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Live</span>
              <?php else: ?>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Soon</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
