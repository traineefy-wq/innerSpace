# Admin Console — Step 4 (banners, images, video) Implementation Plan

Native execution, not a git repo. Each task ends with full `php artisan test` + `vendor\bin\pint`. Run PHP via PowerShell.

**Goal:** admins upload images/videos to a media library and assign them to named landing-page slots; optional announcement banner. Defaults (current template files) always remain the fallback.

**Design (approved 2026-12-15):** tables `media`, `site_slots` (slot_key unique, media_id|external_url, is_active), `site_settings` (key/value json, holds `announcement`). Disk `site_media` -> `public/uploads/site` (no symlink needed). Slots in `config/site.php`: hero_video, hero_poster, hero_image, about_1..3, why_choose_image, faq_image. Limits: image jpg/png/webp <= 5 MB, video mp4/webm <= 50 MB, content-sniffed mimes, no SVG, random file names, alt required for images, external video URL https only. Deleting media used by a slot is blocked. Permission `media.manage`. Audit: media.uploaded|deleted, site_slot.updated|reset, announcement.updated.

## Tasks
1. Migration, models (Media, SiteSlot), config/site.php, disk, `SiteMedia` service (url/alt/video/announcement, singleton).
2. Media library admin (`/admin/media`: upload, list, delete with in-use guard) + tests.
3. Site sections admin (`/admin/site-sections`: slot assign/reset, announcement) + tests.
4. Public rendering: welcome.blade.php slots, x-layout announcement banner + tests.
5. Wrap-up: README, ledger, migrate dev DB, build, self-review.
