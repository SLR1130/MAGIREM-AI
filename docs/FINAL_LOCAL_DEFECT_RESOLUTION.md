# Local defect resolution: targeted findings

## Credential exposure

The earlier diagnostic printed a contiguous portion of `.env` with `Get-Content`; it included the Google OAuth client secret. This was a diagnostic handling error, not evidence that Git or the application deliberately exposed the secret. Do not repeat raw `.env`, `docker inspect` environment, or secret-bearing log output. `python deploy/hybrid/check-local-config.py` reports presence only, not values; it is a safer opt-in diagnostic, not a guarantee that every other tool or log is sanitized.

The local owner must rotate the exposed OAuth client secret in Google Cloud, securely update each authorized environment, and verify login. Do not paste the replacement into chat, Git, tickets, or screenshots. No rotation was attempted. The earlier tool transcript should be treated as containing the old secret. The temporary local HMAC secret and demo account credentials were also shared in prior diagnostic tool calls or chat; do not reuse them outside this local environment. Remove or replace demo credentials before any public-facing use.

A local literal-value scan checked 4,678 tracked files and selected local activation artifacts and Laravel logs. It found no literal match for the currently configured Google OAuth client secret in scanned files; 14 files over the size limit or inaccessible were skipped, and other untracked paths, encodings, remote systems, and historical Git revisions were not exhaustively searched. `.env` is Git-ignored. The local activation directory is now also Git-ignored, including its database backup, synthetic QA evidence, and logs. This does not revoke access to the prior conversation transcript or protect an already tracked or copied file.

The database backup currently inherits Windows access including `BUILTIN\\Users` read and `Authenticated Users` modify. It must not be described as access-restricted. The system owner should place it in appropriately access-restricted, encrypted storage, verify access and recovery, and control retention; no ACLs or backup content were changed during this check.

## Gemini

Neither `GEMINI_API_KEY` nor `GOOGLE_API_KEY` is configured in the local environment, and ML health reports `provider_configured=false`. No live-provider request was made. Consequently provider connectivity, delivered emotion cues, response relevance and continuity are unverified; the earlier observed retry message was a fallback, not a Gemini response. Do not paste credentials into chat. Keep independent safety mechanisms enabled when authorized provider testing becomes possible.

## Browser promise rejections

The earlier acceptance runner recorded only `Uncaught (in promise)`, without exception descriptions, locations, or stack traces. A targeted fresh headless-browser run instrumented exception details, HTTP errors, login, chat submissions, and reload: 15 chat requests returned 200, eight returned 429, and two background AI session requests returned 429 after reload. No uncaught exceptions were emitted in this replay. A separate single-message and reload replay also had no errors. Therefore the original rejection source has not been identified or fixed; it is not valid to claim the 429 responses caused it. The existing `throttle:20,1` group includes chat and background endpoints. No limits or frontend behavior were changed.

## Analytics and privacy

Against the normal local database, the synthetic student's 90 accepted GoEmotions rows matched the Student Insights native-cue totals and classified count at the time of the query. The synthetic student did not have current analytics-sharing consent. The actual Admin Dashboard and Reports controller outputs had 28 native-label entries each, with no native count/suppression differences under their default all-time scope. This does not independently reconcile every primary and secondary aggregate, date/language filter, or chart rendering in the normal database. Privacy was not disabled or changed.

Targeted Laravel tests using the project's isolated in-memory testing configuration passed: 21 tests and 122 assertions, covering consent, small-group suppression, native label deduplication, language filters, hybrid persistence, and student scoping. These tests complement, but are not a substitute for, a full authorized live-dashboard reconciliation. Test accounts and synthetic records remain in the local database.

## Migration comparison

The pre-migration dump contains a complete `community_messages` data section with no `INSERT` for that table, so it had zero backed-up community rows. The current database has zero matching automatic-publication audit records and zero remaining pending matches. This supports that the migration did not publish historical community posts in this local database. No backup was restored and no posts were overwritten. This conclusion is limited to the inspected backup and current database; it does not concern production.

## Filipino cases for independent review

The actual previous frontend probes returned sadness as the final base and neutral as the native cue for the following intended positive expressions:

- Gratitude: “Nagpapasalamat ako sa tulong ng aking guro.”
- Pride: “Ipinagmamalaki ko ang pagsisikap ko sa pag-aaral.”
- Relief: “Gumaan ang pakiramdam ko pagkatapos ng pagsusulit.”
- Love: “Mahal ko ang aking pamilya at ang oras namin nang sama-sama.”

These are synthetic examples selected by the test author, not professionally annotated ground truth. They demonstrate outputs needing multilingual review, not a measured accuracy or a diagnosis. Inspect the returned six-class scores, language metadata, guard behavior, and independent reviewer labels before attributing the pattern exclusively to either model or implementation. No threshold was changed and no model was retrained.

## Local recommendation

No-go for production acceptance. Outstanding items include owner-led credential rotation and secure backup handling, authorized live Gemini verification, reproduction of the earlier browser rejections, complete consent-scoped dashboard reconciliation, and independent multilingual review. No AWS resource or production database was accessed or modified in this task.
