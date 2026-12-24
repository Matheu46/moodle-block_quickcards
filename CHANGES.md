# Changelog

All notable changes to **QuickCards** (`block_quickcards`) are documented in this file.

## v1.1.1 (2026-12-23)

### Fixed
- **Atomic deletions**: Wrapped multi-table deletes in `block_quickcards_delete_deck` and `block_quickcards_delete_card` inside delegated database transactions (`$DB->start_delegated_transaction()`).
- **Internationalization**: Replaced the hardcoded `0 due` badge in `templates/view.mustache` with the `duecountbadge` language string, and removed hardcoded English fallbacks in `amd/src/deck_manager.js`.

### Changed
- **API cleanup (`block_quickcards_update_deck`)**: Removed the unused `courseid` parameter and return field from `classes/external/update_deck.php`, as course pinning is managed via `block_quickcards_set_course_decks`.
- **Documentation**: Clarified in `README.md` that course backups created with user data (`moodle/backup:userinfo`) include personal decks pinned to that course.

### Removed
- Removed unused v1.0.0 leftovers: `manager::get_user_courses_options()`, the unused `descriptionformat` key in `exporter::export_deck()`, and the unused `core\output\pix_icon` import in `classes/hooks.php`.

---

## v1.1.0 (2026-12-11)

### Added
- **Many-to-many course pinning (`block_quickcards_deck_courses`)**: Decks are now personal and can be pinned to one or more courses simultaneously via the new **Pin decks** modal in the course block (`block_quickcards_set_course_decks` webservice).
- **Course Backup & Restore (`backup/moodle2`)**: Added full Moodle course backup and restore support for course-pinned decks, cards, and SM-2 review progress. Same-site restores reuse the user's existing deck without duplicating cards or progress, while cross-site restores (or restores of deleted decks) recreate them cleanly.
- **Missing language string**: Defined `nodeckselected` in `lang/en/block_quickcards.php`.

### Changed
- Simplified the personal dashboard (`view.php`), deck management page (`deck.php`), and creation/import modals by removing course-specific badges, dropdowns, and filters.
- Updated `classes/privacy/provider.php` so personal decks, cards, and reviews map to `CONTEXT_USER`, while course pins map to `CONTEXT_COURSE`.
- Updated `styles.css` and Mustache templates to use Bootstrap 5.3 CSS variables and semantic classes for full dark mode compatibility.

---

## v1.0.0 (2026-11-21)

### Added
- Initial stable release of QuickCards (`block_quickcards`) for Moodle 4.5+.
- SuperMemo SM-2 spaced repetition study engine (`study.php`).
- Context-aware QuickCards block with Quick Add Card and Quick Create Deck modals.
- Full deck and card management (`view.php`, `deck.php`) with server-side pagination, status filters, and live search.
- JSON export/import (with optional SM-2 progress) and Anki/Quizlet CSV/TSV import (including Anki 2.1.54+ `#separator:`/`#deck:` headers and duplicate handling).
- GDPR Privacy API (`core_privacy`), cohort access restrictions, user menu shortcut setting, and security hardening (XSS sanitization, CSV formula injection protection, enrollment validation).
