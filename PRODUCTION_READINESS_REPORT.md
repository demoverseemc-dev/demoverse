# DEMOVERSE — Production Readiness & QA Report

**Date:** 2026-12-08 · **Scope:** Phase 1 + Phase 2 (Premium, gallery, video, verification, dark mode). Phase 3 not started.
**Stack:** Laravel 13.45 · PHP 8.5.12 (local) · SQLite · Fortify · Blade + Tailwind v4 + Alpine · Vite · Sakuga elements.

## 1. Summary

| Area | Result |
|---|---|
| Regression tests | **802 passed, 0 failed** (4,230 assertions, 128 s) |
| Frontend build | **Success** (`npm run build`, no warnings) |
| Dependency audits | `composer audit`: no advisories · `npm audit`: 0 vulnerabilities |
| Real-browser QA | **288 page loads** (Edge, desktop/tablet/mobile × light/dark, 4 roles): 0 console errors, 0 overflow, 0 broken images after fixes |
| Bugs found in QA | **9 found, 9 fixed** (section 3) |
| Database | Not migrated in this pass (no new migrations); real DB untouched: 19 users, all data intact |
| Live payments | **Not enabled.** Live PayMongo keys are refused unless `PAYMONGO_ALLOW_LIVE=true` |
| GitHub push | **Blocked (HTTP 403)**: account permission issue, instructions in section 7 |

## 2. How the testing was done

- **Browser:** headless Microsoft Edge driven over the DevTools protocol. It ran against a **copy** of the database, so the real database was never touched. Viewports: desktop 1440×900, tablet 820×1180 (touch), mobile 390×844 (touch). Each page was loaded in light and dark mode.
- **Roles and pages:** guest (21 pages, including public profiles and project pages), free member (13), Premium member (8), admin (6 admin views). Every load was checked for console errors, failed requests, horizontal overflow, broken images, light "islands" in dark mode and low-contrast text.
- **Flows run in the real browser:**
  - Gallery: uploaded 3 photos and 1 real browser-recorded MP4 through the real file picker, reordered and reloaded (order kept), opened the viewer, navigated with the keyboard, played the video (playing, poster frame present), swiped on mobile (index advanced), closed with Escape.
  - Profile customization: Midnight theme, teal accent and Ocean banner on a public profile.
  - Admin verification and Premium dashboards on tablet and mobile.
  - Premium page and the subscription panel in settings.
  - Messages composer, and avatar upload with its progress bar.
- **Screenshots** were reviewed by eye for every area listed in the request.

## 3. Bugs found and fixed

| # | Area | Problem | Fix |
|---|---|---|---|
| 1 | **Video uploads** | Real browser recordings were **rejected** as "couldn't read this video's length": Chrome/Edge MediaRecorder and screen recorders write *fragmented* MP4 and WebM with no duration header. | `VideoProbe` now reads fragmented MP4 (`moof`/`trun` sample durations) and WebM clusters/blocks. Tested with real Edge recordings (`tests/Fixtures/videos/`). |
| 2 | **Gallery viewer** | After the first next/previous, **every slide appeared at once**, squeezed side by side. Alpine's string `:style` binding replaced the `display:none` set by `x-show`. | Object-style binding in `components/projects/gallery.blade.php`; the same latent pattern was fixed in the message reaction menu. |
| 3 | **Dark mode / profile themes** | Profile tabs (Portfolio / Projects / Commissions / Activity) were **unreadable** (dark purple on navy) in dark mode and on the Midnight/Neon profile themes. | Host-level `::part(tab)` color and a border override for dark surfaces. Sakuga source untouched. |
| 4 | **Premium page (mobile)** | "See what you get" panel text was **cut off** on phones; the tab row widened the grid column. | Explicit `minmax(0,1fr)` column on small screens. |
| 5 | **Premium page (mobile)** | The Free vs Premium table needed sideways scrolling, so the **Premium column was hidden** on phones. | Tighter cell padding on phones; all three columns now fit at 390 px. Desktop is unchanged. |
| 6 | **Landing page** | In dark mode the marketing page (fixed light art direction) rendered with mismatched dark surfaces. | `theme-lock="light"` on the landing layout only; every other page still follows the user's theme. Light stays the default. |
| 7 | **Sakuga corner glitch** | Idle hidden progress bars painted their effect canvas at the page's top-left corner. | Idle bars are parked off-screen (`.dv-offstage`) instead of `display:none`. |
| 8 | **Upload progress** | Regression from fix 7, caught in browser QA: the progress bar stayed off-screen during uploads. | Object-style class binding so the parking class is removed while uploading. Re-verified in the browser. |
| 9 | **Dark-mode toggles** | Sakuga toggle sprites (fixed white palette) glared on dark surfaces. | Host CSS filter in dark mode only. |

