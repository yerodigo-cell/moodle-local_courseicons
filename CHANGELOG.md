# Changelog

All notable changes to **Course Activity Icons (`local_courseicons`)** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [v2.2.5] - 2026-12-12

### Added
- Built-in letter library icons `Icon-LetterF.png`, `Icon-LetterG.png`, `Icon-LetterH.png`, `Icon-LetterI.png`, and `Icon-LetterJ.png` under `pix/library/`.
- PHPUnit assertions in `tests/courseicons_test.php` verifying anti-FOUC `:not([data-courseicon-ready="1"])` and `.path-course-section` head CSS rules.

### Fixed
- Eliminated flash of original Moodle activity icons (FOUC) by hiding pending custom icon `<img>` elements in `<head>` CSS (with a `@keyframes` fail-safe reveal), supporting `.path-course-section` pages, and guaranteeing AMD swapper initialization whenever head styles are injected.
- Prevented previous icon bitmaps from remaining visible during `pluginfile.php` downloads in `swapper.js` by clearing `src`/`srcset` and marking icons ready on `load`/`error`, re-applying icons when Moodle re-renders inner activity DOM nodes, applying rules in descending precedence order (`icons` > `defaults` > `globals`), and replacing the `150 ms` `MutationObserver` debounce with `requestAnimationFrame`.

---

## [v2.2.4] - 2026-12-06

### Added
- Native Moodle 2 `.mbz` backup and restore support (`backup_local_courseicons_plugin` and `restore_local_courseicons_plugin`) for both individual activity icons and per-course module default icons, including post-restore SVG/raster sanitization.
- Automated PHPUnit test suites (`tests/image_optimizer_test.php` and `tests/courseicons_test.php`) covering SVG sanitization, raster resizing, bulk/sequential form validation, head HTML generation, and course backup/restore.
- `thirdpartylibs.xml` manifest and trademark attribution notes in `README.md` for bundled external service icons.
- `.gitignore` and `export-ignore` rules in `.gitattributes` to keep OS metadata and development files out of release archives.

### Changed
- **Performance:** Replaced inline `base64` icon encoding and duplicate CSS/JSON URL output in `local_courseicons_standard_head_html()` with single-source, browser-cacheable versioned `pluginfile.php` URLs (`v3` cache schema).
- **Performance:** Filtered global and course default icon rules to only module types actively used in the course (`get_used_module_names()`), gated head/navigation injection with `can_access_course()`, and scoped `swapper.js` `MutationObserver` to course content containers instead of `document.body`.
- Reduced `js_call_amd('local_courseicons/form', 'init')` arguments to a scalar flag, loading UI strings via `core/str` and activity metadata from `data-*` attributes to eliminate Moodle developer mode payload warnings.
- Replaced deprecated Bootstrap 4 `.sr-only` table header classes with Moodle's `.accesshide` for Moodle 5.x and 6.0 compatibility.
- Removed `coursecreator` from default archetypes for `local/courseicons:manage` to align with Moodle core course-editing permissions.
- Replaced deprecated `imagedestroy()` calls in `image_optimizer` and hardened environment variable handling in `.github/workflows/release.yml`.

### Fixed
- Fixed bulk **Same icon for all** form pre-filling the draft area from the first selected activity and silently overwriting or deleting icons when submitted without choosing an icon.
- Fixed **Select all** checkbox on `globalmanage.php` by adding the `.courseicons-row` class to global table rows.
- Fixed missing confirmation modal when deleting individual icons from row action menus (`.courseicons-delete-single`) and corrected the cancel button label.

### Removed
- Removed legacy name-matching `course_restored` event observer in favor of native backup/restore ID and context mapping.
- Removed tracked macOS `.DS_Store` files and unused language string keys in English and Spanish packs.

---

## [v2.2.3] - 2026-11-29

### Added
- Sequential bulk icon assignment mode (**Sequential icons by selection order**), allowing teachers to assign distinct library or uploaded icons in the exact order activities were selected, with numbered selection badges and interactive slot reordering.

