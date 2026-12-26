DEXTE: Wellness landing page and remaining catalogue links — 26 December 2026

Implementation and verification record. Git publication was authorized after the work below; consult the commit history for publication status. No VPS deployment was performed. References below to uncommitted work describe the earlier review checkpoints.

**Customer-visible changes**

- Dedicated `/wellness` landing page, with `/wellness.html` as an alias and `/wellness` as canonical. Includes all ten supplied awareness topics, topic-to-enquiry shortcuts, existing contacts and social links, a prominent Watch My Videos CTA, Book Your Session CTA, session-enquiry form and the exact supplied video-section CTA. The introductory text is DEXTE-branded, with no invented presenter, credentials, fee, timetable or confirmed appointment.
- The page links to the DEXTE explainer film already used on the homepage. No new product video, presenter video, educational reel or Teen product was invented or added. The existing three review files/rail are untouched.
- Mobile layout uses a two-column topic grid with wider anchor cards. The stylesheet applies only to the new page. The shop's desktop layout is unaffected.
- Supplied Meta Pixel `1248900762855451` loads on the Wellness page only. It does not load the shared shop header, so the old shop pixel is not also initialized there. Page code sends PageView only; no lead, form-field, topic, contact or medical data is passed to Meta. The existing shop-wide pixel is unchanged.
- Existing contact details are read from `tbl_setting`; they are not replaced or hardcoded. The new enquiry uses the same contact inbox, configured recipient emails and existing mail transport (including the existing Resend override, if configured).

**Four Cotton drops**

The older migration updated only Cotton collection IDs 30,31,36,37. The screenshot also circles Bamboo Cotton and the Cotton Teen pack. New one-time migration `20261226_cotton_links_v1` sets the display rating to 4 for active, non-deleted Cotton-family IDs **30,31,32,35,36,37,38,39,40**, including Bamboo Cotton, Cotton Teen and Cotton-labelled combos. It does not change ml capacity, prices, stock or product categories. Inactive/deleted rows stay unchanged. Subsequent admin edits are respected after the marker is set.

**Homepage links**

Bare slider collection slugs such as `sports` now resolve to the same `.html` collection route used by the dropdown. Existing custom HTTP(S) links, already-correct routes, query filters and anchors are supported.

The migration replaces old blank/shop defaults and known collection links on the seven Footer slider tiles:

| Homepage tile | Collection URL |
|---|---|
| Teenagers | `/teen.html` |
| Working Women | `/cotton.html` |
| Post Delivery | `/cotton.html` |
| Spotting | `/seamless.html` |
| Menopause | `/bamboo.html` |
| Urine Incontinence | `/cotton.html` |
| Sports & Activities | `/sports.html` |

These are browsing destinations, not changes to product claims or medical indications. Custom CMS links outside the known defaults are preserved. Both menu and matching homepage destination use the existing collection listing/filter implementation. No new Teen colours or sizes were inferred from the screenshot. Wine stays Cotton according to the earlier explicit approval; the Teen pack stays under Combo.

**Enquiry endpoint contract**

`GET /wellness` creates/reuses a session form token and returns HTML. `POST /wellness` accepts form-encoded fields, uses the same session cookie, and requires `wellness_token` (64 hex characters from the form), `website` (empty honeypot), `name`, `mobile`, `topic`, `format` and `consent=1`. Contact consent applies only to responding to this enquiry.

| Field | Validation |
|---|---|
| name | Required, at least 2 bytes and one Unicode letter; max 200 bytes |
| mobile | Existing Indian-phone normalizer; stored as 10 digits |
| email | Optional valid email; max 254 bytes |
| topic | One of the ten model topic keys, or `advise` |
| format | `Online`, `In person`, or `Please advise`; a preference, not a promised service |
| organisation / audience | Optional text; max 200 bytes each |
| attendees | Optional integer 1–10,000 |
| preferred_date | Optional real YYYY-MM-DD date, today or later |
| message | Optional Unicode text; max 3,000 bytes; multiline allowed |
| consent | Must equal `1` |

Arrays, invalid UTF-8, NUL/control characters and header newlines are rejected. Only known inbox columns are written; tokens, raw POST data and tracking parameters are not persisted.

- `200`: HTML landing page / refreshed success notice.
- `422`: invalid/consumed token, nonempty/malformed honeypot or validation errors; no persistence/email.
- `429`, `Retry-After: 45`: second enquiry in the same session within 45 seconds; no persistence/email.
- `503`: save failure; no notification, token remains usable.
- `303` to `/wellness#session-form`: enquiry saved in `tbl_mail_info`. Token rotates and session throttle starts after saving. Notification is attempted only afterwards; transport failure does not claim delivery or lose the saved enquiry. Refresh/replay with a consumed token does not create a second enquiry.
- `405`, `Allow: GET, POST`: unsupported method.

The admin inbox is **Admin → enquiries / `admin/user/all_mail`**. Subject starts `Wellness session:`; the message includes topic, audience, preferences and permission to contact. A submission is a discussion request, not a confirmed booking, payment, order or new customer account. No new database table is required; existing contact-model initialization supplies the existing delivery-status columns when needed.

