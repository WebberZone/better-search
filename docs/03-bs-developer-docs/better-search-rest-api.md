---
slug: better-search-rest-api
title: "Better Search REST API integration for search results"
products: [better-search]
sections: ["03-bs-developer-docs"]
tags: [better-search, wp-rest-api]
status: publish
order: 0
---

[Better Search Pro](https://webberzone.com/plugins/better-search/pro/) enhances the <a href="https://developer.wordpress.org/rest-api/reference/search-results/" target="_blank" rel="noreferrer noopener">WordPress REST API search results</a> to show posts ordered by relevance. When you enable this feature, a REST API search is performed, and Better Search Pro applies the default search configuration, just as it does for standard WordPress search requests.

WordPress core utilizes the REST API in various scenarios, including the ‘Add Link’ modal when searching for content. If you’ve customized Better Search settings to use specific configurations for admin searches, those settings will be applied in these cases as well. Depending on your search setup, this may result in unexpected behavior.

## Enable REST API support

You can enable this by navigating to **Better Search > Settings** and turning on **REST API search integration** on the [Features tab](https://webberzone.com/support/knowledgebase/better-search-feature-manager/), then saving the settings. Before v4.5.0 this was the **Enable REST API** setting on the General tab. Alternatively, you can pass `better_search_query` as the parameter to enable relevance searching.

## Supported routes

Better Search works on two kinds of REST API routes:

- **Search endpoint:** `/wp-json/wp/v2/search?search=tiger&better_search_query=true`
- **Post type routes:** the collection route of any post type shown in the REST API, such as `/wp-json/wp/v2/posts?search=tiger&better_search_query=true`. These routes use Better Search only when the `search` parameter is set.

## REST API parameters

| **Parameter** | **Description** |
| --- | --- |
| `better_search_query` | Enables Better Search for the REST API query when set to `true`. |
| `search_excerpt` | Includes post excerpts in the search query. |
| `search_taxonomies` | Searches within taxonomy terms (e.g., categories or tags). |
| `search_meta` | Searches within custom post meta fields. |
| `search_authors` | Enables searching by author names. |
| `search_comments` | Includes post comments in the search query. |
| `search_slug` | Enables searching within the post slug. |
| `exclude_protected_posts` | Excludes password-protected posts from the search results. |
| `exclude_post_ids` | A list of post IDs to exclude from the search results. |
| `exclude_categories` | A list of `term_taxonomy_id` values. Posts in those terms are excluded. These IDs can differ from the category IDs shown in the admin. |
| `include_cat_ids` | A list of `term_taxonomy_id` values. Only posts in those terms are returned. Added in 4.5.0. |
| `weight_title` | Sets the weight for matching keywords in post titles. |
| `weight_content` | Sets the weight for matching keywords in post content. |
| `weight_slug` | Score added when the post slug matches. Requires `search_slug`. Added in 4.5.0. |
| `weight_meta` | Score added when a meta value matches. Requires `search_meta`. Added in 4.5.0. |
| `weight_authors` | Score added when the author name matches. Requires `search_authors`. Added in 4.5.0. |
| `weight_comments` | Score added when a comment matches. Requires `search_comments`. Added in 4.5.0. |
| `weight_recency` | Recency boost percentage, from 0 to 200. Added in 4.5.0. |
| `recency_halflife` | Recency half-life in days. Added in 4.5.0. |
| `min_relevance` | Filters results to only include those with a relevance score equal to or greater than this value. |

The post type routes also accept these two parameters. The search endpoint ignores them.

| **Parameter** | **Description** |
| --- | --- |
| `use_fulltext` | Turns MySQL FULLTEXT searching on or off for the request. |
| `boolean_mode` | Turns BOOLEAN mode on or off for the request. |

All parameters are optional. If not provided, Better Search will use its default configuration. You can use these parameters to fine-tune search behavior for specific REST API requests.

## See also

- [Better Search Abilities API](https://webberzone.com/support/knowledgebase/better-search-abilities-api/): a separate endpoint under `wp-abilities/v1` that exposes Better Search to AI assistants. It does not change the WordPress search endpoint described on this page.
