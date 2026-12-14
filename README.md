# LightningRoot.com

A document & image analysis tools website built with **PHP, JavaScript, HTML, Tailwind CSS, and PostgreSQL**.

## What's included

- Responsive marketing site (home and about) with header, mobile nav, footer, and a contact form built into the footer.
- **21 fully working image-analysis gauges**, computed live in the browser on canvas — no server-side image processing needed:*
  1. Histogram
  2. RGB Histogram
  3. Luma Histogram
  4. Waveform Monitor
  5. RGB Parade
  6. Vectorscope
  7. False Color
  8. Zebra Pattern
  9. Clipping Detection
  10. Focus Peaking
  11. Sharpness Meter (Laplacian variance)
  12. Blur Detection
  13. Noise Meter
  14. SNR Meter
  15. Contrast Meter
  16. Dynamic Range Meter
  17. Color Distribution
  18. Cumulative Histogram
  19. FFT / Frequency Spectrum
  20. Edge Detection
  21. Gradient / Saliency Map
- **Browser-based File Converter** at `/converter.php`: images (JPEG, PNG, WebP, and browser-decodable images) to JPEG/PNG/WebP; image/PDF to PDF and PDF pages to ZIP; TXT/Markdown/HTML/DOCX text conversion; audio (MP3/WAV/AAC) and video (MP4/WebM) transcoding; ZIP creation/recompression; and CSV/JSON/XLS/XLSX conversion.
- Converter quality, dimensions, bitrate, or compression controls where applicable. Files are processed in the browser and are not uploaded. Some conversions are lossy (PDF pages are rasterized; DOCX text conversion does not retain page layout). Output size depends on the source and chosen settings and may increase.
- **Keyword and Hashtag Generator** at `/keywords.php`: choose keyword and hashtag counts and their output languages, generate editable results from images, audio, or video, then copy or download them.
- **Captions and Subtitles** at `/captions.php`: choose the output language and maximum words, lines, and display duration per generated subtitle. Edit captions and subtitles, export subtitles as SRT or WebVTT, and download an image with its caption overlaid. Manual editing and export are available without AI.
- Media AI generation uses each account's own Google Gemini API key. Keys are encrypted with AES-256-GCM before database storage. Selected files are sent to Gemini only after the user checks the data-sharing consent; temporary Gemini uploads are deleted after processing when possible. Google may retain free-tier content under its current terms, so users should review the provider's data policy and pricing. Uploads are limited to 20 MB.
- An About page roadmap listing all 69 gauges and document services, grouped by category, each flagged **Live** or **Soon** — ready for you to wire up more analyses over time without redesigning the site.
- User accounts with first and last name, unique email and mobile number, email-or-mobile login, passwords requiring at least 8 characters plus uppercase, lowercase, number, and symbol, confirmation, profile editing, and optional password changes. Sign-in and sign-up forms open in popups from the site navigation. Users can request one-time password reset links by email; admins can email a reset link directly to an active user's registered address. An optional "Save to my account" action on the analyze page stores the uploaded image + its numeric gauge summary (sharpness, noise, SNR, contrast, dynamic range, clipping %) as JSON.
- **Admin panel** (`/admin`) restricted to `role = 'admin'` users: overview stats, an uploads-per-day chart, a users table, and an uploads table with quick previews and key metrics.

## Tech notes

- Frontend uses Tailwind via CDN with a custom **blue/white brand palette** (`brand-50`…`brand-950`), Inter font, and full mobile responsiveness (hamburger nav, responsive grids).
- All gauge math (histograms, Sobel edge detection, Laplacian-variance sharpness, box-blur based noise estimate, a small discrete Fourier transform for the frequency spectrum, a center-surround saliency approximation, etc.) lives in `public/assets/js/gauges.js`, fully commented, so you can extend it with the remaining 48 gauges later.
- Heavy pixel operations (Sobel, Laplacian, FFT, saliency) run on a **downscaled copy** of the image (max ~400px) for performance; simple stats like histograms and waveforms run on the full-resolution image.
- PHP is plain, framework-free, and uses PDO with prepared statements throughout.
- Media generation uses Gemini's Interactions API and Files API from authenticated, CSRF-protected PHP endpoints; provider responses are validated before they are returned to the browser.
- The converter loads PDF, DOCX, spreadsheet, ZIP, and FFmpeg WebAssembly libraries on demand from public CDNs. Audio/video conversion needs a modern browser with cross-origin isolation; the converter response sets `Cross-Origin-Opener-Policy: same-origin` and `Cross-Origin-Embedder-Policy: credentialless` for `SharedArrayBuffer` support.