**Validation performed / limitations**

Passed:

```text
node application/views/tests/wellness_ui.cjs
python application/views/tests/cotton_links_regression.py
node --check assets/front/js/wellness.js
node application/views/tests/size_price_display.cjs
git -c core.whitespace=cr-at-eol diff --check
```

The JS fixture executes all ten topic-link actions and feedback focus, then checks campaign pixel isolation, image assets, anchors and route precedence. The Python fixture executes the actual migration SQL in disposable SQLite tables, checks all nine rating targets and seven links, unrelated product/price/stock preservation, custom link preservation and stable replay. This is SQL-fixture evidence, not a MariaDB production replay.

All five saved Postman YAML files also parsed successfully with PyYAML, and all five embedded JavaScript scripts compiled with Node's VM parser. This checks file syntax only; it does not replace Postman CLI lint or an HTTP run.

Prepared, but not run in this session:

```text
php application/views/tests/wellness_regression.php
postman collection lint postman/collections/wellness
postman collection run postman/collections/wellness
```

The PHP fixtures cover real model validation, controller save-before-notify behavior, token lifecycle, replay rejection, rate limiting, save failure, email failure and public-link normalization. They require PHP CLI. The saved Postman v3 collection has only local page/error checks; it never submits a valid enquiry or sends an email. It reuses cookies and the GET form token.

This session has no PHP/Postman executable, its Docker control pipe denies access, the in-app browser is unavailable and localhost:8082 was not running. As a result, PHP runtime execution, browser/mobile visual checks, actual database changes and real email delivery are **unverified**. No successful live check is claimed. Once the local app runs, load its homepage to apply the keyed migration, inspect `/wellness` at desktop/mobile widths, run the saved checks, and review one approved test enquiry in admin. The root local Compose does not bind-mount `application/config`; adding the new explicit routes to an already-built local container requires its normal rebuild. CI's default controller routing also exposes `/wellness` directly, but the `.html` alias needs the updated route file. Production already copies code during its normal build.

Pending client material: missing Teen product/photos/details; the specific Sports product video; presenter identity/introductory reels; confirmed session formats, duration, availability and fees. Nothing here assumes those details.

**New files inspected later on 26 December**

The user supplied `WhatsApp Unknown 2026-12-26 at 16.04.09.zip`, three named ODS files and `Dexte_Wellness_Logo.pdf`. All were readable. Both `WEBSITE CONTENT.xlsx (1) (1).ods` and `WEBSITE CONTENT.xlsx (1) (1)(1).ods` have SHA-256 `4a47f110697e57c80316a4dde05057f2338a5fd0e342cfb875873cf61743d3e1`: they are identical, with 42 embedded photos each. `WEBSITE CONTENT.xlsx.ods` is the older price/removal sheet, with 29 photos, SHA-256 `d288dde20599dc71458a4fc4d4892ce586c6746136760e884824f93c36860fab`. Row repeats were honored while reading all three. Their uploads did not supply an additional explicit Teen SKU list, a Teen Rs. 550 entry, or presenter/session details. Existing approved prices, categories and size decisions were therefore retained.

The ZIP contains **33 JPEG product photos only**, with no video or text/chat file. The photos were grouped visually by garment and compared against each matching product's own gallery. They show the existing Red Teen (35), Dark Grey Cotton (31), Wine Cotton (37), Cream Bamboo (38) and Black Bamboo (39). New photos were not treated as proof of extra Teen colours.

Completed from those assets:

- Extracted the exact embedded 1536×1536 RGB image from page 1 of the logo PDF, without redrawing, recolouring or adding a wordmark. Saved as `assets/front/media/dx-wellness-logo-v1.png`, used in the Wellness header and social-sharing image. The separate shop logo remains unchanged.
- Copied **16 JPEGs byte-for-byte** from the ZIP. Fourteen add missing views; two replace low-resolution Wine/Grey sheet rear views with higher-resolution versions of those same photographs. Existing row IDs and gallery positions are kept for the replacements; no gallery rows are deleted.
- Added migration `20261226_supplied_photos_v1` with product/expected-image preconditions and a postcondition for the 16 source assets. It follows the collection-link/rating migration. It preserves products, categories, prices, sizes, stock and previous gallery photos, except for the two exact rear-view file replacements.

| Product | Expected gallery count after this migration |
|---|---:|
| 31 Dark Grey Cotton | 7 |
| 35 Red Teen | 7 |
| 37 Wine Cotton | 7 |
| 38 Cream Bamboo | 4 |
| 39 Black Bamboo | 6 |

Counts assume the prior catalogue migrations' galleries; unrelated/custom admin photos are retained. Duplicate Wine frames and already-present views were not inserted again. Provenance (source ZIP entry, destination product/file and SHA-256) is saved in `deploy/20261226-client-asset-manifest.json`.

`python application/views/tests/supplied_photos_regression.py` passed: all 17 asset hashes (16 JPEGs + logo), actual SQL execution in disposable SQLite tables, final counts, unchanged product records, unchanged unrelated galleries, retained replacement row IDs and stable replay. Wellness UI and Cotton-link SQL fixtures passed again after these changes. This still does not claim a local MariaDB replay or live-site deployment; the runtime restrictions above remain.

