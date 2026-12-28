# Changelog

All notable changes to this project will be documented in this file.

## [1.0.0-RC3] - Unreleased

### Fixed
- Enabled image alignment (`[align=left|center|right|justify][img]...[/img][/align]`): added `'image'` to TipTap `TextAlign` types, added CSS block alignment rules in `wysiwyg.css` (excluding `.smiley` and `.emoji`), preserved `text-align` on `<img>` export in `converter.php`, and added a Golden Master round-trip fixture (closes #9).

### Changed
- Expanded Playwright E2E (`tests/e2e/editor.spec.js`) with smiley/emoji + Preview, inline attachment upload, Quick Reply, and ACP contact editor tests, and added `mobile-chrome` and `mobile-safari` projects to the `performance.yml` matrix alongside `chromium` and `webkit`.
- Updated `vitest` from `3.2.7` to `4.1.12` to resolve Dependabot advisories in `@vitest/mocker`, `vitest`, and transitive `tinypool` (0 vulnerabilities).
- Updated all `@tiptap/*` packages from `3.31.0` to `3.35.3` and rebuilt `styles/all/template/js/tiptap-simple.js`.
- Excluded `README.md`, `CHANGELOG.md`, and `styles/all/template/js/src/` from the release zip in `.github/workflows/release.yml`.
- Moved development, build, testing, and CI workflow instructions out of `README.md` into `DEVELOPMENT.md`.

## [1.0.0-RC2] - Unreleased

### Fixed
- Fixed `toggleSourceMode()` flipping `isSourceMode` to `true` before calling `exportInstanceToBBCode()`, which caused switching from Visual to Source mode to return the empty textarea value instead of converting the editor content to BBCode.
- Made Playwright E2E fail fast in `.github/workflows/performance.yml` (removed `|| true` and silent skip, added bounded server readiness check, inline SQLite install config, and triggered on `1.0.0-RC*` and PRs).
- Extracted `styles/all/template/js/src/editor-config.js` so `tests/javascript/editor-bootstrap.test.js` imports and tests the real production `parseEditorConfig()` helper.
- Unified URL sanitization onto an allowlist (`http`, `https`, `mailto`, relative paths) across both `security-helpers.js` and `opaque_bbcode_codec.php`, rejecting `ftp:`/`blob:`/`data:`/`vbscript:`/`javascript:` and filtering unsafe `srcset` entries.
- Tracked BBCode IDs created by `migrations/v100_install_data.php` in `wysiwyg_installed_bbcodes` so `revert_bbcodes()` only removes rows created by the extension and never deletes pre-existing BBCodes.
- Changed `converter::toHtml($bbcode, $is_trusted_xml = false)` to treat input as untrusted by default, requiring explicit `true` for server-side s9e XML.
- Fixed shifted constructor arguments in `tests/performance/benchmark.php` and benchmarked the full default untrusted BBCode -> HTML path alongside HTML -> BBCode.
- Updated `composer.json` version to `1.0.0-RC2`.
- Added `@playwright/test` to `devDependencies`, phpBB login support in `tests/e2e/editor.spec.js`, and unconditional source-mode toggle assertions.

### Added
- Expanded Playwright E2E (`tests/e2e/editor.spec.js`) to cover content preservation across mode toggles, real topic creation/submission, editing existing posts, UCP signature/PM editors, and AJAX conversion failure resilience.
- Expanded functional tests (`tests/functional/wysiwyg_test.php`) with edit round-trip rendering and DB verification of `wysiwyg_installed_bbcodes` tracking.
- Added CI check in `.github/workflows/qa.yml` verifying the compiled `styles/all/template/js/tiptap-simple.js` bundle matches source.
- Added Chromium Playwright E2E job to `.github/workflows/performance.yml`.
- Added stateful install/rollback/reinstall migration test, expanded security tests (`blob:`, `ftp:`, `poster`, `srcset`), `tests/javascript/editor-bootstrap.test.js`, and a real phpBB posting round-trip functional test.
- Added Playwright E2E configuration and starter specs (`playwright.config.js`, `tests/e2e/editor.spec.js`) targeting Chromium, Firefox, and WebKit.
- Added CLI performance benchmark (`tests/performance/benchmark.php`) for `1 KB` to `512 KB` payloads and scheduled `.github/workflows/performance.yml`.
- Added dedicated security test suite (`tests/security/security_test.php`) covering XSS tags, event handlers, obfuscated URI schemes, CSS attacks, XXE rejection, and tampered opaque envelopes.
- Added phpBB functional tests (`tests/functional/wysiwyg_test.php`) for posting, Quick Reply, UCP preferences, signature, PM compose, and ACP settings, and enabled `RUN_FUNCTIONAL_TESTS: '1'` in `.github/workflows/tests.yml`.
- Added Golden Master BBCode round-trip fixtures under `tests/fixtures/bbcode/` (`formatting.json`, `blocks.json`, `regressions.json`) and `tests/text_formatter/roundtrip_test.php`.
- Added Vitest + jsdom test suite (`vitest.config.js`, `tests/javascript/security-helpers.test.js`), extracted `styles/all/template/js/src/security-helpers.js`, and added a `vitest` job to `.github/workflows/qa.yml`.
- Added unit tests for `text_formatter/preview_renderer.php` covering cache hits, factory fallback, missing cache files, and unavailable dependencies.
- Added `phpstan.neon`, `.github/workflows/qa.yml` (PHPStan + `npm audit`), and QA status badge in `README.md`.

### Security
- Hardened `converter::isS9eXml()` to require matching `<r>...</r>` or `<t>...</t>` root tags and reject `<!DOCTYPE` / `<!ENTITY` declarations.
- Restored previous `libxml_use_internal_errors()` state inside `try`/`finally` blocks in `converter::toBBCode()` and `converter::xmlToHtml()`.
- Made CSRF check in `wysiwyg_controller::validate_request()` fail closed when `check_link_hash()` is unavailable and caught unexpected exceptions in `bbcode_to_html()`.

### Changed
- Expanded `converter_test.php` and `wysiwyg_controller_test.php` for XML validation, `libxml` state restoration, CSRF rejection, payload limits, untrusted XML flag, and exception masking.
- Moved editor UI translation strings from `language/en/common.php` into `language/en/editor.php` (keeping the `WYSIWYG_` prefix) and removed unused translation keys.
- Replaced `main_listener::get_wysiwyg_lang_json()` with a trimmed `data-lang` map built in `styles/all/template/wysiwyg_bootstrap.html` containing only the 72 keys used by the JavaScript editor.
- Loaded `editor.php` on demand before BBCode-to-HTML conversion in `main_listener` and in `wysiwyg_controller::validate_request()`.

## [1.0.0-RC1] - 2026-12-25

### Fixed
- Resolved SonarCloud findings: switched BBCode fingerprint hash from `md5` to `sha256`, replaced regex attribute parsing with a linear scanner, switched to `Number.parseInt`/`Number.isNaN`, fixed `Mod-Enter` shortcut return value, added `aria-label` to hidden initial textarea and ACP submit/reset inputs, pinned `test-framework` action by SHA, and added `--ignore-scripts` to `npm ci`.
- Added SonarCloud workflow, `sonar-project.properties`, and maintainability badge in `README.md`.
- Hidden native color palette (`#colour_palette`, `#color_palette_placeholder`), `.bbcode-status`, and ACP BBCode options line while collapsing the reserved 90px palette gutter in ACP forms (restored automatically when toggling to source mode).
- Fixed editor not appearing on ACP pages (including extension ACP modules and numeric module IDs) by removing the overly strict module allowlist in `on_adm_page_header`.
- Fixed duplicate `list` items (empty bullets / skipped numbers) caused by double newlines from TipTap `<p>` wrappers inside `<li>`.
- Fixed extra blank lines appearing in the editor after clicking Preview (removed redundant whitespace nodes between block tags, skipped structural newlines around `<LIST>` and `<br/>`, emitted empty `<p></p>` without `<br>` so ProseMirror does not create a `HardBreak`, and removed bottom margin on editor paragraphs).
- Fixed pasted inline `[c]` code converting into block `[code]` boxes.
- Fixed `[color]` duplicating/accumulating when changing the color of already-colored text and normalized `rgb()`/`rgba()` colors to hex so phpBB does not escape quotes as `&quot;`.
- Removed duplicate `ALIGN` switch case in `converter.php` so text alignment maps properly to paragraphs and blocks inside TipTap.
- Added `HIGHLIGHT` (`<mark>`) and table header (`<th>`) conversion support between TipTap and BBCode.
- Removed unreachable dead code branches in `converter.php` (`br`, `details`, and duplicate `attachment` handling).
- Fixed `align=` detection and deletion in `v100_install_data.php`, reversed `revert_data()` module removal order, switched to `NUM_CORE_BBCODES`, checked `BBCODE_LIMIT`, and invalidated SQL/text formatter caches after BBCode changes.
- Decoded HTML entities in PM compose messages before s9e parsing to prevent double-encoding when quoting or editing private messages.
- Fixed duplicate global `document` click/keydown listeners accumulating when multiple editors are initialized on the same page.
- Configured `TableHeader` with `data-bbcode="td"` so header cells convert cleanly to BBCode.

### Security
- Replaced regex-based HTML preview sanitization in `opaque_bbcode_codec.php` with `DOMDocument` (`LIBXML_NONET`), stripping dangerous tags (`script`, `style`, `iframe`, `object`, `embed`, `applet`, `base`, `meta`, `link`, `form`, `svg`, `math`), `on*` handlers, `srcdoc`, and unsafe URI schemes.
- Aligned client-side `sanitizePreviewHtml()` with the stricter tag and URL allowlist rules.
- Added `LIBXML_NONET` to `DOMDocument::loadHTML()`.
- Escaped backslashes and quotes in BBCode attributes via `quoteBBCodeAttr()`, cast quote metadata (`post_id`, `time`, `user_id`) to integers, and rejected unsafe/malformed link URLs.
- Removed inline `onclick` handler from editor `codebox` markup for CSP compatibility.
- Removed legacy v1 fallback from `core.text_formatter_s9e_parse_before`.

### Performance & phpBB Standards
- Injected `@language` and `@auth` into `main_listener` and loaded `common.php` on demand instead of globally in `core.user_setup`.
- Skipped Quick Reply asset/data preparation on `viewtopic` when Quick Reply is disabled or the user lacks `f_reply` permission.
- Scoped `on_adm_page_header` to ACP modules that render posting buttons.
- Extracted shared editor bootstrap markup into `styles/all/template/wysiwyg_bootstrap.html` using `hidden`.
- Modernized `adm/style/acp_wysiwyg_body.html` to lowercase Twig and HTML5.
- Enabled `EPV: '1'` in CI and added automatic release workflow for version bumps.
- Extracted `controller/acp_controller.php` and simplified `acp/main_module.php` to match official phpBB extensions.
- Split `language/en/acp_wysiwyg.php` from `language/en/info_acp_wysiwyg.php` so ACP form labels load only on the settings page.
- Switched `v100_install_data.php` to `container_aware_migration` and switched `main_listener` to `@routing.helper`.
- Updated `composer.json` to `1.0.0-RC1` with `soft-require` upper bound (`>=3.3.0,<4.0.0@dev`) and updated `README.md` installation instructions to link to Releases.
- Added `data-ajax="true"` to the ACP settings form.

### UI & Accessibility
- Consolidated CSS colors, shadows, and monospace font into `:root` tokens with automatic dark mode (`prefers-color-scheme: dark`).
- Added `:focus-visible` outlines, `prefers-reduced-motion: reduce` fallback, disabled button styles, and larger touch targets on coarse pointers.
- Replaced `transition: all`, `calc(100vw - 20px)`, and duplicate table/details CSS rules.
- Updated color grid to `minmax(0, 1fr)` and replaced native `window.prompt()` / `window.alert()` dialogs with styled modal and inline footer notices.
