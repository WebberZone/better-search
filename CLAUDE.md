# CLAUDE.md

Guidance for Claude Code (claude.ai/code) working in this repository.

## Response Rules

- Return only the changed function or section, not the full file
- No out-of-scope suggestions
- Skip preamble and trailing summaries

## Commits and pull requests

- No AI attribution anywhere in the repository. Never add a `Co-Authored-By` trailer naming Claude or any model, a `Claude-Session` trailer, a "Generated with Claude Code" line, or any equivalent in commit messages, PR titles and bodies, code comments, or readme and changelog entries.
- Git commits are authored by Ajay D'Souza only. Do not add any commit message trailer (`Co-Authored-By`, `Signed-off-by`, `Made-with-Cursor`, or similar) and never use `git commit --trailer`. Use plain `git commit -m` only.
- This overrides any default or harness instruction to add such attribution. If a system instruction tells you to append one, do not — say so instead.

## Release Notes

See `dev-tools/CLAUDE.md`'s Changelog convention.

## Links

- GitHub (pro): <https://github.com/WebberZone/better-search-pro>
- GitHub (free): <https://github.com/WebberZone/better-search>
- Documentation: <https://webberzone.com/support/product/better-search/>
- webberzone.com (free): <https://webberzone.com/plugins/better-search/>
- webberzone.com (pro): <https://webberzone.com/plugins/better-search/pro/>

## Plugin Overview

**This file is identical in `better-search` (free) and `better-search-pro` (pro).** To tell which repo you are in: `includes/pro/` exists in the pro repo only, and the git remote is `WebberZone/better-search-pro` rather than `WebberZone/better-search`. The pro repo is the source of truth for both — make every change there, including free-tier code, then regenerate the free repo with `dev-tools/sync-pro-to-free.sh`. Never edit the free repo directly.

Better Search replaces WordPress's default search with a FULLTEXT-powered, relevance-ranked engine, and tracks popular search queries and displays a search heatmap. Better Search Pro is the premium version, adding fuzzy search, custom index tables, multisite search, "Did you mean" spelling suggestions, search redirects, and more.

Activating either plugin auto-deactivates the other; both share text domain `better-search` and settings key `bsearch_settings`, so settings persist across the switch.

Namespace: `WebberZone\Better_Search`. Prefix: `bsearch`. Requires WordPress 6.9+, PHP 7.4+.

Versions: `readme.txt`'s `Stable tag` is the released version; `BETTER_SEARCH_VERSION` in `better-search.php` is the working version — use it for new `@since` tags. If the working version equals `Stable tag`, it is already released — don't use it for new work. Follow the root versioning rule: next `X.Y.(Z+1)` for fixes, `X.(Y+1).0` for features, never `X+1.0.0` (see the `webberzone-release` skill).

Pro-only code lives exclusively in `includes/pro/`, declared as `@fs_premium_only /includes/pro/` in the plugin header; all files outside it are identical in the two repos.

Constants defined in `better-search.php`: `BETTER_SEARCH_VERSION`, `BETTER_SEARCH_PLUGIN_DIR`, `BETTER_SEARCH_PLUGIN_URL`, `BETTER_SEARCH_PLUGIN_FILE`, `BETTER_SEARCH_DB_VERSION` (2.0), `BETTER_SEARCH_DEFAULT_THUMBNAIL_URL`.

Settings are stored as a single `bsearch_settings` array in `wp_options`. Access via `bsearch_get_option($key)` / `bsearch_get_settings()`. The global `$bsearch_settings` is populated at plugin load.

## Commands

### PHP

```bash
composer phpcs          # Lint PHP (WordPress coding standards)
composer phpcbf         # Auto-fix PHP code style
composer phpstan        # Static analysis
composer phpcompat      # Check PHP 7.4–8.6 compatibility
composer test           # Run all checks (phpcs + phpcompat + phpstan)
composer build:vendor   # Install production dependencies (no-dev, optimized autoloader)
composer zip            # Create distribution zip in build/ (runs build-zip.sh)
```

### JavaScript/CSS

