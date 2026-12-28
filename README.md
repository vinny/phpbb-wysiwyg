# WYSIWYG editor phpBB extension [![Tests](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/tests.yml/badge.svg)](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/tests.yml) [![QA](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/qa.yml/badge.svg)](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/qa.yml) [![Vitest](https://img.shields.io/badge/tested%20with-vitest-6E9F18?logo=vitest)](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/qa.yml) [![Performance & E2E](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/performance.yml/badge.svg)](https://github.com/vinny/phpbb-wysiwyg/actions/workflows/performance.yml) [![Maintainability Rating](https://sonarcloud.io/api/project_badges/measure?project=vinny_phpbb-wysiwyg&metric=sqale_rating)](https://sonarcloud.io/summary/new_code?id=vinny_phpbb-wysiwyg)

Replaces the native BBCode text editor with a visual editor built on TipTap. Content is stored in the database as standard BBCode, preserving compatibility with native phpBB formatting, search indexing, notifications, and future updates.

## Features

- **Decoupled parser:** Converts BBCode to HTML for editing in the browser, and translates it back to BBCode when saving.
- **ACP settings:** Enable the editor across the board, configure defaults, and allow users to toggle it on or off.
- **User preferences:** Let users select their preferred editor interface in their posting settings.
- **Local assets:** Editor scripts are bundled locally. Zero external CDN dependencies.
- **Fallback support:** Falls back to the native phpBB textarea if JavaScript is disabled or fails to load.

## Requirements

- phpBB 3.3.0 or higher
- PHP 7.2 or higher

## Installation

1. Download the latest release package from the [Releases page](https://github.com/vinny/phpbb-wysiwyg/releases).
2. Extract and copy the extension files into your phpBB directory under `ext/vinny/wysiwyg/`.
3. Go to the ACP -> **Customise** -> **Manage extensions**.
4. Locate **WYSIWYG editor** under the disabled list and click **Enable**.

## Configuration

### Admin Control Panel (ACP)
Configure options in **ACP** -> **Extensions** -> **WYSIWYG editor**:
- **Enable WYSIWYG editor**: Toggle the visual editor for the entire board.
- **Enabled by default**: Set the visual editor as the default for new users and guests.
- **Allow toggling**: Let users override the default setting and switch back to the plain BBCode editor.

### User Control Panel (UCP)
If toggling is allowed, users can select their preferred interface in **UCP** -> **Board preferences** -> **Edit posting defaults**:
- Standard BBCode editor
- WYSIWYG editor

## BBCodes

When enabled, the extension installs the following BBCodes (hidden from the native posting buttons so the visual toolbar stays clean):

- `[align=left|center|right|justify]`
- `[s]`
- `[h1]`, `[h2]`, `[h3]`, `[h4]`
- `[highlight]`
- `[sub]`, `[sup]`
- `[hr]`
- `[table]`, `[tr]`, `[td]`

If any of these BBCodes already exists on your board before installation, it will **not** be overwritten or reinstalled. The extension tracks the exact IDs of the BBCodes it creates, so disabling the extension or deleting its data only removes those rows and never deletes pre-existing or manually added BBCodes.

## Development

See [DEVELOPMENT.md](DEVELOPMENT.md) for instructions on building from the repository, running local tests, and the GitHub Actions workflows.

## Support

If you find this extension useful, you can support its development on Ko-fi:

[![ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/J3J51IS0BE)

## License

[![License](https://img.shields.io/badge/License-GPL%20v2-green.svg)](license.txt)
