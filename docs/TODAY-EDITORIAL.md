# Today: treatments and curated clinical trials

Today is the homepage. `/today/` forwards to `/`. Treatments, Trials, Eligibility, and Learn have separate navigation destinations.

## Client editing in Sanity Studio

Use **Today: Treatment Cards** to add or edit cards. Choose exactly one status: Approved, Awaiting / Filed, or Clinical. All new entries default to unpublished. Enter the named regulator, country, gene / condition, verification date, official HTTPS source, and a plain language summary. Approved entries also require the exact approved use. Awaiting entries require the filing date and explicit confirmation that the client supplied filing evidence. Acceptance of a filing is not approval. Do not publish MOGENRY as Awaiting until this evidence is supplied.

Use **Top 10: Curated Trials** to select trials and set display positions 1–10. Enter the trial / therapy name, phase, gene or Gene-agnostic, stage of vision loss, age range, recruitment status, NCT number, and verification date. Publish the document and turn on Show in curated list. The site sorts by display position, removes duplicate NCT entries, and shows at most 10. Verify trial facts against ClinicalTrials.gov; do not infer eligibility from videos. No initial Top 10 has been invented.

For an existing Sanity dataset, create the initial Luxturna card from `assets/data/today_treatments.json` and verify it before publishing. A configured dataset is authoritative; an empty dataset intentionally displays no cards rather than silently adding static entries.

The frontend reads `/api/today`, which queries the existing configured Sanity project and dataset. Sanity drafts and incomplete entries are excluded. Shared runtime rules also protect the frontend against malformed records. Existing legacy treatment updates do not populate the new cards.

## Static / Apache hosting

When the Node API is unavailable (404 or a non-JSON response), the frontend loads `assets/data/today_treatments.json` and `assets/data/curated_trials.json`. On hosting without Sanity, edit these files with the same field names as the Studio models. The same validation rules apply, and new entries should use `published: false` until verified. Deploy edited JSON with the website. A configured API failure must not restore withdrawn records from the static snapshot.

Luxturna is seeded only for the United States, with its FDA source checked on 2026-12-22. No broader approval, local access, reimbursement, or personal eligibility claim is inferred. The unverified MOGENRY filing and legacy news assertions were moved to draft data in the legacy catalog.

Deploy the website changes and the updated Sanity Studio schema separately using the project's existing deployment workflow. No production content or deployment was changed by the local implementation.

## Validation

Run `npm run test:today` for publication rules, curated-list validation and limits, navigation order, and API fallback checks. The Studio build requires installing the dependencies in `sanity/`; it was not built in this workspace because those dependencies are absent.

## Eligibility, phone use, speech, and noncommercial policy

The five-question eligibility guide is an educational signpost. Only the genetic-testing and gene selections choose an information branch. Vision stage, country, and age are not medical eligibility rules. RPE65 shows only verified published RPE65 Approved cards; other / unknown genes show only verified published Gene-agnostic Clinical cards plus genetic testing information. No testing goes straight to the existing genetic-testing topic and video.

Answers stay in memory. Result saving requires an explicit checkbox and Save action, writes only to this device, and can be viewed or deleted from the guide. There is no email field. The form's native submission is blocked so a script failure cannot put answers into a GET request. Page exit resets the form. The guide does not send answers to analytics or the treatment API.

Public pages share the same mobile URLs and PWA manifest. Save page offline stores fetched public HTML and needed public assets, never a serialized live DOM or form answers. Saved medical information is visibly dated. A live content-service failure does not silently restore withdrawn content. Public data snapshots are fetched offline only from explicit saved-page storage. Private APIs and admin pages are excluded. Videos and external sites still require a connection. Saved pages survive service-worker upgrades.

Read Aloud is Off on page load. Enable it in the header, tap a paragraph or card to read, tap the same block to pause / resume, or long-press for 650ms to stop. Interactive links and form controls retain their actions. The floating player provides Play / Pause, 0.75x / 1x / 1.25x / 1.5x, Stop, and Close. Sentences are highlighted. Keyboard users can focus readable blocks when the mode is On and press Enter or Space; Escape stops. Device-local voices matching the system language are preferred, with page-language fallback. There are no TTS fetch requests or tracking. Actual voice availability / offline speech depends on the device. No pre-recorded fallback audio was supplied; unsupported engines show a device screen-reader message.

The footer and treatment routes show the noncommercial policy and link to `/about/transparency/`. External source links are typed as Official Source, Trial Registry, or Regulator. Shortened or non-HTTPS links are blocked, tracking and affiliate query parameters are removed, and treatment records with such parameters remain drafts. Official-source authenticity still needs editorial verification; source-type labels alone do not establish approval. Named-product secondary reseller placements were removed; unverified direct manufacturer links are withheld.

Run `npm test` for both suites. Browser checks covered RPE65 and no-testing signposts, the consent gate, no autoplay, sentence highlighting, pause, reading speed, long-press Stop, a 390px mobile layout, 64px phone-navigation targets, and saved Today and blank eligibility pages with the local server stopped. Test on physical iOS and Android devices before production release because speech engine behavior varies. Production was not deployed.
