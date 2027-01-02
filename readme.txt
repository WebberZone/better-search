=== Better Search - Relevant search results for WordPress ===
Contributors: webberzone, Ajay
Tags: search, Better Search, related search, relevant search, relevance
Donate link: https://wzn.io/donate-wz
Stable tag: 4.7.3
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
License: GPLv2 or later

Better Search replaces the default WordPress search with a better search engine that gives contextual results sorted by relevance.

== Description ==

Supercharge your WordPress site search with __[Better Search](https://webberzone.com/plugins/better-search/)__ – a powerful replacement for the default WordPress search engine that delivers more relevant results and a richer search experience.

Better Search gives you complete control over your site’s search results. Fine-tune relevance, search across different fields and post types, track popular queries, and customise the output — all without writing a single line of code.

Make your search more intuitive and engaging with a search heatmap of popular queries, display results as users type with AJAX Live Search, and tailor the look to your theme with custom templates and styles.

Built with performance in mind, Better Search includes its own caching system and works smoothly with popular caching plugins like WP Super Cache and W3 Total Cache. It also features a profanity filter and is translation-ready for global use.

## Awesome features in Better Search:

* __Automatic__: Just activate the plugin and enjoy better search results right away
* __Seamless integration__: No need to edit any code or create custom search templates
* __Relevance__: Sort the results by relevance or date, and assign different weights to title and content
* __Control the results__: Search within title, content, excerpt, meta fields, authors, tags and other taxonomies and comments
* __Popular searches__: Show a heatmap of the most popular searches on your site, either as a widget or a shortcode
* __AJAX Live Search__: Show search results as you type in any search form on your site
* __Customisation__: Use your own template file and CSS styles for the ultimate look and feel
* __Supports cache plugins__: Works seamlessly with caching plugins like WP-Super-Cache and W3 Total Cache
* __Profanity filter__: Filter out any words that you don't want to appear in search queries
* __Translation ready__: Use the plugin in any language

If you want to improve your site search, download Better Search today and experience the difference for yourself.

## Features in Better Search Pro

[__Better Search Pro__](https://webberzone.com/plugins/better-search/pro/) gives you even more control and performance:

* 🗄️ [Efficient Content Storage and Indexing](https://webberzone.com/support/knowledgebase/efficient-content-storage-and-indexing/)
* 🔍 [Multisite Search](https://webberzone.com/support/knowledgebase/multisite-search/)
* ✨ [Fuzzy Matches](https://webberzone.com/support/knowledgebase/fuzzy-matches/)
* 🎯 [Relevance Threshold](https://webberzone.com/support/knowledgebase/better-search-settings-search/#minimum-relevance-percentage-pro-only)
* 🔗 [Search Post Slugs](https://webberzone.com/support/knowledgebase/better-search-settings-search/#search-post-slug-pro-only)
* ⚙️ [REST API Integration](https://webberzone.com/support/knowledgebase/better-search-rest-api/)
* 🔄 [LIKE Fallback Search](https://webberzone.com/support/knowledgebase/better-search-settings-search/#enable-like-fallback-pro-only)
* ⚖️ [Advanced Relevance Weighting](https://webberzone.com/support/knowledgebase/better-search-settings-search/#post-excerpt-pro-only)

## MySQL FULLTEXT indices

Better Search adds the following MySQL FULLTEXT indices to the `wp_posts` table:

* `post_content`
* `post_title`
* `(post_title, post_content)`

On multisite, these are added to each blog upon activation. These indices power the relevance-based search and are required for full functionality.

## Contribute

Better Search is also available on [Github](https://github.com/WebberZone/better-search). If you've got some cool feature you'd like to implement into the plugin or a bug you've been able to fix, consider forking the project and sending me a pull request.

## Plugins by WebberZone

Better Search is one of the many plugins developed by WebberZone. Check out our other plugins:

* [Contextual Related Posts](https://wordpress.org/plugins/contextual-related-posts/) - Display related posts on your WordPress blog and feed
* [WebberZone Link Warnings](https://wordpress.org/plugins/webberzone-link-warnings/) - Add accessible warnings for external links and target="_blank" links
* [Top 10](https://wordpress.org/plugins/top-10/) - Track daily and total visits to your blog posts and display the popular and trending posts
* [Knowledge Base](https://wordpress.org/plugins/knowledgebase/) - Create a knowledge base or FAQ section on your WordPress site
* [WebberZone Snippetz](https://wordpress.org/plugins/add-to-all/) - The ultimate snippet manager for WordPress to create and manage custom HTML, CSS or JS code snippets
* [Auto-Close](https://wordpress.org/plugins/autoclose/) - Automatically close comments, pingbacks and trackbacks and manage revisions on your WordPress site

= Multilingual sites =

Better Search supports WPML and Polylang and detects TranslatePress's current language when caching search results. Caches are separated by language so results from one language are not reused in another.

TranslatePress translates the displayed results with the rest of the page; it does not create a separate search index of translated text. Better Search Pro's core WordPress REST search responses and live-search suggestions are translated using the active TranslatePress language.

Search-term highlighting can prevent TranslatePress from translating a complete title because it splits the text with markup. Disable search-term highlighting if translated titles remain in the default language.

== Screenshots ==

1. Better Search Dashboard
2. Better Search Popular Searches table in Admin
3. Better Search widget

== Installation ==

= WordPress install =
1. Navigate to Plugins within your WordPress Admin Area.

2. Click "Add new" and enter "Better Search" in the search box.

3. Find the plugin in the list (usually the first result) and click "Install Now".

= Manual install =
1. Download the plugin

2. Extract the contents of better-search.zip to wp-content/plugins/ folder. You should get a folder called better-search.

3. Activate the Plugin in WP-Admin.

4. Goto **Settings > Better Search** to configure

== Frequently Asked Questions ==

If your question has not been covered here, please create a new post in the [WordPress.org support forum](https://wordpress.org/support/plugin/better-search). I monitor the forums regularly. If you want more advanced _paid_ support, please see [details here](https://webberzone.com/support/).

= Will this work with any WordPress theme? =  
Yes! It replaces the default WordPress search and integrates with most themes out of the box.

= Does it support WooCommerce or custom post types? =  
Yes, you can enable searching in any public post type from the settings.

= How does it affect performance? =  
Better Search uses MySQL FULLTEXT indexes and includes internal caching. It also works well with external caching plugins.

= Can I customise the search results template? =  
Yes, you can override the results template by copying the file to your theme directory. More info in the [documentation](https://webberzone.com/support/knowledgebase/better-search-templates/).

= What is the Profanity Filter? =  
It filters out selected keywords from being searched. Handy for family-safe sites.

Better Search includes a very cool profanity filter using the script from [Banbuilder](https://github.com/snipe/banbuilder). You can customize which list of words you want to filter out from the Better Search settings page. Find the setting called "Filter these words:". The plugin will automatically strip out partial and complete references to these words. You can turn the filter off by emptying the list.

= How can I report security bugs? =

You can report security bugs through the Patchstack Vulnerability Disclosure Program. The Patchstack team help validate, triage and handle any security vulnerabilities. [Report a security vulnerability.](https://patchstack.com/database/vdp/better-search)

== Changelog ==

= 4.7.3 =

**Fixed**

* Bulk deletion on the Popular Searches page no longer repeats after pagination or page refresh.

= 4.7.2 =

Release date: 1 January 2027

**Changed**

* Simplified the setup wizard to focus on the results layout and searchable content.
* Moved feature toggles and result weighting out of the setup wizard; use Settings instead.
* The setup wizard now ends with a search box for testing results.
* Live search keeps current suggestions visible while loading, and shows repeated searches instantly.
* [Pro] Made custom index tables a separate, optional setup wizard step.

**Fixed**

* Searches with unbalanced brackets or stray symbols such as `+` or `@` caused a database error.
* Settings export and import were missing from the Better Search Tools page.
* Links to a specific settings tab did not open that tab.
* Pressing Enter in the setup wizard went back to the previous step.
* Some settings screen text could not be translated.
* Screen readers did not announce the live search input as a combobox.
* Some settings and editor fields lacked labels for screen readers.
* Live search showed an empty dropdown instead of saying no suggestions were found.
* Live search suggestions could reopen after you had closed them.
* Live search suggestions stayed open after tabbing past the search form.
* Excluding a quoted phrase, such as `-"foo bar"`, also searched for its last word.
* Searches with exclusions and stray punctuation returned no results.
* Fixed a database error when calculating relevance for unsorted searches.
* Live search could keep suggesting posts after they were made private or password protected.

= 4.7.1 =

Release date: 28 December 2026

**Added**

* [Pro] Shared ECSI indexing configuration on both Tools pages when the Pro plugins use the index.

**Changed**

* "Exclude bots from search tracking" now also skips junk queries from scanner bots.
* [Pro] Bot protection in Ask AI stops these junk queries before they reach your AI provider.

**Fixed**

* Deactivating or uninstalling the plugin keeps the FULLTEXT indexes used by Contextual Related Posts.
* Date-sorted search results retain their relevance percentages.

= 4.7.0 =

Release date: 13 December 2026
Release post: https://webberzone.com/announcements/better-search-v4-7/

**Added**

* Opt-in sharing of tracked on-site searches with WordPress AI Content Gap Suggestions. Pro prefers searches with no results.
* Optional plain text Search hint below Better Search shortcode and widget forms.
* A Feature Manager switch for the WordPress AI integration and the Pro Content gaps report.
* [Pro] A unified Content gaps report for no-result searches and unanswered Ask AI questions, with article idea generation. Open it from the dashboard to keep the selected date range.
* [Pro] Optional WooCommerce product search form for finding products by name, attribute, or SKU.
* [Pro] Exact SKU matches appear first in search results and live suggestions, with variations preselected.

**Changed**

* The dashboard groups popular searches and searches with no results under the selected period.

**Fixed**

* Switching settings tabs could leave the top of the new tab out of view.

= Earlier versions =

For the changelog of earlier versions, please refer to the [releases page on GitHub](https://github.com/WebberZone/better-search/releases).

== Upgrade Notice ==

= 4.7.3 =
Fixes repeated deletion of Popular Searches when moving between pages or refreshing the admin screen.

= 4.7.2 =
Fixes database errors in search and relevance scoring, improves live suggestions and excluded terms, restores settings export and import, and simplifies the setup wizard.