### Changed
- Served built-in icon library previews statically with `loading="lazy"` and `decoding="async"` for faster form rendering.
- Set a consistent sky-blue accent color on course section folder icons in the management table.

### Security
- Hardened IDOR checks by validating every `cmid` against the current course and module names against installed plugins.
- Added strict XML/SVG allowlist sanitization (`image_optimizer::sanitize_svg()`) and sandbox `Content-Security-Policy` headers on `pluginfile.php` SVG responses.
- Enforced `sesskey` checks across all state-changing actions, confined library paths with `realpath()`, guarded raster decoding against decompression bombs, and filtered head icon output by `cm_info::uservisible`.

---

## [v2.2.2] - 2026-10-12

### Added
- Grouped individual course activities under horizontal section header rows with section filtering in `manage.php`.

---

## [v2.2.1] - 2026-09-19

### Added
- Added new PDF icon (`icon-PDF.svg`) to the built-in icon library.

---

## [v2.2] - 2026-08-08

### Added
- Site-wide **Global default icons** management page (`globalmanage.php`) under *Site Administration > Plugins > Local plugins*, with full 4-level icon precedence hierarchy (Individual > Course Default > Global Default > Moodle Default).

---

## [v2.1.5] - 2026-07-28

### Added
- Added speaking activity icon (`Icon-speaking.svg`) to the built-in library and floating bulk action toolbar styling.

---

## [v2.1.4] - 2026-07-20

### Added
- Expanded and refreshed built-in activity icon library assets.

---

## [v2.1.3] - 2026-07-13

### Fixed
- Fixed CSS specificity and filemanager visibility when switching between library and custom upload tabs, and updated the Wayground icon.

---

## [v2.1.2] - 2026-07-03

### Changed
- Refreshed built-in library icons, management table UI, and Moodle Grunt AMD builds.

---

## [v2.1.1] - 2026-06-30

### Changed
- Updated library icons and plugin documentation.

---

## [v2.1] - 2026-06-29

### Added
- Built-in custom icon library picker tab alongside custom file uploads, powered by dedicated AMD modules with source maps.

### Fixed
- Replaced embedded-raster SVGs with native PNG assets to fix rendering in Safari.

---

## [v2.0] - 2026-06-14

### Added
- Course-level **Default icons** per module type (`local_courseicons_def`).
- Automatic raster image resizing/compression (`image_optimizer`), Moodle MUC caching (`course_css`), search/type filters, and bulk icon actions.
- Automated Moodle Plugin CI and Moodle.org release GitHub Actions workflows.

---

## [v1.0] - 2026-05-11

### Added
- Initial release allowing teachers to upload custom SVG, PNG, JPG, and GIF icons for individual course activities and resources.

[v2.2.5]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.2.4...v2.2.5
[v2.2.4]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.2.3...v2.2.4
[v2.2.3]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.1.4...v2.2.3
[v2.2.2]: https://github.com/yerodigo-cell/moodle-local_courseicons/releases/tag/v2.2.2
[v2.2.1]: https://github.com/yerodigo-cell/moodle-local_courseicons/releases/tag/v2.2.1
[v2.2]: https://github.com/yerodigo-cell/moodle-local_courseicons/releases/tag/v2.2
[v2.1.5]: https://github.com/yerodigo-cell/moodle-local_courseicons/releases/tag/v2.1.5
[v2.1.4]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/V2.1.3...v2.1.4
[v2.1.3]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.1.2...V2.1.3
[v2.1.2]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.1.1...v2.1.2
[v2.1.1]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.1...v2.1.1
[v2.1]: https://github.com/yerodigo-cell/moodle-local_courseicons/compare/v2.0...v2.1
[v2.0]: https://github.com/yerodigo-cell/moodle-local_courseicons/releases/tag/v2.0
[v1.0]: https://github.com/yerodigo-cell/moodle-local_courseicons/commit/7d16239