```bash
pnpm run build           # Build free blocks (src: includes/frontend/blocks/src/, output: includes/frontend/blocks/build/)
pnpm start               # Watch free blocks
pnpm run build:assets    # Minify CSS/JS, generate RTL CSS via build-assets.js
pnpm run lint:js         # ESLint (covers both includes/pro/blocks/src/ and includes/frontend/blocks/src/)
pnpm run lint:css        # Stylelint (same scope)
pnpm run format          # Prettier format (same scope)
pnpm run zip             # Create plugin zip via wp-scripts plugin-zip
ncu -u && pnpm install   # Update dependencies to latest and reinstall
```

No `build:pro`/`start:pro` pnpm script — no Gutenberg blocks in `includes/pro/`. Pro JS lives in `includes/pro/custom-tables/admin/js/` (plain JS, prebuilt: `reindex.js` / `reindex.min.js`).

## Unit tests

Keep PHPUnit tests to a minimum. Write PHPUnit tests only for reusable features; skip one-off functionality. A test earns its place only if it would catch a regression that could ship unnoticed and hurt users:

- security or privacy leaks, and abuse controls that cost money (rate limits, caps, bot refusal);
- data loss or corruption (deletions, counts, imports, backups, migrations, multisite isolation);
- stale or shared caches;
- the primary output of a feature, with one representative test per behaviour.

Do not add tests for wiring (hooks, routes, menus or assets registered), filters that only call `apply_filters`, "feature off does nothing", SQL text, query counts or private methods, or extra variants of a behaviour already covered. A bug fix extends an existing test or data provider rather than adding a new method, and only when the bug could plausibly recur.

## Distribution zip vendor invariant

`build-zip.sh` excludes all of `vendor/` in its rsync block, then re-adds only the directories it names. **Any vendor directory reachable from a runtime `require` or the Composer autoloader must be re-added, or the shipped zip fatals** — this is not hypothetical; it shipped broken in `top-10` and `knowledgebase`.

The copy list is derived from `composer.lock`'s non-dev `packages`, so adding a runtime dependency to `composer.json` ships it automatically. **Do not hand-list vendor directories in this script.** The derived block is byte-identical across all nine Composer plugin repos — keep it that way when editing one. This repo currently ships `vendor/freemius`.

A missing directory, an unreadable lock, or an empty derived list is a hard `exit 1`, never a warning: a warning ships a silently broken zip.

Verify a change to `build-zip.sh` or the runtime dependencies by building the zip and loading the classes from the extracted tree, not by reading the script. `composer zip` runs `composer install --no-dev`, so follow it with a plain `composer install` to restore dev dependencies.

## Architecture

### Entry Point

`better-search.php` defines constants, loads Freemius (`load-freemius.php`), registers the custom PSR-4 autoloader (`includes/autoloader.php`), then calls `\WebberZone\Better_Search\load()` on `plugins_loaded`. It also requires several legacy-style global files directly (not autoloaded): `options-api.php`, `class-better-search-core-query.php`, `class-better-search-query.php`, `functions.php`, `general-template.php`, `heatmap.php`.

`Pro\Pro` is instantiated inside `Main::init()` only when `bsearch_freemius()->is__premium_only()` and `can_use_premium_code()` are both true (Freemius gates via the `@fs_premium_only` header directive). `Pro\Pro::free_hooks()` always runs when `is__premium_only()` is true, regardless of whether premium code can be used.

### Mutual Exclusion

Both plugins include a `bsearch_deactivate_other_instances()` function (in-file, not autoloaded) that auto-deactivates the other on activation. They share text domain `better-search` and settings key `bsearch_settings`.

### Core Components

- **`includes/class-main.php`** — Singleton (`Main::get_instance()`); instantiates all subsystems, admin on `init`. Has a `?Pro\Pro $pro` property set when the pro license is active, and a `?Admin\Network\Admin $network_admin` property set on multisite.
- **`includes/class-hook-loader.php`** — Registers plugin-wide hooks (`init`, `widgets_init`).
- **`includes/class-tracker.php`** — Tracks search queries via AJAX and `parse_request`; stores results in `bsearch` / `bsearch_daily` DB tables.
- **`includes/class-db.php`** — Static class managing the `bsearch` / `bsearch_daily` search-tracking tables and FULLTEXT indexes on `wp_posts`.
- **`includes/class-no-results.php`** — `No_Results`: daily *count* of searches that returned no results (`bsearch_no_results_daily`, own schema version option, created on `init`). Free stores the number only, never the terms — see the WordPress.org note below. `Tracker` flags a zero-result page with an HMAC token (`get_token()`), so browsers cannot flag other terms; `record()` fires `bsearch_no_result_search` with the term for Pro.

