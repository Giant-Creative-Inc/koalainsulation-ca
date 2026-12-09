# Canadian corporate NiceJob reviews — December 9, 2026

The corporate homepage and testimonials page now show the NiceJob aggregate rating and review cards in a 400px internally scrollable panel. Badge and cards both use the same six verified Canadian companies, with account `5874493730193408`; saved US source lists are overridden. Location-specific testimonial providers are preserved.

`koala-canadian-review-dedup.js` observes the aggregate panel, keeps the first occurrence of each story/review ID, removes repeated pagination cards and asks the SDK to recalculate its grid. Vendor empty grid placeholders and malformed/unidentified cards are retained. The script runs before the vendor SDK and is scoped to the corporate integration.

`koala-nicejob-sdk-compat.php` protects the vendor SDK URL/account query from WP Rocket internal/external minification, defer and delay, including before page queries exist. The corporate testimonials route uses `home_url('/testimonials')`, supporting both the root-based Local URL and the remote `/ca/testimonials` URL.

Validation:

- `php tests/homepage-reviews/test.php`
- `php tests/nicejob-sdk/test.php`
- `php tests/testimonials-route/test.php local`
- `php tests/testimonials-route/test.php production`
- PHP syntax checks and `node --check wp-content/mu-plugins/koala-canadian-review-dedup.js`.
- Final clean-browser checks on local, staging and production home/testimonials pages: HTTP 200, original Canadian SDK, identical six-source configuration, duplicate protection initialized, 15 → 30 → 45 → 60 unique story/review IDs after three View more clicks.
- 320, 390, 430 and 1440px layout checks: no horizontal overflow, 400px panel and working internal scrolling.
- Browser-only repeated-story and repeated-review fixtures were removed by the staging observer without removing the original card.

Final audit verified runtime hashes match source, active Local mirror, staging and production. No forms were submitted. Deploy both review MU plugins, the dedup JavaScript companion and corporate testimonials template together. No site-content/database migration is required.

## Corporate service and Why Koala follow-up

The initial integration missed corporate `service` posts. The exact corporate `/services/{slug}` routes (under the site's home URL, including remote `/ca`) and `/why-koala` now use the same six-company Canadian source allowlist, duplicate protection, SDK and scroll panel. Location-service queries, location URLs and nested routes remain excluded by regression tests. The corporate Why Koala fallback now uses the shared renderer.

The existing Canadian Beanstalk national-service preview fragment now prefers the shared feed while preserving its original testimonial fallback and location behavior. The fragment is included for installations already using that renderer; this change does not enable the preview on production.

Production sweep covered all16 published Canadian service entries and Why Koala. All rendered correctly; one cold-load timeout on the duplicated removal entry passed on recheck. Staging/production removal and Why Koala pages passed 15→30→45 unique reviews, Canadian dedup initialized, 400px panels and 320/390/430/1440px geometry. Local Canadian removal and Why Koala checks also pass. Shared module-level `composer test` (310 tests,1,220 assertions) and `composer lint` pass, plus `php tests/corporate-service-reviews/test.php`.
