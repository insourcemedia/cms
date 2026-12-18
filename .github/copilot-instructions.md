# InSource CMS repository instructions

# Project Context & Rules - suggested by Gemini
- This repository is a **reusable custom CMS core library** running on **PHP 8.3**.
- Individual websites (such as e-commerce stores or blogs) are built on top of this core in separate repositories.
- **CRITICAL RULE:** Do NOT flag functions, classes, or methods as "unused" or "dead code" just because they are not called inside this repository. Treat all public functions and classes as part of a public API used by external client sites.
- **Backward Compatibility:** Do NOT rename public functions, change parameter orders, or remove existing parameters unless explicitly asked. Client sites depend on the current function signatures.
- **Goal:** Focus on internal performance optimization, security hardening, and compatibility with PHP 8.4 and future PHP versions.

# Architecture Rules (Procedural PHP) - suggested by Gemini
- This is a **monolithic procedural PHP 8.3 CMS**.
- **DO NOT convert procedural code into OOP classes, methods, or namespaces.** Keep the existing procedural architecture.
- **Global Variables:** Be extremely careful with `global $var;` declarations (such as database connections or site settings). Do not remove or rename global variables, as external site templates depend on them.
- **Function Signatures:** Keep all existing function names, parameter orders, and return formats identical so existing websites do not break.
- **Focus:** Only modernize the *internal* logic of functions (e.g., upgrading old array/string loops, switching to prepared SQL statements, fixing PHP 8.4+ deprecations, and reducing duplicate queries).

## Project overview

- This is a legacy PHP CMS and not a conventional framework application.
- Requests normally enter through `index.php` and route through `content/index.php`.
- Shared setup and helpers are loaded from `_libs/_setup.php`, `_libs/shared_lib.php`, and `_libs/_libs_inc.php`.
- Site configuration is split between `_libs/_setup.php` (non-sensitive behavior/preferences) and `_libs/_setup_enc.php` (sensitive database/API values).
- Admin and panel code is primarily under `_panels/`; public page routing and site-specific code is under `content/`.

## Working conventions

- Preserve the existing procedural PHP style and `accessData($request, $argument, $argument2)` configuration pattern unless a task explicitly requires a structural change.
- Reuse existing shared helpers instead of introducing a new framework, autoloader, or duplicate utility layer.
- Use `require_once` for shared libraries and avoid circular includes. `_libs/_libs_inc.php` is the common include bundle.
- For scripts that may run from the command line, derive paths from `dirname(__FILE__)` or a nearby `*_Path` variable. Do not assume `DOCUMENT_ROOT` is available.
- Preserve support for PHP 8.3 CLI and legacy production PHP compatibility. Do not introduce syntax or APIs not supported by the site's deployed PHP version.
- Keep vendor, third-party, and generated assets intact unless the task specifically targets one of those files.

## Configuration and secrets

- Never read, print, duplicate, or commit database credentials or API secrets.
- Put non-sensitive CMS behavior in `_libs/_setup.php` and sensitive values in `_libs/_setup_enc.php`.
- Do not rename or move `_setup_enc.php` without a migration plan.
- Treat `_setup.php`, `$_SESSION`, database preferences, and `accessData()` results as runtime configuration; account for missing values and CLI contexts.

## Routing and state

- Keep top-level routing in `content/index.php` and public entry behavior in `index.php`.
- Preserve special URL handling for robots, sitemap, image, file, PDF, e-store, tracking, and AJAX paths near the existing routing checks.
- Keep database and session initialization order intact: `_libs/_libs_inc.php` loads setup, shared helpers, and optional site modules; `setupInitContent()` initializes preferences and media configuration.
- When changing session state, use clear keys and restore/clean temporary state when a request is complete.
- Preserve `$_SESSION['masterPrefs']`, `$_SESSION['sitePanels']`, and `$_SESSION['mediaDef']` structures when adding CMS features.

## Database and input handling

- Use `processDB()` and `escapeString()` for database operations and user-derived SQL values.
- Reuse `checkSlashes()`, `validHostCheck()`, and the existing validation helpers for input normalization and host protection.
- Do not replace legacy SQL construction with a different ORM or database API for a small change.
- Check table availability with the existing `table_exists()`/panel setup helpers before querying CMS tables that may be disabled.
- Protect alternate-database and store paths: preserve `altTableDbCheck()` connection switching and reconnect to the primary database afterward.

## Output and assets

- Escape dynamic HTML output appropriately for the surrounding context.
- Preserve existing URL and asset conventions rooted at `/_css`, `/_js`, `/_images`, `/_uploads`, and `/content`.
- For responsive and admin UI work, follow the closest existing CSS/JS patterns in `_css`, `_js`, `_panels/admin`, and `content/includes`.
- Do not rewrite or optimize vendored JavaScript/CSS collections as incidental cleanup.

## Testing and validation

- There is no repository-wide automated test runner or manifest in the main project.
- For PHP edits, run `php -l <changed-file>` on every changed PHP file.
- For PHP entry points or routing changes, run a local PHP lint first, then start/inspect the relevant local CMS route or admin page when that environment is available.
- For database, session, upload, payment, email, or image changes, validate the narrow workflow on a local/dev site with test credentials and disposable records.
- Never use live payment, mail, or external-service operations for a smoke test.