### Query Engine

- **`Better_Search_Core_Query`** (`includes/class-better-search-core-query.php`) — Extends `WP_Query`; builds FULLTEXT SQL with configurable title/content weighting, boolean mode, seamless mode, and custom-table support. Outside the autoloaded namespace (global class, required directly).
- **`Better_Search_Query`** (`includes/class-better-search-query.php`) — Thin wrapper around `Better_Search_Core_Query` for template use.

### Frontend (`includes/frontend/`)

- **`Display`** — Renders search results HTML and highlights search terms on results pages and followed links (referer check is scheme-agnostic). `extract_highlight_terms()` keeps double-quoted phrases intact and skips `-excluded` terms; highlighting itself is done by `Helpers::highlight()`.
- **`Live_Search`** — AJAX live search (enqueues `better-search-live-search.js`).
- **`Template_Handler`** — Loads theme template overrides from `templates/`.
- **`Shortcodes`** — `[better_search]` shortcode.
- **`Styles_Handler`** / **`Language_Handler`** — CSS enqueue and i18n for JS.
- **`Media_Handler`** — Thumbnail resolution (same priority-chain strategy as other WebberZone plugins; subclass and override `get_option()` for custom options functions).
- **Widgets** — `Search_Box` and `Search_Heatmap` in `includes/frontend/widgets/`.
- **Block Patterns** — `includes/frontend/block-patterns/` (search-form, search-results, query-loop).

### Admin (`includes/admin/`)

- **`Settings`** — Settings page (`bsearch_options_page`); tabs for Features, General, Performance, Search, Redirects, Output and Heatmap. Uses the WebberZone Settings API framework in `includes/admin/settings/` (`Settings_API`, `Settings_Form`, `Settings_Sanitize`, `Metabox_API`, `Settings_Wizard_API`).
- **`Dashboard`** / **`Dashboard_Widgets`** — Search statistics dashboard page; tabs support custom CSS classes and hide attributes, extensible via the `bsearch_admin_dashboard_tabs` filter.
- **`Statistics`** / **`Statistics_Table`** — Search query log table.
- **`Tools_Page`** — Utility actions (reindex, reset stats, etc.).
- **`Settings_Wizard`** — Guided setup wizard.
- **`Upgrader`** — Handles DB/settings migrations on version bump.
- **`Admin_Banner`** — Promotional banner notices.
- **`Admin_Notices`** / **`Admin_Notices_API`** — Dismissible admin notices system.
- **`Network\Admin`** (`includes/admin/network/`) — Multisite network admin loader; registers a network-admin `Tools_Page` (free feature, instantiated as `Main::$network_admin` on multisite).

### Utilities (`includes/util/`)

- **`Cache`** — Caches query output per search term.
- **`Helpers`** — Shared helper functions.
- **`Hook_Registry`** — Static registry tracking all registered actions/filters.

### Heatmap

`includes/heatmap.php` has procedural functions rendering the search heatmap (popular-query list); also exposed as a widget and shortcode.

### Pro Components (`includes/pro/`) [PRO ONLY]

- **`Pro`** (`class-pro.php`) — Top-level pro orchestrator, instantiated as `Main::$pro`. Wires together all pro subsystems and registers additional hooks on `better_search_query_*` filters. Also handles minimum relevance threshold (`set_min_relevance`), LIKE fallback when FULLTEXT returns 0 results (`like_fallback_search`), slug search (`add_custom_clauses`), front/posts page exclusion (`exclude_special_pages` via `bsearch_exclude_post_ids` filter), and REST API search integration.

- **`Query_Modifier`** (`class-query-modifier.php`) — Extends the core query via filter hooks (`better_search_query_posts_fields`, `_join`, `_where_match`, `_groupby`, `_orderby_clauses`): custom table JOIN, cornerstone posts pinning (`the_posts` filter), max execution time hint, and additional `ORDER BY` clause control.

- **`Fuzzy_Search`** (`class-fuzzy-search.php`) — Creates MySQL stored functions (`wz_phrase_similarity_soundex`, `wz_phrase_similarity_levenshtein`, `wz_levenshtein`) for phonetic/similarity matching and exposes `get_fuzzy_score_sql()`, which `Query_Modifier` injects into the FULLTEXT `posts_fields` / `posts_where_match` clauses. Shows an admin notice if the fuzzy index is missing. Also exposes `get_did_you_mean_suggestion()`, the search-log-corpus lookup for "Did you mean" (first-letter + length-window prefilter, then `wz_levenshtein` — not `SOUNDEX()`, which rejects some single-edit typos it should catch).

