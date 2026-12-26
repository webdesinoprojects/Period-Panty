# Follow-up to the independent review of 55a3a5e

These corrections received an independent review and user authorization to commit/push. Consult Git history for publication status. No VPS deployment was performed in this follow-up.

## Latest user decisions

Exact stock clarification:
> yeah 100 per prod no matter color or size

This confirms 100 total for each existing Teen product record, not 100 per size. The existing allocation of 20 each across XS/S/M/L/XL remains unchanged; no stock reset was added in the correction migration. It is not a single shared pool across all seven colour product IDs. Cart/checkout inventory logic was not changed by this follow-up.

Exact answer to the adult/Teen overlap question:
> Keep both adult Cotton and Teen

Adult Cotton at 499/599 and Teen at 550 therefore remain separate. Their previously supplied descriptions/absorbency statements are retained. No fabric/absorbency test evidence was added or invented. Shared photographs alone do not independently substantiate the different absorbency claims.

The user also authorized removing the duplicate Sports listing and the unavailable Navy entry. The circled Sports card is product 28 (`dexte-period-shorts-black-2`); products 6 and 7 remain. Navy is removed as an unavailable draft; Bamboo Black is not relabelled based on uncertain visual colour matching.

## Corrections

- Visually inspected the actual `dx-wa-20261226-cotton-wine-portrait.jpg`: the garment is Grey. The same portrait already exists in Grey as `1792566790_31_3.jpg` and its Teen copy (visually confirmed), so correction SQL only removes the wrong Wine associations. Wine now has six photos; Grey stays at seven without adding duplicates. Existing files and product/variation IDs are retained; this follow-up adds no binary assets.
- Corrected the Grey front-view alt text. Its old `rear-angle` filename stays for compatibility.
- Product28 becomes inactive/not featured, retaining its records and gallery. Its duplicate URL and old boyshorts alias redirect through the existing public product lookup to product6. Compression product7 is untouched.
- The generated Navy draft is soft-deleted/not featured. No order/customer records are deleted. The six available Teen colours remain.
- New one-time marker `20261226_review_corrections_v1`, file `application/models/sql/20261226_review_corrections.sql`, repairs already-applied December migrations as well as fresh installations.
- Pending December migrations and their markers now commit in one transaction under the existing catalogue lock. A failed Teen step rolls back the earlier pending Cream-hide step. Already recorded markers are respected, so earlier steps do not overwrite later admin edits. Earlier pre-December migrations retain their existing execution path.
- Missing one optional donor photograph no longer blocks the complete Teen range. Every donor still needs at least one eligible photo; missing an entire donor gallery fails and rolls back the pending batch.
- Inactive Teen Red no longer blocks the batch and is not reactivated. An extra Bamboo item is hidden reversibly to honor Black-only instead of causing the postcondition to fail.
- A failed migration rolls back and lets requests continue with the previous saved catalogue. It does not set HTTP503 or stop the autoloaded model: customer pages, admin, and payment callbacks/webhooks remain able to run. Logged-in admins see a pending-update warning in the common admin navbar; technical details go to the PHP/Apache error log (search `DEXTE catalogue update failed`) independently of CodeIgniter's disabled log threshold. The warning is recomputed each request and clears after a successful retry. Missing SQL files and lock-query failures are handled without leaking filesystem warnings or calling `row()` on FALSE.
- Wellness desktop topics8/9 now fill their row. The mobile hero caption flows below the main photograph with space reserved beside the inset.

## Verification performed here

Passed:
```text
python application/views/tests/review_corrections_regression.py
python application/views/tests/teen_colours_regression.py
python application/views/tests/teen_confirmation_regression.py
python application/views/tests/supplied_photos_regression.py
python application/views/tests/cotton_links_regression.py
node application/views/tests/wellness_ui.cjs
node application/views/tests/size_price_display.cjs
git -c core.whitespace=cr-at-eol diff --check
```

