# Neova | نوا

Neova is a Persian RTL Laravel 13 application with Blade, Tailwind 4, Alpine 3, a persistent HTML5 player and private local media storage. It serves the web UI and session-authenticated endpoints from the same origin. The application shell owns shared Alpine state. Player, upload and waveform behavior live in separate modules under `resources/js`.

## Start a new local installation

Use PHP 8.3 or later with Composer 2, SQLite, fileinfo, GD with WebP, mbstring, XML and the Laravel runtime extensions. Use PHP with pcntl for queue timeouts. Install Node 24 with npm, FFmpeg with libmp3lame and FFprobe. The development launcher uses Bash. On this workstation run `export PATH="$HOME/n/bin:$PATH"` if node is missing from PATH.

Run these commands from the project root on a **new installation**.

```bash
composer install
npm ci
test -f .env || cp .env.example .env
test -f database/database.sqlite || touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan db:seed --class=DemoSeeder
composer run dev
```

Open [Neova](http://localhost:8000). The launcher runs PHP on loopback with project-specific upload limits, Vite, the database worker and the scheduler. Stop the existing preview before starting another copy. To run with built assets, stop Vite and make sure its transient `public/hot` file is absent. Run `bash scripts/serve.sh`, `php artisan queue:work --sleep=1 --timeout=360` and `php artisan schedule:work` in separate terminals.

For an existing installation, back up the database, private storage and environment together. Keep the existing APP_KEY. Use `php artisan migrate` and `php artisan db:seed` to apply the additive migrations and initialize genres. Never run migrate:fresh on a database you need to keep.

### Local accounts and mail

The optional DemoSeeder runs only in local or testing environments. It writes randomly generated passwords keyed by username to [the private local credentials file](storage/app/private/demo-access.json). Sign in with `demo-admin`, `artist-1` or `listener-13`. Keep that file private and paired with its database. It records initial passwords only. Preserve it between runs. The seeder refuses to take over conflicting accounts.

The local mailer writes messages to `storage/logs/laravel.log`. After registration open the latest signed verification link in the same signed-in browser. After requesting password recovery use the latest reset link. Copy the complete URL from the plain text section, joining quoted-printable soft line breaks if necessary. Use the same host as APP_URL. Treat these logs as sensitive. Verification is separate from the artist badge. To promote an active email-verified member run `php artisan neova:admin member@example.org` with that person's email.

### Audio and operations

The twelve demo recordings are 14-second nonmusical pink-noise test signals. Sound generation was blocked. The seeder exercises the actual transcoder. Use [Upload](http://localhost:8000/upload) with a recording you have permission to publish to hear music.

Originals, 192 kbps MP3 streams, waveform JSON and optimized WebP images live under `storage/app/private`. Keep this directory outside the web root. No public media symlink is required. The database worker must share the same disk, database and configuration as the web process. A stalled pending track usually means no worker is running. Check `php artisan queue:failed`, the worker log and the admin jobs screen. Retry failed tracks from the studio or admin after correcting the cause. The daily neova:clean task removes files older than a day with no live references in the media directories. Soft-deleted records may lose their files. Use backups for recovery.

Default limits are AUDIO_MB=100, IMAGE_MB=5, AUDIO_SECONDS=3600, TRACK_TAGS=10 and PLAYLIST_LIMIT=500. Set FFMPEG and FFPROBE to absolute executable paths if the service PATH differs. Keep the proxy, PHP and application limits aligned. Play counts use elapsed playback reported by the client with server-side qualification and deduplication. They are unsuitable for royalty accounting.

## Production checklist

- Provision a separate database, a new production key on first install, a persistent private volume and restricted environment secrets. Exclude local logs, development credentials, backups, SQLite files and public/hot from the release. Serve only the public directory over HTTPS. Keep debug and Vite dev services off.
- Set APP_ENV=production, APP_DEBUG=false, APP_NAME=Neova, APP_LOCALE=fa, APP_URL to the exact HTTPS origin, SESSION_SECURE_COOKIE=true, SESSION_DRIVER=database, CACHE_STORE=database and QUEUE_CONNECTION=database. Configure trusted proxy handling for the deployment topology.
- Set DB_CONNECTION=mysql with DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD for a dedicated utf8mb4 database. Rehearse migrations against a staging clone. This release was tested on SQLite.
- Set MAIL_MAILER=smtp, MAIL_SCHEME, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS and MAIL_FROM_NAME according to the provider. Verify delivery and signed links against the final origin.
- Install production dependencies with `composer install --no-dev --optimize-autoloader`. Build assets with `npm ci && npm run build` in the build environment. Ensure storage and bootstrap/cache are writable by the application. Set upload_max_filesize=102M, post_max_size=110M, memory_limit=384M and a reverse proxy body limit of at least 110M. Size request timeouts, temporary space and worker resources for long recordings.
- Back up first. Run `php artisan migrate --force`, `php artisan db:seed --force` for genres only, and `php artisan optimize`. Run the verified-account promotion command for the designated administrator. Keep DemoSeeder out of production.
- Supervise `php artisan queue:work --sleep=1 --timeout=360 --max-time=3600` with automatic restart. Set DB_QUEUE_RETRY_AFTER=420. Allow at least 420 seconds for graceful shutdown. Restart workers after deployments with `php artisan queue:restart`. Schedule `php artisan schedule:run` once per minute from the project root.
- Check /up, registration, mail delivery, password recovery, a rights-cleared upload, playback, byte ranges, private access, moderation and database backups before opening traffic. Monitor disk usage, worker failures and queue latency. Test a restore. For rollback stop writes and workers, restore the previous release and compatible database and media snapshot together, refresh cached configuration and restart workers.

## Local verification record

Run `php artisan test --compact` using the isolated testing configuration, `npm run build`, `composer audit` and `vendor/bin/pint --test app routes tests/Feature database/seeders`. Tests require the FFmpeg tools. The suite passed 20 tests and 272 assertions, including fresh SQLite migrations, two demo seeds, all five upload formats, signed emails, ownership, private artwork, stream ranges, social data, notifications, reports and moderation. Composer reported no advisories after updating Carbon. The Vite production build and Blade compilation passed.

Browser checks covered guest playback across navigation, waveform seeking, search, login prompts, registration and verification, profile image editing, upload and processing, privacy changes, sign-in again, social actions, playlist ordering, reporting, hiding and restoring a track and reviewing the moderation log. The representative track page showed no horizontal overflow at 1440×900, 1280×720, 1024×768, 768×1024, 390×844 and 360×800. No uncaught JavaScript errors were observed during these journeys. Notification delivery across accounts was checked in automated tests. The local QA account neova-check remains a regular member with private test content.

No live deployment, production SMTP, MySQL server, multi-browser matrix, full hour recording or concurrent load test was performed. The demo albums each contain one recording. The generated test signals check playback and waveform behavior only.
