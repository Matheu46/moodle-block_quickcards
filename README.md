# QuickCards (`block_quickcards`)

QuickCards is a spaced repetition flashcard block for Moodle 4.4+ and 5.x that helps students build and review personal study decks directly inside their Dashboard and courses.

- **What students can do:** Create and organize personal flashcard decks, pin any deck to one or more course blocks for quick access, add cards on the fly via a Quick Add modal without leaving the page, study due cards in keyboard-friendly active-recall sessions scheduled by the SuperMemo SM-2 algorithm, and share or migrate decks via JSON and Anki/Quizlet CSV/TSV import and export.
- **What teachers and administrators can do:** Place the QuickCards block on course pages or the Default Dashboard, restrict access by cohorts, toggle the user menu shortcut, and rely on Moodle's course backup and restore (`backup/moodle2`) to preserve course-pinned decks.

---

## Key Features

### 🧠 Spaced Repetition (SuperMemo SM-2 Engine)
- **Scientific Review Scheduling**: Adapts to individual memory retention, dynamically scheduling cards for review right before they are forgotten.
- **4-Tier Feedback System**:
  - **Again** (Rating 0): Resets repetitions, schedules card for review in the current session.
  - **Hard** (Rating 3): Increases interval conservatively and decreases ease factor.
  - **Good** (Rating 4): Standard interval progression based on current ease factor.
  - **Easy** (Rating 5): Extended interval jump with increased ease factor.
- **Smart Progress Tracking**: Tracks repetitions, ease factor, review intervals, and next review dates per card and user.

### 🎯 Context-Aware Moodle Block (Quick Shortcut)
The block works as a lightweight, context-aware shortcut to your flashcards, while full deck management lives in the dedicated pages (`view.php` and `deck.php`):
- **Dashboard (`/my`)**: Displays today's due cards count, decks needing immediate review, and quick access to study or open the full dashboard.
- **Course Pages**: Displays the decks pinned by the student to the current course, with a **Pin decks** modal to choose which personal decks appear in that course (the same deck can be pinned across multiple courses).
- **Quick Add & Quick Create Modals**: Create cards or new decks on the fly without leaving the current course or dashboard page via AJAX (`core/ajax`).

### 📖 Distraction-Free Study Session (`study.php`)
- **Keyboard Shortcuts**:
  - `Space` / `Enter`: Flip card / show answer.
  - `1`, `2`, `3`, `4`: Select rating (*Again*, *Hard*, *Good*, *Easy*).
- **Session Summary**: Real-time progress bar, remaining cards counter, and completion screen.

### 🗂️ Deck & Card Management (`view.php` & `deck.php`)
- **Deck Organizer**: Create, edit, and manage all your personal study decks in a clean, unified dashboard.
- **Card Explorer**: Filter cards by status (*All*, *Due Today*, *New*, *Learned*) and perform instant live search.
- **Deck Actions**: Rename, edit descriptions, reset study progress, or delete decks.

### 🔄 Import & Export (Anki, Quizlet & JSON)
- **JSON Backup & Restore**: Export full decks with or without personal SM-2 study progress history.
- **Anki & Quizlet Import**: Paste or upload TSV, CSV, or TXT exports directly with automatic delimiter detection (Tab, Comma, Semicolon).
- **Import into Existing Decks**:
  - Choose to create a new deck or append cards to an existing deck (from the dashboard or directly from the deck page).
  - **Duplicate Card Resolution**:
    - **Skip** (Default): Keeps existing cards and skips duplicates.
    - **Update**: Updates the answer while keeping the card's existing SM-2 review progress intact.
    - **Allow**: Adds cards even if identical questions already exist.

### 🔒 Privacy & Security (GDPR Compliant)
- **Moodle Privacy API (`core_privacy`)**: Supports full user data export (decks, cards, and review records) and erasure.
- **Course Backups (`backup/moodle2`)**: Course backups created *with user data* (which require `moodle/backup:userinfo`, typically restricted to managers/administrators) include the full content and SM-2 progress of any personal deck pinned to that course. Backups without user data do not include personal decks. On same-site restores (such as course duplication), existing decks are reused and pinned to the restored course without duplicating cards or review history.
- **Access Control & Ownership**: Rigorous capability, cohort, and ownership checks (`dml_missing_record_exception` on unauthorized access), plus enrollment/visibility validation on deck-to-course associations to prevent private course name disclosure.
- **XSS Defense-in-Depth**: Imported JSON and CSV content is sanitized via Moodle's `clean_text()` (HTMLPurifier) on input and rendered through `format_text()` on output, with whitelisted text formats.
- **Safe Sharing & Exports**: CSV exports neutralize spreadsheet formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`) per OWASP guidelines, and file downloads send `X-Content-Type-Options: nosniff`.
- **Import DoS & Bounds Protection**: Enforces a 5 MB payload limit, a maximum of 2,000 cards per import, JSON nesting depth limits, and safe bounds clamping on imported SM-2 progress values.

---

## Requirements

- **Moodle**: 4.4+ (Build 2024042200 or higher) / Moodle 5.x
- **PHP**: 8.1, 8.2, or 8.3
- **Database**: PostgreSQL 13+, MariaDB 10.6+, or MySQL 8.0+

---

## Installation

1. Copy or clone the plugin directory into your Moodle installation:
   ```bash
   git clone <repo-url> blocks/quickcards
   ```
2. Log in to Moodle as an administrator and go to **Site administration > Notifications** to run the database installation.
3. *(Recommended)* Add the **QuickCards** block to the **Default Dashboard** (`Site administration > Appearance > Default Dashboard page`) so students have immediate access to their flashcards.

---

## Technical Architecture

- **Backend**: Strict PSR-4 namespaces (`block_quickcards\*`), Moodle External API (`core_external`), Delegated DB transactions, and parameterized `$DB` queries.
- **Frontend**: Modern ES6 AMD modules (`amd/src/*.js`) compiled with Grunt/Babel (no jQuery dependency), Mustache templates (`templates/*.mustache`), and responsive Bootstrap 5 styling.
- **Automated Testing**: Comprehensive PHPUnit test suite covering SM-2 algorithm calculations, card reviews, export/import roundtrips, duplicate handling, and access control.

---

## License

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.