Remaining client clarification: which additional colours are genuinely **Teen** products, rather than the Cotton/Bamboo items shown in this archive. The generic Teen copy, existing Rs. 550 price and XS–XL sizing are already known. New videos remain deferred as requested. The files do not include presenter/session specifics, but those do not prevent the enquiry-based Wellness page from being prepared.

**16:29 client confirmation and voice notes**

Written confirmation: Teen Rs.550 and stock 100 are correct. Two user-provided OGG voice notes (`16.29.01`, approximately 15.15s, and `16.29.02`, approximately 8.23s) were transcribed locally using cached speech models. Both transcription passes support the instruction to show **Black only in Bamboo**. The first mentions other Teen colours, including Navy Blue, Black, Red, Maroon and Wine, but it does not reliably resolve how Cream/Grey photos should be classified. A targeted clarification was requested; no new Teen colour/product is invented from that uncertainty.

Prepared migration `20261226_teen_confirmation_v1`:

- Confirms existing Red Teen (35) at Rs.550, with total stock 100: 20 each in XS/S/M/L/XL. Existing variation IDs are preserved, missing supported sizes are inserted without duplicates, and unsupported old sizes remain as zero-stock records. Own size prices are cleared to inherit the confirmed Rs.550.
- Makes Bamboo Cream (38) inactive, so Bamboo contains Black (39) only. This is reversible: no product, gallery, variation or order identity is deleted. Its existing price/stock remain stored. It can be reclassified/reactivated if the client explicitly identifies Cream as Teen.
- Keeps Teen pack-of-2 Rs.1100, other combos and Cotton Wine/Grey unchanged while the remaining colour mapping is clarified. There are still no Navy-specific Teen photos identified in the supplied archive.

`python application/views/tests/teen_confirmation_regression.py` passed against disposable SQLite fixtures: price/total stock allocation, supported sizes, preserved old IDs, Bamboo-only-Black, no deletion of Cream, preserved unrelated/Combo prices and stock, and stable replay. The migration is prepared locally; actual application still requires the app/DB runtime. No commit, push or deployment occurred.

**Final Teen colour approval — Cream and Grey included**

The user then explicitly approved Cream and Grey as Teen colours as well. Migration `20261226_teen_colours_v1` follows the earlier confirmation stage and supersedes the temporary hidden-Cream state:

| Teen colour | Product handling | Public state after migration |
|---|---|---|
| Red | Retain product 35 and its gallery | Active |
| Black | Separate Teen option, photographs from Cotton Black (30) | Active |
| Maroon | Separate Teen option, photographs from Cotton Maroon (36) | Active |
| Wine | Separate Teen option, photographs from Cotton Wine (37) | Active |
| Grey | Separate Teen option, photographs from Cotton Grey (31) | Active |
| Cream | Reuse product 38 and existing Cream photos; move from Bamboo to Teen | Active |
| Navy Blue | Prepare the approved colour/price/size option; no matching Teen photo identified | Inactive admin draft |

All seven are Rs.550 with total stock 100 per product, allocated 20 each over XS/S/M/L/XL. Each variant inherits the parent price. Other old sizes on reused products remain stored with zero stock, preserving historical variation IDs. All have the supplied Cotton Teen copy, their own correct colour label, 40–60 ml stated capacity and four filled drops. Navy cannot be purchased or appear in swatches while inactive; it needs an identified Teen Navy photo before activation.

The adult Cotton range (30,31,36,37), with the previously approved youth/extended size ladder and Rs.499/Rs.599 pricing, stays separate from the new Teen size/price options. Its rows, variation prices and photos are not reclassified. Bamboo contains Black only. Cream's old `/bamboo/bamboo-cotton-period-panty-cream.html` URL resolves to `/teen/teen-period-panty-cream.html`; all old Cream product/variation identities remain present. No other products are hidden, and combos retain their prices and stock.

Teen colour swatches use one dedicated `product_code`, so active siblings show together on product pages. The Teen category tile uses the supplied Red standing photo. Twenty-six donor gallery photographs are copied byte-for-byte under independent `dx-teen-...` filenames; the new Teen rows do not share deletable adult image filenames. Deleting a Teen photo in admin therefore does not delete an adult gallery file. The existing Red and Cream product galleries remain attached to their original IDs; Cream image alt labels are corrected to Teen. Provenance/hashes are saved in `deploy/20261226-teen-asset-manifest.json`.

`python application/views/tests/teen_colours_regression.py` passed. It executes the actual migration DML and its actual pre/postcondition SELECTs in disposable SQLite fixtures, substituting only the MySQL session category variable and supplying CONCAT/NOW functions. Verified: seven price/stock/size options, six active colours with galleries, Navy inactive without a photo, Cream restored in Teen, Bamboo Black only, 26 independent asset hashes, unchanged adult/Combo products and variations, preserved historical IDs, and duplicate-free replay. This is not a MariaDB or live-server test; local runtime access remains unavailable as documented above. No commit, push or deployment was performed.