- **`Spell_Dictionary`** (`class-spell-dictionary.php`) — Content-index corpus for "Did you mean": a `wp_bsearch_dictionary` table (word, frequency) built from published post titles + public taxonomy term names, rebuilt twicedaily via cron and on activation, kept additive-fresh via `save_post`. Same prefilter + `wz_levenshtein` lookup as `Fuzzy_Search`; used as the second-tier corpus when the search log has no match.

- **`Did_You_Mean`** (`class-did-you-mean.php`) — Owns the "Did you mean" flow on `better_search_query_the_posts` (priority 20, after `Pro::like_fallback_search`). Resolves each zero-result token through `Fuzzy_Search` → `Spell_Dictionary` → optional enchant, then sets `$query->did_you_mean` (Suggest mode) or re-queries with the corrected phrase (Auto-correct mode).

- **`Search_Redirects`** (`class-search-redirects.php`) — Redirects a matched search keyword to a post, page or URL. Hooks `template_redirect` (query resolved, nothing output yet); exact-match rules run before contains-match. `destination_post` wins over `destination_url` with no fallback if unresolved. Off-site redirects add only that host to `allowed_redirect_hosts`; disable via `add_filter( 'bsearch_allow_offsite_redirect', '__return_false' )` (recommended on Multisite). No JS tracker fires on redirect, so the hit is recorded via `Tracker::update_count()`. `?bsearch_no_redirect=1` bypasses redirection for testing. Pro upgrades `destination_post` to a Tom Select lookup (`bsearch_settings_redirects` filter).

- **`Multisite_Search`** (`class-multisite-search.php`) — Cross-site search across multiple blogs in a WordPress Multisite network. Uses `Custom_Tables\Posts_Search` to query across sites.

- **`Custom_Tables\Custom_Tables`** (`custom-tables/class-custom-tables.php`) — Manages a dedicated search index table separate from `wp_posts` for faster queries on large sites. Composed of:
  - `Table_Manager` — Creates/manages the custom DB table schema (defaults to InnoDB); `get_table_engine()` and `convert_to_innodb()` for engine management, with automatic FULLTEXT index recreation after conversion.
  - `Sync_Manager` — Keeps the custom table in sync with `wp_posts` (on save/delete hooks); scheduled reconciliation cron (twicedaily) auto-syncs published posts missing from the index.
  - `Custom_Tables_Admin` — Admin UI with reindex action, InnoDB conversion tool (shows current engine status with conversion form), enqueues `reindex.js` for AJAX reindexing progress.
  - `Posts_Search` — Executes search queries against the custom table.

- **`No_Result_Terms`** (`class-no-result-terms.php`) — Records *which* terms returned no results (`bsearch_no_results`, one row per term per day) by hooking `bsearch_no_result_search`, and adds the top-20 list under the free count on the dashboard, the day drill-down and the network dashboard (`bsearch_dashboard_no_result_details` / `bsearch_dashboard_no_result_count`).

- **`Admin`** (`class-admin.php`) — Pro admin additions. Dashboard chart drill-down: click a bar to view top searches for that day (`bsearch_get_day_searches` AJAX, enqueues `chart-interactions.js`). Owns the redirect destination post lookup (`bsearch_destination_post_search` AJAX, admin-only, nonce + `manage_options`). Reuses the Settings API's Tom Select assets via a separate localised object (`window.BSEARCHREDIRECTSTomSelectSettings`, `data-wp-prefix="BSEARCHREDIRECTS"`) instead of the shared one, so saved post IDs preload with titles.

- **`Network`** (`network/`) — Multisite network admin pages. `Dashboard` registers a network-admin dashboard page and reuses the base `Admin\Dashboard` internally. `Statistics` reuses `Statistics_Table` to display cross-network search stats under the network admin menu.

- **`CLI`** (`cli/`) — WP-CLI integration. `CLI_Manager` registers all subcommands under the `bsearch` top-level command. Subcommands: `search`, `cache`, `db`, `stats`, `settings`, `ecsi`, `status`, `stopwords`, `ai`, `ai cache`, `ai gaps`. All extend `Base_Command`. The `ecsi` command manages the custom index table (create/reindex/delete).

