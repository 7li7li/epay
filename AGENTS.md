# Repository Guidelines

## Project Structure & Module Organization

This repository is a PHP payment platform. Root PHP files such as `index.php`, `api.php`, `submit.php`, `mapi.php`, `cashier.php`, and `cron.php` are public entry points. Shared bootstrap code, helpers, payment abstractions, and vendored libraries live in `includes/`; its `composer.json` requires `wechatpay/wechatpay`. Admin pages are in `admin/`, merchant/user pages in `user/`, checkout UI in `paypage/`, gateway integrations in `plugins/<gateway>/`, install and upgrade SQL in `install/`, static assets in `assets/`, and front-page themes in `template/<theme>/`.

## Build, Test, and Development Commands

Run from the repository root unless noted.

- `php -S 127.0.0.1:8000 -t .` starts a local PHP server for manual testing.
- `cd includes; composer install` restores PHP dependencies for `includes/vendor/`.
- `php -l path/to/file.php` checks one PHP file for syntax errors.
- `Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }` checks all PHP files in PowerShell.
- Visit `/install/` on a new local instance and apply SQL from `install/install.sql` or update scripts as needed.

## Coding Style & Naming Conventions

Follow the existing PHP style: procedural entry-point files, class-based library and plugin code, short array syntax, and braces on the same line. Use four spaces for new indentation, but preserve tabs in legacy blocks when making minimal edits. Plugin directories and class names should match the gateway name, for example `plugins/qqpay/qqpay_plugin.php` with class `qqpay_plugin`. Keep shared logic in `includes/lib/` or `includes/functions.php`; avoid duplicating gateway code outside `plugins/`.

## Testing Guidelines

No automated test suite is currently present. For each change, run PHP syntax checks on affected files and manually exercise the relevant flow: admin changes under `/admin/`, merchant changes under `/user/`, checkout changes under `/paypage/`, and gateway changes through a sandbox or mocked channel configuration. For payment callbacks, verify successful, failed, and duplicate notification handling.

## Commit & Pull Request Guidelines

This checkout has no existing commit history, so use clear imperative commit messages such as `Fix QQ Pay callback validation` or `Add merchant settlement filter`. Pull requests should describe the changed payment/admin/user flow, list manual verification steps, mention database or config changes, and include screenshots for UI changes.

## Security & Configuration Tips

Treat `config.php`, merchant keys, certificates, and files under plugin `cert/` directories as secrets. Do not commit production credentials, callback payload dumps, or generated install locks. Validate input at public entry points and keep payment signature verification close to the gateway plugin that owns it.
