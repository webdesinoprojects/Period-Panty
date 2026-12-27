# Wellness design and supplied reels — 27 December 2026

Scope confirmed by the owner: Wellness landing page only. The owner authorised review, commit, push and DEXTE-only deployment. Deployment status must be confirmed separately on the VPS.

## Page changes

- Same palette (forest, cream, gold, peach, sage). Typefaces now match the home page: Cormorant Garamond, Urbanist and one handwritten Caveat caption. All are SIL Open Font License and served from `assets/front/vendors/fonts/wellness/`.
- Photographs are stills from the supplied reels: `pooja-garden-path`, `pooja-under-tree`, `pooja-in-conversation`, `hands-in-soil`, `hand-on-tree`, `walking-the-path`. No stock or generated images. The nav uses a 264px copy of the supplied logo; the original is unchanged.
- Reel 03 is the introduction, beside the quote shown on its closing card. Reels 01, 04, 05 and 02 follow. Titles and descriptions come from each reel's own on-screen subtitles. New posters for 01, 03, 04 and 05.
- (Superseded by the client refinements below) All ten topics are visible in three groups; "Choose topic" fills the enquiry form.
- Kept: both CTAs, the full required CTA sentence, the period-care film link, settings-based contacts, native controls, `playsinline`, `preload=none`, one reel at a time, silent label on reel 02, phone feedback, token/CSRF, consent, honeypot, validation wording and pixel 1248900762855451.
- No controller, model, route, shop, catalogue, checkout, admin or database change.

## Prepared media

Originals in Downloads remain unchanged; hashes verified after each encode.

Original total:58,975,287bytes (58.98MB).
Renamed720p copies:46.98MB.
Website540x960 copies:27,783,511bytes (27.78MB),52.9% smaller than source.

Both sets retain source frame rates/durations and copy existing AAC audio without re-encoding. H.264/yuv420p and front-loaded moov atoms provide browser-compatible MP4 fast-start. Every output passed a complete FFmpeg decode.

Website files: `assets/front/media/wellness/dexte-wellness-reel-01.mp4` through `05.mp4`, with JPEG posters taken from the supplied videos.
Provenance/verification: `deploy/20261227-wellness-reels.json`.

Prepared720p files, web copies, original-name mapping and reproducible encoding script:
`C:\Users\asnoi\Downloads\u526478508.20260521080126\prepared-media\wellness-reels`

Web-video ZIP:
`C:\Users\asnoi\Downloads\u526478508.20260521080126\prepared-media\dexte-wellness-reels-web.zip`

## Local review

URL: `http://127.0.0.1:8086/wellness`. Start with `python wellness-preview/preview.py 8086` from the workspace root.

`wellness-preview/render.sh` renders the real PHP view with stand-in settings (needs Docker); save its output over `wellness-preview/index.html` after a page change. Tracking is removed and form sending is disabled in the preview. The earlier `serve.py` renderer on 8085 only understands the previous template.

## Checks completed

- Full FFmpeg decode, matching durations/frame rates/audio presence, original hashes and MP4 fast-start checks for all ten prepared outputs.
- Compressed-frame visual spot checks on reels1/3; on-frame captions remain legible in those samples.
- `node application/views/tests/wellness_ui.cjs`: all10 topic selectors, five local reels, one-player playback, reel scrolling/reduced motion, valid/invalid phone cases, feedback focus, pixel isolation and source assets.
- `node --check assets/front/js/wellness.js`.
- Static template HTML structure, retained form controls/tokens/escaping, and `git diff --check`.
- Preview HTTP200, five unique video sources, ten topics, unique HTML IDs, all controls, CSS/JS/logo/poster/video availability, video/mp4 MIME and HTTP206 byte-range responses.
- Preview rejects POST and private/source paths and emits no Meta calls.

After the redesign: PHP 7.4 lint, `wellness_regression.php` (81 checks) and a real PHP render of the normal, error and saved states with stand-in settings. Chrome at 360, 390, 768, 1440 and 1920px: no overflow, all ten topic links, CTAs, five reels playing one at a time with seeking, keyboard focus, reduced motion, form fit, no browser errors and no external requests.

Not tested: a fresh enquiry through a database, real email, iPhone/Safari, or production.

## Release review

- The ten requested topics match `Wellness_model::TOPICS` and each is included once in the page's three topic groups.
- Both requested buttons, the full video CTA, five supplied reels, session details, existing contact settings and the enquiry form are present. The dedicated routes remain `/wellness` and `/wellness.html`.
- Independently reran the Node DOM fixtures, JavaScript syntax check and whitespace check; all passed. Verified video hashes against the manifest and inspected the supplied introduction's closing card against the attributed quote.
- Reviewed the earlier Chrome screenshots and logs for desktop and mobile. The current environment could not launch a fresh browser or access Docker, so those runtime results remain the earlier reviewer's evidence. Local HTTP preview on port 8086 responded successfully.
- Added the font copyright and SIL OFL notices alongside the four WOFF2 files.
- This release changes no controller, model, route, migration, Compose configuration or environment file. No live enquiry or production payment was made during this review.

## Client content refinements

- Exact client wording added: headline, founder introduction, video line, session audiences and the closing statement "A Healthier Future Starts With Awareness."
- Ten topics became the client's six, in `Wellness_model::TOPICS`, so the page and form options stay in step. They sit under three pillars with Women's Health first. Period health, menopause and water conservation are now covered in the topic descriptions.
- New required form field "This enquiry is for" (`enquiry_for`): Corporate Organisation, Educational Institution, Community Group, Women's Wellness Programme or Individual. Checked on the server and saved in the enquiry message, so there is no database change.
- "Corporate & Institutional Enquiry" button in the contact section.
- Existing saved enquiries are unaffected. The design, colours, photos, videos and pixel are unchanged.
- Checks: PHP lint, `wellness_regression.php` (92 checks), `wellness_ui.cjs`, and Chrome at 360, 390, 768, 1440 and 1920px.
