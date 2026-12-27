---
slug: better-search-troubleshooting
title: "Troubleshooting Better Search results"
products: [better-search]
sections: ["02-bs-advanced"]
tags: [better-search, search]
status: publish
order: 0
toc: true
---

[toc]

Use these checks when [Better Search](https://webberzone.com/plugins/better-search/) misses a page, or returns results you did not expect. Settings named here are under **Better Search → Settings**, mostly on the [Search tab](https://webberzone.com/support/knowledgebase/better-search-settings-search/).

## A page is missing from the results

Work through these in order:

1. **Post types to include:** the page’s post type must be selected. The default is posts and pages.
2. **Exclusions:** look for the post ID in **Exclude post IDs**, and its category in **Exclude Categories** (**Exclude Terms** in Pro). If **Only include Categories** is filled in, the post must be in one of them.
3. **Password protection:** **Exclude password protected posts** is on by default.
4. **Filtered words:** words in **Filter these words** are removed from the search query. The default list includes some anatomical words, so review it if your site covers health topics.
5. **Where the word appears:** Better Search searches titles, content and excerpts by default. Turn on **Search Taxonomies**, **Search Meta**, **Search Authors** or **Search Comments** if the word is only there.
6. **Cache:** results are cached for an hour by default. Clear the cache from **Better Search → Tools**.
7. **Indexes:** the Status section on the [Tools page](https://webberzone.com/support/knowledgebase/better-search-tools/) shows whether the FULLTEXT indexes are installed. Use **Recreate Index** if any are missing.

In Pro, also check that **Minimum relevance percentage** is 0. If you use ECSI, run a reindex from the Tools page.

## Short words match inside longer words

A search where every word has three characters or fewer uses partial matching instead of FULLTEXT. In Pro, a higher **Minimum characters** value raises that limit. So a search for `ace` also finds `space`. This is how Better Search handles words that are too short for FULLTEXT.

If a search mixes short and longer words, it uses FULLTEXT. MySQL then skips words below its minimum length, which is three characters for InnoDB and four for MyISAM by default. It also skips some common words.

## A word does not match its plural or other forms

FULLTEXT matches whole words in titles and content. A search for `fracture` does not treat `fractures` as the same word. To match both, turn on **Activate BOOLEAN mode** and add an asterisk:

```text
fracture*
```

The asterisk works only at the end of a word. You cannot use it to match the end of a longer word, such as finding `research` with `*search`.

Pro also has [fuzzy search](https://webberzone.com/support/knowledgebase/fuzzy-matches/) for misspellings, and [“Did you mean” suggestions](https://webberzone.com/support/knowledgebase/did-you-mean-spelling-suggestions/). **Enable LIKE fallback** runs a partial match when FULLTEXT finds nothing, but not with custom tables.

## Highlighting marks part of a word

Highlighting is separate from searching. By default, searching for `search` also highlights those letters inside `research`. To highlight only standalone words, add this filter with a snippets plugin or your child theme:

```php
add_filter( 'bsearch_highlight_use_boundaries', '__return_true' );
```

This is off by default because languages such as Chinese and Japanese do not put spaces between words.

## Phrases and required words

Put a phrase in double quotes to search for those words together. Better Search switches to BOOLEAN mode for that search.

```text
"plant based diet"
```

With BOOLEAN mode off, a search for several words can return posts that contain only one of them. To require words, turn BOOLEAN mode on and put `+` before each one:

```text
+iron +absorption
```

## Excluding words

Put a minus sign directly before a word to remove posts that contain it. This works with BOOLEAN mode on or off.

```text
diet -vegan
```

Exclusions match partial text. `-wife` also removes posts that contain `midwife`.

## Check the query

If a result still looks wrong, [debug the search with Query Monitor](https://webberzone.com/support/knowledgebase/debugging-with-query-monitor/) to see the query Better Search runs.
