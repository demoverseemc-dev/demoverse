# DemoVerse Premium — Phase 2 Report

**Date:** December 8, 2026
**Stack:** Laravel 13.45 · PHP 8.5 · SQLite (local) · Blade, Alpine and Tailwind v4 · Fortify for sign-in

## Summary

Phase 2 is built and tested. It adds:

- multi-photo project galleries
- video uploads
- Premium profile customization
- dark mode for everyone
- a staff-run verification system with blue and gold badges

The full regression suite passes: **780 tests, 0 failures**.

No existing data was lost. Live payments are still off: PayMongo stays in simulated mode until real keys are added. Phase 2 has **not been committed yet**, and nothing has been pushed to GitHub (see sections 7 and 8).

---

## 1. Test results

Full suite run with `php artisan test --compact` after all Phase 2 changes:

| | Count |
|---|---|
| **Tests passed** | **780** |
| **Tests failed** | **0** |
| Assertions | 4,058 |
| Run time | about 2 minutes 20 seconds |

That is the 711 tests that existed before Phase 2, all still passing, plus 69 new Phase 2 tests.

### New Phase 2 tests (69)

| Test file | Tests | What it covers |
|---|---|---|
| `tests/Feature/Premium/ProjectGalleryTest.php` | 15 | 10 vs 30 photo limits; the limit follows the owner's plan; team editors; access denied for others; reordering; captions; file deletion; media kept after Premium ends; the public gallery and viewer |
| `tests/Feature/Premium/VideoUploadTest.php` | 14 | Chunked uploads with thumbnails; MP4, MOV and WebM; 3 vs 15 minute and 100 vs 500 MB limits; fake or unreadable files rejected; resuming after an out-of-order chunk; canceling; uploads belong to their uploader; Cloudflare R2 storage; old local files still work |
| `tests/Unit/VideoProbeTest.php` | 6 | Reading a video's length from MP4, MOV and WebM headers; files with no length or that aren't videos |
| `tests/Feature/Premium/ProfileCustomizationTest.php` | 10 | Free members blocked; Premium saves and visitors see it; only offered options accepted; style kept after expiry and restored on renewal; animated images Premium-only and GIF/WebP-only; still images as fallback; reset |
| `tests/Feature/Settings/ThemePreferenceTest.php` | 8 | Light by default; guests and members; saved to the account; no flash of the wrong theme; system mode; validation |
| `tests/Feature/Premium/VerificationTest.php` | 16 | Request form; one request in review at a time; withdrawing; Premium never verifies; admin-only access; approve, decline, grant, change and revoke, all audited; admins can't review themselves; blue vs gold badges; Premium and verified badges together; command-line option |

### Existing tests changed

- `tests/Feature/Premium/PremiumPagesTest.php` used to check that the Premium page shows "Coming soon". Every listed Premium feature now ships, so it now checks that the label is **not** shown.

### Bugs found and fixed during testing

- **Verified badge crash.** The badge component had a Blade parsing error that would have crashed every page showing a verified badge (profiles, messages, projects and more).
- **Missing checkmarks.** Three checkmark icons in the new theme and accent pickers failed to render because of how a Blade attribute was written.

---

## 2. Frontend build

`npm run build` succeeds with no errors or warnings.

| Bundle | Size | Gzipped |
|---|---|---|
| `app.css` | 166.9 kB | 29.8 kB |
| `app.js` | 140.4 kB | 46.3 kB |
| `landing.css` | 13.7 kB | 3.4 kB |
| `landing.js` | 9.8 kB | 3.6 kB |

All Blade templates compile (`php artisan view:cache`), and Laravel Pint reports no formatting issues.

---

## 3. What was built

### 3.1 Project photo gallery

- **Limits:** Free projects hold **10 photos**, Premium projects **30**. The limit follows the project owner's plan, so team members with edit rights can add photos.
- **Upload:** drag and drop several photos at once, with a real progress bar for each. Photos are compressed to WebP in the browser before upload.
- **Ordering:** drag and drop, plus move buttons that work with a keyboard. Captions are optional.
- **Viewer:** fullscreen with arrow keys and Escape, swipe on phones, and focus kept inside the viewer.
- **Deleting:** removing a photo, a project or an account also deletes the stored files.
- **After Premium ends:** existing photos stay visible. New photos are blocked until the gallery is back under the Free limit.
- The project page has an **"Add Photos & Videos"** shortcut for anyone who can edit the project.

### 3.2 Video uploads

| | Free | Premium |
|---|---|---|
| Maximum length | 3 minutes | 15 minutes |
| Maximum size | 100 MB | 500 MB |

