# Changelog

All notable changes to the Smart Search plugin are documented here.

## 1.0.19 - 2026-12-22

### Fixed

- Stored search queries are deleted after the retention period even when analytics or the plugin is switched off.
- The README now says each analytics query is stored with the user who searched. The report still does not show who searched.

## 1.0.18 - 2026-12-16

### Fixed

- User search results no longer link to a course the viewer cannot open. A hidden shared course still follows Moodle's own profile rules for whether the person is listed; the link falls back to the public profile.
- Course enrolment counts are removed again for viewers without `moodle/course:update`. The subtitle splitter now treats the bullet as one character, including counts stored in another language. [GHSA-rwpw-4v6f-8ccg](https://github.com/mooplugins/moodle-local_smartsearch/security/advisories/GHSA-rwpw-4v6f-8ccg)
- With email search enabled, a name or username term can no longer be combined with an email fragment to confirm that fragment. Viewers who may see emails are unchanged. [GHSA-v9rp-x77m-mxhw](https://github.com/mooplugins/moodle-local_smartsearch/security/advisories/GHSA-v9rp-x77m-mxhw)
- Search requests are bounded: at most 100 results per category, 200 characters, and 8 words. Terms are matched literally, so `%` and `_` are not wildcards. A very long query is shortened before it is logged. [GHSA-mphv-5rvv-vfm3](https://github.com/mooplugins/moodle-local_smartsearch/security/advisories/GHSA-mphv-5rvv-vfm3)
- Analytics stores at most one search every 2 seconds per user, and at most 200 rows per user in any 24-hour period. [GHSA-cx83-4636-c7q9](https://github.com/mooplugins/moodle-local_smartsearch/security/advisories/GHSA-cx83-4636-c7q9)
- Analytics downloads prefix a spreadsheet formula character in the plugin, so that does not depend only on the Moodle version. [GHSA-g9xm-6525-jqr8](https://github.com/mooplugins/moodle-local_smartsearch/security/advisories/GHSA-g9xm-6525-jqr8)
- The CI workflow pins its actions to reviewed commits, installs moodle-plugin-ci 4.5.13, and sets the token to read-only.
- The edit-user action uses `moodle/user:editprofile`. `moodle/user:edit` is not a capability on supported Moodle versions, and looking it up raised a debugging notice on every user result.
- Search ignores non-text keyword values, so an indexed plugin path no longer raises an array-to-string warning.

## 1.0.17 - 2026-11-06

### Fixed

- Privacy export includes structured user index metadata (firstname, lastname, email, username, and suspended).
- Search queries are stored with the user so they can be exported and deleted. A retention value below 1 is saved as 365 days (maximum 3650); 0 no longer means keep forever. The analytics report still does not show who searched.
- Feedback sent off-site is declared in the Privacy API. Technical details are included only when the user ticks that box.

## 1.0.16 - 2026-10-01

### Improved

- Incremental indexing cron no longer rebuilds settings/plugin admin-tree areas every run (weekly refresh, or always on full reindex).
- Orphan cleanup uses set-based `LEFT JOIN` queries instead of one `record_exists()` per indexed row.
- Index upserts skip `UPDATE` when content is unchanged.
- Settings and plugin indexing reuse a warm admin tree in the same run.

## 1.0.15 - 2026-08-26

### Added

- Optional `config.php` overrides:
    - `$CFG->local_smartsearch_feedback_email` — feedback destination (default `support@mooplugins.com`)
    - `$CFG->local_smartsearch_category_management_path` — category management path for managers/admins (default `/course/management.php`)

### Fixed

- Category search results for managers/admins now open Moodle course management (`/course/management.php`) instead of a non-existent `/courses.php` page.
- "Log in as" quick action now passes the correct course and user parameters expected by core.
- Bulk user indexing no longer drops extra roles when a user has multiple role assignments.
- Course "Enrolled users" counts ignore disabled enrolment methods (`enrol.status`).
- Removed Font Awesome Pro commercial license notices from category SVG icons.

## 1.0.14 - 2026-08-19

### Added

- Redesigned search overlay and dedicated results page with a cleaner, sectioned layout.
- In-search feedback modal so users can submit suggestions and bug reports from the search UI.
- SVG icons for result categories (course, activity, user, setting, plugin, category).
- Expanded role-aware permission filtering for search results (courses, activities, users, settings, plugins, categories, and admin URLs).
- Search analytics report page with a top-queries chart for administrators.

### Improved

- Search result subtitles and metadata are trimmed per viewer role (for example, user profile metadata and course enrolment counts).
- Feedback form select control now shows a visible dropdown indicator.
- Per-request permission caching during search for better performance on large result sets.

### Fixed

- Students no longer see "Enrolled users" counts on course search results.
- Subtitle permission stripping now works with both legacy pipe (`|`) and bullet (`•`) separators in indexed data.
- Analytics report no longer crashes on Moodle 4.5 when responsive chart options are unavailable (`set_responsive_options()` guarded for older core chart APIs).
- Moodle Plugin CI stylelint compliance for plugin CSS (no quoted or `data:` URI values in `url()`).

## 1.0.9 - 2026-06-24

### Added

- Initial public release of Smart Search for Moodle.
- Command-palette-style search interface.
- Search support for courses, activities, users, settings, plugins, and categories.
- Dedicated results page with category filters.
- Quick actions based on Moodle capabilities.
- Optional anonymous search analytics.
- Moodle Privacy API support.
- GitHub Actions Moodle Plugin CI workflow.
- PHPUnit tests for privacy metadata and analytics cleanup.
- `thirdpartylibs.xml`, `LICENSE`, and contributor documentation.

### Fixed

- Coding standards and PHPDoc compliance.
- External webservice return type.
- Stale PHPDoc on `indexer::add_to_index()`.