The new Python test executes actual correction SQL and actual SELECT guards in isolated SQLite fixtures, checks preserved adult/Teen prices, total stock and variation IDs, verifies repeatability, and exercises inactive Red, a missing optional photo, and an extra Bamboo item. Existing tests cover the intermediate pre-correction migration stages; their old seven-row/Navy-draft messages describe that intermediate stage, not the final corrected catalogue.

Prepared for independent execution, **not run here**:
```text
php application/views/tests/site_refresh_batch_regression.php
php application/views/tests/catalogue_availability_regression.php
php application/views/tests/wellness_regression.php
```

The batch PHP fixture invokes the actual runner with a transactional DB double to check rollback of SQL/markers, retry, old partial deployment, commit failure, lock failure, failed target guards, server-log persistence and warning clearance. The availability fixture exercises the actual Category_model constructor (failed refresh must not alter HTTP status/headers/output), the initializer's unexpected-failure fallback, and the actual admin header (authenticated visibility, escaping and no stale warning). It is not a substitute for real MariaDB/HTTP tests. PHP CLI remains unavailable here; Docker access is denied on `dockerDesktopLinuxEngine`. The independent reviewer reported the earlier PHP/MariaDB/layout tests passed before this final availability change; that report is not a fresh verification of the final availability change.

Browser verification also remains **unverified**: the in-app browser reported unavailable, and the installed standalone Playwright failed before launch with Windows Access Denied. No workaround or privilege escalation was attempted. A local static layout preview (source hero fragment plus topic markup and actual CSS) was prepared outside the repository at `C:\Users\asnoi\Downloads\u526478508.20260521080126\review-fixes-20261226\wellness-layout-preview.html`, but no new screenshot or geometry assertion completed.

## Independent recheck requested

Subsequent independent verification, supplied by the user after the final availability fix, reported all ten test scripts passing on real PHP/MariaDB. With every Cotton Black photo removed, it confirmed complete rollback, normal customer pages/cart/checkout/admin responses, working signed/invalid-signature payment handlers, an authenticated admin warning and a server error-log entry showing expected4/matched3. Restoring a donor photo allowed the next request to finish the update and clear the warning. Successful migration and concurrency checks also passed. This is the independent reviewer's reported verification, not a claim that the implementing session obtained Docker access. Real captured payment, email delivery and current production data remain untested.

Before production deployment, back up the production database and settle the dark tan-background garment's Navy/Black identity with the client. After deployment, check that admin has no pending-update warning and the standard catalogue has six Teen colours, one Bamboo product and two Sports products. This commit/push authorization does not perform deployment.

Review the working diff against55a3a5e. Run the PHP tests and replay against a disposable MariaDB database for: no December markers; first three December markers already present; all four old December markers present; one missing Cotton Black gallery view; inactive Teen Red; an extra Bamboo item; and a deliberate failure during the Teen step. Compare catalogue rows and markers before/after. Under a forced failure, assert complete rollback, continued normal route responses (including admin, checkout, Contact, privacy, Wellness, Razorpay callback and webhook), an authenticated admin warning, and an entry in the PHP/Apache server error log with CI log_threshold=0. Restore a donor photo and verify the retry commits and the warning disappears. Use stubbed payment signatures and isolated orders; never call live payment services. Ensure existing orders/users/settings are unchanged. Do not reset the existing database or target production.

Verify the Wine/Grey photos visually, Sports duplicate redirects and public unavailability, Navy soft-delete visibility, and all six Teen colours. Re-render Wellness at mobile/desktop widths to confirm caption visibility and complete topic rows. Do not treat fixture success as a fresh live MariaDB/browser pass.

The earlier low-severity anti-spam observation remains: Wellness throttling is per session and is not a global/IP rate limiter. This follow-up did not add a new persistence/privacy policy for cross-session rate limiting. The deferred videos and uncertain physical Bamboo colour are also unchanged. Neither uncertainty is resolved by deleting/relabeling a photograph without client evidence.