- **Upload:** videos are sent in 5 MB pieces that resume after a dropped connection. This avoids the server's 40 MB upload limit.
- **Server checks:**
  - Size is checked before upload starts.
  - The real file type is checked: MP4, MOV or WebM only.
  - Length is read from the video file itself, not from what the browser claims.
- **Thumbnails:** a poster frame is captured in the browser and uploaded with the video.
- **Playback:** standard video controls. Videos don't load until they are opened.
- **Storage:** local storage during development. Setting `DEMOVERSE_UPLOADS_DISK=r2` switches new uploads to Cloudflare R2. Each file records where it is stored, so local files keep working after the switch.

### 3.3 Premium profile customization

- **Accent colors:** 9 colors. Every one stays readable (at least 4.5:1 contrast) in both light and dark.
- **Themes:** Studio (the standard look), Aurora, Paper, Midnight (always dark) and Neon (always dark).
- **Portfolio layouts:** Grid, Showcase (newest piece shown large), Masonry and Compact.
- **Banners:** 6 gradient backgrounds, or the member's cover image with a slider for which part stays in view.
- **Animated images:** GIF or animated WebP profile pictures and banners. People who prefer reduced motion see the regular still image.
- **Live preview:** Settings → Profile style shows changes before saving.
- **After Premium ends:** saved choices are kept but not shown, and come back on renewal. Anyone can reset to the standard look at any time.

### 3.4 Dark mode

- Light, Dark and System options for every visitor and member. **Light is the default.**
- Available from a sun/moon menu in the top bar and from Settings → Appearance.
- Members' choice is saved to their account and follows them to other devices. Guests' choice is saved in their browser.
- Pages load in the chosen theme straight away, with no flash of the light theme.
- System mode follows the device's setting and updates when it changes.

### 3.5 Verification

- **Badges:** a **blue** badge for approved creators and a **gold** badge for approved organizations. Each has a hover and keyboard tooltip and a screen-reader label.
- **Premium never verifies an account.** The Premium and verified badges can appear side by side.
- **Request form** (Settings → Verification):
  - type, name to verify, category and reason
  - 1 to 5 links that prove identity
  - optional contact email and a confirmation checkbox
  - only one request in review at a time; members can withdraw it
- **Admin dashboard** (`/admin/verification`):
  - Tabs for requests in review, verified accounts and decided requests, with search.
  - Approve, with an optional note to the member.
  - Decline, with a required note that the member sees.
  - Verify an account directly, change its badge type, or remove verification.
- **Safeguards:**
  - Only admins can open the dashboard or take these actions.
  - Admins cannot review or change their own verification.
  - Every action is written to the admin audit log.
  - Members get an in-app notification of each decision.
- **Command line:** `php artisan demoverse:verify {username} --organization` gives the gold badge.

---

## 4. Known issues and unfinished work

### Not checked in a browser

The automated tests confirm every page and feature works and renders, but nobody has looked at the new screens yet. Before release, check these by hand:

- dark mode across all pages, especially the marketing landing page, which has its own stylesheet, and Sakuga components such as inputs and buttons
- the gallery viewer and swipe on a real phone
- the live preview and the admin dashboard on small screens

### Video limitations (the server has no ffmpeg)

- **No conversion.** Videos play exactly as uploaded. **MOV files from iPhones (HEVC/H.265) may not play in Chrome or Firefox.** MP4 (H.264) plays everywhere.
- **Some WebM files are rejected.** WebM files that don't record their length (common for browser screen recordings) are rejected with a message asking for MP4.
- **Thumbnails can be missing.** Thumbnails come from the browser. If the browser can't decode a video (for example HEVC MOV in Chrome), the video is saved without a poster image.
- **Single file only.** There is no adaptive streaming; each video is served as one file.

### Not tested against real Cloudflare R2

R2 storage is covered by tests using a simulated disk. The real R2 bucket, its keys and its public URL still need to be set up and tried once.

### Small items

- Verification decisions always appear as in-app notifications. They are also emailed when the member has email notifications on, the same as Phase 1 billing notices. Email delivery needs working mail settings in production.
- Git warns that three Blade files have Windows (CRLF) line endings. Git converts them automatically on commit, so this is harmless.

---

## 5. Security advisories

| Check | Result |
|---|---|
| `composer audit` | **No advisories found.** The 35 earlier advisories were fixed by updating Laravel (13.42 → 13.45), Symfony (8.1 → 8.2), web-auth/webauthn-lib (5.3.18), spomky-labs/cbor-php (3.5.0), spomky-labs/pki-framework (1.6.4) and their dependencies. `composer.json` is unchanged. These updates are commit `b9ed6a2`. |
| `npm audit` | **0 vulnerabilities.** |

Security measures in Phase 2:

- **Access checks:** all new routes require a signed-in, email-verified account. Gallery changes require edit rights on the project. Admin actions require admin access and are audited.
- **File checks:**
  - Uploaded videos are identified from their contents, not their names.
  - Animated images must be real GIF or WebP files.
  - Customization only accepts preset values, so members cannot inject their own colors or CSS.
- **Concurrency and abuse:** locks prevent racing uploads past the photo or storage limits. Video chunk uploads are rate-limited.
- **Secrets:** none are exposed in frontend code. No `.env`, database or backup files are tracked by git.

---

## 6. Database changes and data integrity

**Backup taken before migrating:** `database/database.sqlite.backup-before-phase-2` (ignored by git).

**Migration:** `2026_12_08_023228_add_premium_phase_two_tables`. It only adds things; nothing is renamed or dropped, and no existing values change except one: existing verified accounts get the "creator" badge type.

| Table | Change |
|---|---|
| `users` | Adds `verification_type` (nullable). Existing verified accounts are set to `creator`. |
| `user_settings` | Adds `theme`, default `light`. |
| `profiles` | Adds `avatar_animated_path`, `banner_animated_path`, `banner_focus`, `banner_preset`, `accent_color`, `profile_theme`, `portfolio_layout` (all nullable). |
| `project_media` | **New table:** gallery photos and videos (type, storage disk, path, thumbnail, size, dimensions, length, caption, order). |
| `verification_requests` | **New table:** verification requests and decisions (type, status, details, links, reviewer, decision note). |

**Record counts after Phase 2:**

| | Before | After |
|---|---|---|
| Users | 18 | 19 (see below) |
| Projects | 15 | 15 |
| Messages | 23 | 23 |
| Uploads | 10 | 10 |
| Verified accounts | 1 | 1 (now a creator badge) |

The one new user is the owner's admin account, `demoverse_team`, created on request. It exists only in the local development database. No `migrate:fresh`, `db:wipe` or rollback was run at any point.

---

## 7. Git status

| Commit | Description |
|---|---|
| `b9ed6a2` | Apply security updates for Composer advisories |
| `01d3aa4` | Add DemoVerse Premium phase 1 |
| `6a6dec2` | Add DEMOVERSE app with Messaging 2.0 |

**Phase 2 is not committed.** There are 37 modified files (+943 / −122 lines) and 38 new files or folders. A Phase 2 commit was never requested, so none was made. It can be committed locally in one step when approved.

## 8. GitHub push status

**Not pushed.** The remote is `https://github.com/demoverseemc-dev/demoverse.git`. The last push attempt was rejected (HTTP 403) because the git user `franczsy` has no write access to that repository. Two ways to fix it:

- add `franczsy` as a collaborator on the repository, or
- sign in with a GitHub account that already has access, using `gh auth login`.

None of the local commits (Messaging 2.0, Phase 1, the security updates) are on GitHub yet.

---

## 9. Deployment checklist

1. **Hosting.** Choose a host (Hostinger or Hetzner are still undecided). It needs PHP 8.5, Composer, Node.js for the build, and a database.
2. **Environment.** Create a production `.env` with `APP_ENV=production`, `APP_DEBUG=false`, a new `APP_KEY`, and the production database and mail settings.
3. **Cloudflare R2.** Set `DEMOVERSE_UPLOADS_DISK=r2`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_URL` (the public bucket or custom domain URL) and `R2_ENDPOINT`. Then test one photo and one video upload.
4. **Build and migrate.** Run `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, then `php artisan migrate --force`. Back up the database before migrating.
5. **Storage link.** Run `php artisan storage:link` for local uploads.
6. **Cache.** Video upload progress and upload locks are kept in Laravel's cache. Use a cache that supports locks and is shared by all app servers (database or Redis). The `array` cache will not work.
7. **Scheduler.** Run `php artisan schedule:run` every minute (cron). It runs `demoverse:prune-uploads` daily (clears abandoned uploads and unfinished video chunks) and `demoverse:premium-maintain` hourly (Premium expiry and renewal reminders).
8. **Queue worker.** Needed if notification emails or other queued jobs are used.
9. **Admin account.** The admin account exists only locally. On the live server, register it, then run `php artisan demoverse:admin {username}`.
10. **Payments.** PayMongo stays simulated. Before going live, add live keys and the webhook secret, register the webhook URL, and run one real test payment.
11. **Upload limits.** Make sure the web server allows requests of at least 10 MB (`client_max_body_size` on Nginx). PHP's current 40 MB limit is enough because videos are sent in 5 MB pieces.
12. **HTTPS.** Required for secure cookies, passkeys and PayMongo webhooks.

---

## 10. Next steps

Phase 3 has **not** been started. Before it begins:

1. Review this report and the new screens in a browser.
2. Approve the Phase 2 local commit.
3. Fix GitHub access so the commits can be pushed.
4. Choose a host.