## Setup

1. **Database**: create a PostgreSQL database and user, then load the schema:
   ```bash
   createdb lightningroot
   psql -d lightningroot -f sql/schema.sql
   ```
   Create the first administrator manually with a password hash generated by PHP's `password_hash()`. Do not store a plain-text administrator password in the schema or source code.

2. **Configuration**: put all database and mail settings in the local `.env` file. The application does not use hardcoded credential fallbacks.

   Configure a separate, stable server-side encryption secret named `USER_API_KEY_ENCRYPTION_KEY` in the local `.env` file or web-server environment (do not put it in JavaScript, the database, or source control). Generate a random value of at least 32 characters, for example with PHP's `bin2hex(random_bytes(32))`. Keep it backed up and unchanged; changing it without re-encrypting saved keys makes those keys unreadable. Changes in `.env` are loaded on the next request; restart Apache if configuring the variable in Apache's environment. For the PHP built-in server, set this environment variable in the same PowerShell session before running `php -S`. This is not a user's Gemini API key. Each user adds their own Gemini API key under **My Profile → Google Gemini API key**.

   The footer contact form uses Gmail SMTP through PHPMailer. Enable 2-Step Verification on the Gmail account, create a Google App Password under **Google Account → Security → App passwords**, and configure these Apache environment variables in `C:\xampp\apache\conf\httpd.conf`:
   ```apache
   SetEnv GMAIL_SMTP_USER your-gmail-address@gmail.com
   SetEnv GMAIL_APP_PASSWORD your-16-character-app-password
   SetEnv CONTACT_EMAIL your-receiving-address@gmail.com
   ```
   Restart Apache after changing them. Never put the App Password in PHP files, JavaScript, Git, or the database. `GMAIL_SMTP_HOST` and `GMAIL_SMTP_PORT` must also be present in `.env`.

   Password recovery also requires `APP_BASE_URL` to be set to the canonical public base URL of the application, such as `https://example.com` when `public/` is the document root, or `https://example.com/lightningroot/public` when the app is served beneath that path. Do not include a query string or fragment. Reset links expire after one hour and can only be used once. Configure this value before enabling password recovery; SMTP settings above must be valid for reset email delivery.

   In **Admin → Users**, choose **Send reset link** to email an active user a secure, one-time password reset link.

3. **Web server**: point your document root at the `public/` folder (Apache/Nginx/PHP built-in server). Example for local testing:
   ```bash
   cd public
   php -S localhost:8000
   ```
   Then visit `http://localhost:8000`.

   For media uploads, enable PHP's `fileinfo`, `curl`, and `openssl` extensions and set `upload_max_filesize` to at least `21M`, `post_max_size` to at least `22M`, and `max_execution_time` to at least `600` in the active PHP configuration.

4. **Uploads folder**: `uploads/` (outside `public/` is safer, but this build serves previews from `public/uploads` via `/admin/uploads.php` — for production, consider moving uploads outside the web root and serving them through a small PHP script that checks admin auth).

5. **Domain**: when deploying to `lightningroot.com`, point DNS at your host, set the document root to `public/`, and enable HTTPS (e.g. via Let's Encrypt).

## Structure

```
config/         DB connection, auth/session helpers, encrypted Gemini credentials
includes/       header.php, footer.php (contact form and contact bar live here)
public/         web root — pages, /api, /admin, /assets/js
sql/schema.sql  PostgreSQL schema + default admin account
uploads/        saved images referenced by admin panel
```

## Next steps (suggested)

- Wire up the remaining ~48 gauges in the About page roadmap (composition grids, curves, wavelet/depth/optical-flow maps) as new functions in `gauges.js`.
- Add password-reset flow and email verification.
- Add scanning and editing services as new top-level sections.
- Move uploads outside the web root and add a signed-URL or admin-gated download script.