Also checked and found correct: theme switch persistence (account vs browser), "Coming soon" footnote, verified badges, the admin's own-request lock, the pending-count badge, and the message Send button (an earlier automated contrast flag was a false positive).

## 4. FFmpeg (video compression, thumbnails, H.264 MP4)

**Before:** no server-side processing. Videos were stored as uploaded, and the poster frame was captured in the browser.

**Now (optional, off by default):**

| Piece | What it does |
|---|---|
| `App\Support\FFmpeg` | Runs ffmpeg/ffprobe as argument lists (no shell, so file names can't inject commands). Output: **H.264 + AAC MP4**, `yuv420p`, at most 1080 px tall, `+faststart` so playback starts before the download finishes. Also produces a JPEG poster frame and reads duration and codec with ffprobe. |
| `App\Jobs\ProcessProjectVideo` | Queued after each upload. Replaces the original only if it isn't already a web-ready MP4 (WebM, MOV, HEVC) **or** the conversion is smaller. Adds a poster frame if the browser didn't send one. The new file is stored and the DB rows (gallery item and storage record) are updated in one transaction **before** the original is deleted. Any failure leaves the video exactly as it was. Deleting the item meanwhile discards the result. |
| `php artisan demoverse:process-videos` | **Existing uploads are never changed automatically.** This command processes them on request. Options: `--dry-run` to list, `--id=` for specific items, `--all` to re-compress MP4s, `--sync` to run without the queue. |
| Upload length check | ffprobe is used as a fallback when the built-in reader can't determine a length. |
| Settings | `FFMPEG_BINARY`, `FFPROBE_BINARY`, `FFMPEG_TIMEOUT`, `FFMPEG_CRF`, `FFMPEG_PRESET`, `FFMPEG_MAX_HEIGHT` (in `.env.example`) |

Compatibility: existing videos keep their URLs. Each gallery item still records its own disk, so local → R2 moves keep working. No migration was needed.
**Tested:** 9 feature tests with simulated ffmpeg/ffprobe (conversion, storage recount, poster creation, keep-original rules, failure safety, disabled mode, deleted item, command). **Not yet run against a real ffmpeg binary**: none is installed on this machine (section 8).

## 5. Security review

| Area | Finding |
|---|---|
| Authentication | 60 of the 62 state-changing routes require `auth` + `verified`. The two exceptions are the contact form (throttled) and the PayMongo webhook (HMAC signature verified, CSRF-exempt by design). |
| Authorization | Gallery, photo, video and chunk routes call `authorize('update', $project)`. Media is checked to belong to the project (404 otherwise). Video upload sessions are bound to the same user **and** project. |
| Admin permissions | `can:access-admin` (`users.is_admin`, set only by `php artisan demoverse:admin`). `is_admin`, verification and subscription fields are **not mass-assignable**. Admins can't approve their own verification. Every admin action is written to the audit log. Admin routes are throttled. |
| Upload security | Images: `image` rule (SVG rejected) + extension allow-list (jpg/png/webp/gif), checked against the real content; max 8 MB. Videos: real type sniffed with `finfo`, real duration read from the file; the browser's claims are never trusted. Stored names are random UUIDs with an extension derived from content. Upload claims are scoped to the owner and kind. |
| Storage limits | Checked under a per-user lock before storing (images and videos). Video size is also checked before any bytes are sent. Plan limits for gallery photos, video length and size are enforced server-side. |
| Rate limits | uploads, video-chunks, actions, messages, checkout, contact, webhook |
| **Added: security headers** | Every web response now sends `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` (clickjacking), `Referrer-Policy: strict-origin-when-cross-origin`, and a `Permissions-Policy` that disables camera, microphone, location and payment. Tested. |
| Secrets | `.env`, `.env.backup-before-demonverse` and `database/*.sqlite*` are git-ignored. No keys in frontend code. The services check never prints secrets (tested). |
| Dependencies | composer and npm audits are clean. |

Lower-risk items left as-is are listed in section 8.

## 6. Cloudflare R2 and PayMongo sandbox

**R2 (ready, not switched on):**
- `r2` disk configured (`league/flysystem-aws-s3-v3` installed). Uploads go to R2 when `DEMOVERSE_UPLOADS_DISK=r2` is set.
- Each file records its disk, so existing local files keep working after the switch.
- Needs: `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT` (`https://<ACCOUNT_ID>.r2.cloudflarestorage.com`), `R2_URL` (public bucket URL or custom domain).
- Video chunks are always assembled on the server's local disk, then moved to R2.

**PayMongo (sandbox-ready, live blocked):**
- Uses `PAYMONGO_SECRET_KEY` / `PAYMONGO_PUBLIC_KEY` (test keys `sk_test_` / `pk_test_`), `PAYMONGO_WEBHOOK_SECRET`, and the webhook URL `https://<domain>/webhooks/paymongo`.
- `sk_live_` keys are refused, and live-mode webhooks are ignored, unless `PAYMONGO_ALLOW_LIVE=true`. That setting is `false` and was **not** changed.
- Without keys, checkout shows "coming soon". There are no fake payments and no hard-coded Premium accounts.

**New:** `php artisan demoverse:check-services [--write]`. It reports:
- the uploads disk and any missing R2 settings, and with `--write` it writes, reads back and deletes a test file
- PayMongo mode (test key / live key refused) and whether the webhook secret is set
- whether FFmpeg and ffprobe run
- the queue driver

It exits with an error if anything is wrong. Local result: `public` disk, PayMongo not configured, FFmpeg off, queue `database`.

## 7. GitHub access (HTTP 403)

**Checked:**
- Remote: `https://github.com/demoverseemc-dev/demoverse.git` (currently empty).
- Credential helper: Git Credential Manager, signed in as **`franczsy`**. The `gh` CLI is not installed.
- Read access: works.
- `git push --dry-run`: `Permission to demoverseemc-dev/demoverse.git denied to franczsy` (403).

**Cause:** the repository belongs to the `demoverseemc-dev` account, and `franczsy` has no write access to it.

**Fix (choose one):**
1. **Add a collaborator (simplest):** signed in to GitHub as `demoverseemc-dev`, open the repo → Settings → Collaborators → *Add people* → `franczsy` (Write). Then, as `franczsy`, accept the invitation from email or github.com/notifications.
2. **Push as the owner:** run `git credential-manager github logout franczsy`. The next `git push -u origin main` opens a browser sign-in; sign in as `demoverseemc-dev`.
3. **Fine-grained token:** as `demoverseemc-dev`, go to Settings → Developer settings → Fine-grained tokens. Select only this repo, with *Contents: Read and write*. Use it as the password on the next push. It is stored by Credential Manager; don't put it in the remote URL.

Then check with `git push --dry-run origin main` before pushing. **Nothing was pushed.**

## 8. Remaining issues and limitations

| Priority | Item |
|---|---|
| Medium | **FFmpeg not run with a real binary.** Install ffmpeg on the host, set `FFMPEG_BINARY`/`FFPROBE_BINARY`, run `demoverse:check-services`, upload one WebM, and confirm it converts. |
| Medium | **Trusted proxies are loopback-only** (`bootstrap/app.php`). Behind Cloudflare or a load balancer, set the proxy IPs there, or HTTPS URLs and client IPs (used by rate limits) will be wrong. |
| Medium | **GitHub push blocked** (section 7). |
| Low | A converted video can come out slightly larger than the original (e.g. a WebM converted to MP4). The storage total is recounted honestly, so a member near their limit could go slightly over. They are not blocked, but new uploads are. |
| Low | A member could attach one of their own uploaded images to two items. Deleting one then removes the image from the other. It only affects their own content. |
| Low | No Content-Security-Policy yet. Alpine's expression evaluation needs `unsafe-eval`; plan a CSP in a later phase. |
| Low | The pending verification request from the admin account (test data) can only be reviewed by a **different** admin, or cancelled in Settings → Verification. |
| Info | Uncommitted local edit, not made by Claude: in `settings/partials/verification.blade.php` the blue/gold badge explanation is commented out. It was left as-is and **not** included in the QA commit. |
| Info | Live payments, email delivery (`MAIL_MAILER=log`) and R2 remain off until real credentials are added. |

## 9. Hosting requirements

- **PHP 8.3+** (8.5 tested) with `pdo_sqlite` or `pdo_mysql`/`pdo_pgsql`, `fileinfo` (required for upload type checks), `mbstring`, `openssl`, `curl`, `xml`, `ctype`, `tokenizer`, `bcmath`. GD and Imagick are **not** required.
- **Composer 2**, plus **Node 20+** for `npm ci && npm run build` (or build in CI and upload `public/build`).
- **Database:** SQLite works for a small launch. MySQL 8 or PostgreSQL is recommended once traffic grows. Run `php artisan migrate --force` (all migrations are additive) and **back up first**.
- **Queue worker** (always running): `php artisan queue:work --tries=2 --timeout=3720`. Needed for video processing and notifications. Use Supervisor or the host's worker feature.
- **Scheduler:** cron `* * * * * php artisan schedule:run`. It runs `demoverse:prune-uploads` daily and `demoverse:premium-maintain` hourly.
- **Uploads:**
  - web server body limit **≥ 8 MB** (nginx `client_max_body_size 10m`)
  - PHP `upload_max_filesize`/`post_max_size` **≥ 10M**
  - video chunks are 5 MB
  - run `php artisan storage:link` if using the local `public` disk
  - keep a few GB of free local disk for video assembly and processing
- **Optional:** `ffmpeg` + `ffprobe` (any recent static build) for video conversion.
- **HTTPS** with `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, and a real `APP_URL`.
- **Mail:** a transactional provider (SMTP, Resend, Postmark, …) for email verification and password resets.
- **After deploy:** `php artisan config:cache route:cache view:cache event:cache`, then `php artisan demoverse:check-services --write`.
- Laravel Cloud, Forge + a VPS, or any PHP host with a persistent worker meets these requirements. Plain shared hosting without a queue worker or cron does not.

## 10. Changes in this QA pass

- **Fixes:** `VideoProbe`, gallery viewer, reaction menu, upload/composer progress, Premium page mobile layout, dark-mode Sakuga tabs and toggles, landing theme lock.
- **New:** FFmpeg wrapper, job and command; security headers middleware; services check command; FFmpeg entries in `.env.example`.
- **Tests:**
  - `VideoProcessingTest` (9), `SecurityHeadersTest` (2), `CheckServicesTest` (3)
  - `VideoUploadTest`: 3 new tests
  - `VideoProbeTest`: fragmented MP4, live WebM and real recordings, 11 cases in total
- **No migrations, no dependency changes, no data deleted.** QA test files were removed from storage. Two avatar files uploaded through the real app during this time were kept.