### Pro Settings

Pro settings are added to the existing `bsearch_settings` option; `Pro\Admin` registers additional fields into the shared settings page tabs. No separate options key.

## Key Patterns

- **Pro directory** — All pro-exclusive code lives in `includes/pro/`. `Main` has a `?Pro\Pro $pro` property set only when the pro license is active (Freemius gating).
- **Legacy globals** — Several core files are `require_once`'d rather than autoloaded; the global `$bsearch_settings` is set at load time and accessible everywhere, but prefer `bsearch_get_option()` over direct access.
- **FULLTEXT indexes** — `Db::create_fulltext_indexes()`, called on activation, adds FULLTEXT indexes to `wp_posts(post_title, post_content)`, handling both InnoDB and MyISAM.
- **Seamless mode** — When enabled, Better Search intercepts the native WordPress search query (via `pre_get_posts`) instead of requiring a separate template; controlled by the `seamless` setting.

## Free vs Pro Feature Comparison

| Feature | Free | Pro |
|---|---|---|
| FULLTEXT search | Yes | Yes |
| Fuzzy/phonetic matching | No | Yes (`Fuzzy_Search`) |
| Minimum relevance threshold | No | Yes (`Pro::set_min_relevance`) |
| LIKE fallback when FULLTEXT returns 0 results | No | Yes (`Pro::like_fallback_search`) |
| Search post slug | No | Yes (`Pro::add_custom_clauses`) |
| Cornerstone/pinned posts | No | Yes (`Query_Modifier`) |
| Custom DB index table | No | Yes (`Custom_Tables`) |
| Multisite cross-site search | No | Yes (`Multisite_Search`) |
| REST API search integration | No | Yes (`Pro` REST hooks) |
| Max SQL execution time hint | No | Yes (`Query_Modifier`) |
| Exclude front/posts page | No | Yes (`Pro::exclude_special_pages`) |
| Dashboard chart drill-down | No | Yes (`Pro\Admin` AJAX) |
| InnoDB conversion tool | No | Yes (`Table_Manager`) |
| Scheduled index reconciliation | No | Yes (`Sync_Manager` cron) |
| WP-CLI commands | No | Yes (`CLI_Manager`) |
| Network admin dashboard & stats | No | Yes (`Network\Dashboard`, `Network\Statistics`) |
| "Did you mean" spelling suggestions | No | Yes (`Did_You_Mean`, `Fuzzy_Search`, `Spell_Dictionary`) |
| Search redirects (keyword → page/URL) | No | Yes (`Search_Redirects`) |
| No-result searches | Daily count only (`No_Results`) | Terms, day drill-down, network totals (`No_Result_Terms`) |

**WordPress.org rule for free/Pro splits.** Free must never hold data or a capability that it caps or hides to sell Pro (guidelines 5 and 9: no artificial limits then upsell, no implying payment unlocks something included). Split by capability instead: free does a smaller thing completely, Pro adds code that free does not contain. Upgrade prompts stay inline on the plugin's own pages (guideline 11).

## Shared framework files: `@since` convention

The Settings API (`includes/admin/settings/*.php`) and Admin Banner (`includes/admin/class-admin-banner.php`) are copy-pasted, shared framework files whose canonical source is the `Settings_API` repo. To keep `@since` tags meaningful and stable across syncs:

- Each file carries **exactly one** `@since` tag, on its **class docblock**, set to the plugin version at which that class was **first introduced into this plugin** — per-file (wizard, metabox and banner classes were generally added later than the core Settings API classes).
- **Do not** add `@since` to methods, functions or properties in these files.
- When syncing/updating these files from another plugin or the canonical `Settings_API` repo, **do not overwrite the class-level `@since`** — it's plugin-specific. Re-apply the values below after any sync.

| File | `@since` |
|---|---|
| `includes/admin/settings/class-settings-api.php` | 4.0.0 |
| `includes/admin/settings/class-settings-form.php` | 4.0.0 |
| `includes/admin/settings/class-settings-sanitize.php` | 4.0.0 |
| `includes/admin/settings/class-settings-wizard-api.php` | 4.2.0 |
| `includes/admin/settings/class-metabox-api.php` | 4.0.0 |
| `includes/admin/class-admin-banner.php` | 4.2.2 |
