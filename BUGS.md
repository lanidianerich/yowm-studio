# YOWM Studio — Bug & polish log

Running list of issues found during beta. Tackled in batches, not one at a time.

## Testing environments
- **Admin (Lani):** Chrome — primary.
- **Student view:** Zen browser. Note: Zen is Chromium-based, so its engine ≈ Chrome — good for workflow testing, but not a *different* rendering engine.
- **Windows:** covered by a couple of student testers.
- **Worth adding:** **Safari (WebKit)** — a genuinely different engine from Chrome/Zen and the most likely to surface CSS/layout quirks the Chromium browsers hide. Firefox (Gecko) is a nice-to-have third.

## Open bugs

_None open — #7–#11 shipped in 0.31.0, automated schedule & copy button shipped in 0.32.0 (2026-12-31)._

## Parking lot (deliberately deferred — do NOT build now)
- **In-house discussion / Discord replacement.** Tempting, explicitly deferred. Building discussion is a whole second product (threading, notifications, moderation, spam, mobile) + an ongoing moderation burden, and it isn't YOWM's core value (lessons + gating + private podcasts is). Discord already does it well and students know it. Revisit ONLY if beta students report Discord genuinely failing them — and even then the answer is a purpose-built tool (Discourse / bbPress / Circle), never a from-scratch build inside YOWM Studio. _[parked 2026-08-06]_

## Fixed
- **#1 Cohort-year dropdown wouldn't close (Students → Invite a student)** — it now closes on click-away so it no longer covers the Payment field. _Shipped 0.27.0, 2026-09-17._
- **#2 Phone classroom nav cramped / left-jammed** — welcome line gets its own row, links wrap evenly. _Shipped 0.28.0, 2026-09-17._
- **#4 Podcast titles get the module + lecture number** — episodes now read "Drafting #6: Preparing for Drafting" (sessions keep "— Live Session"). `podcast_episode_title()` prefixes `lesson_module_name` + " #" + `META_NUMBER`. _Shipped 0.30.0, 2026-10-16._
- **#5 Structured lesson sections** — "Lesson sections" meta box with Lecture Summary + Homework rich-text (`wp_editor` teeny) and a repeatable Supplemental Information/Links list; rendered as H2 sections inside `.entry-content` (so they hit the "On this page" outline), each hidden when empty. Decision on the open Q: structured sections render ALONGSIDE the Gutenberg body (Summary/Homework/Supplemental above the free content), so existing lessons are untouched and migrate at Lani's pace. Meta: `_yowm_lecture_summary`, `_yowm_homework`, `_yowm_supplemental_links`. _Shipped 0.30.0, 2026-10-16._
- **#6 Per-cohort "Deadlines and Details" box** — one `wp_editor` box per cohort on the lesson editor; renders near the bottom of the lesson under a "Deadlines and Details" H2 for the viewing cohort only, hidden when that cohort's box is blank. Meta: `_yowm_deadlines_by_cohort` (array keyed by cohort ID). _Shipped 0.30.0, 2026-10-16._
- **#3 Classroom greeting no longer shows a raw email** — `cohort-nav.php` falls back to `display_name` only when `is_email()` is false, else shows a plain "Welcome." _Shipped 0.30.0, 2026-10-16._
- **#7 Retired per-cohort Deadlines box & hidden blank Lesson block editor** — removed `yowm-lesson-deadlines` meta box and front-end rendering (data untouched in DB), removed `'editor'` from `yowm_lesson` supports with a conditional `Legacy body text` migration box whenever `post_content` is non-empty, and removed the redundant `yowm_lesson_scope` picker so `Cohort lecture assignments` is the sole source of truth. _Shipped 0.31.0, 2026-12-31._
- **#8 Personal podcast feeds only** — retired shared cohort RSS endpoint (`maybe_render_podcast_feed`) and Cohort-screen shared URL controls; fixed `YOWM_Student_Access::find_feed_user()` so admins/moderators can also use personal feeds. _Shipped 0.31.0, 2026-12-31._
- **#9 Module curriculum order + Past Lessons / Next-link fixes** — added `_yowm_module_order` term meta with built-in YOWM order (Mindset → Discovery → Drafting → Craft → Next Chapter), filtered student Previous/Next lesson links to released lessons only (no more unreleased title leaks or 404s), and fixed Past Lessons to list modules and lessons in ascending order. _Shipped 0.31.0, 2026-12-31._
- **#10 Existing lecture version rename live-sync** — added `data-yowm-version-option` to server-rendered cohort dropdown options and cleaned duplicate JS listener. _Shipped 0.31.0, 2026-12-31._
- **#11 Pre-0.12.0 cruft sweep** — removed dead shared-password cookie/diagnostic code, fixed stale Dashboard copy, and removed unused Settings fields (`Homepage title` / `Homepage introduction`). _Shipped 0.31.0, 2026-12-31._
- **#12 Automated cohort schedule, holiday watch, and feed copy button** — added `schedule.php` (`YOWM_Schedule`) and the `schedule` Class Info type; calculates annual module dates and Saturday-submission critique timelines from the 2nd Saturday in March (with per-cohort override), auto-links released lessons, supports per-cohort Google Form URL and Settings coordinator info, flags major US holidays within ±2 days of live sessions for admins only, and replaced Cohort "Test my personal feed" with a clipboard Copy button. _Shipped 0.32.0, 2026-12-31._
