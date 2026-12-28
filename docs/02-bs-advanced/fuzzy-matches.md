---
slug: fuzzy-matches
title: "Fuzzy Searches in Better Search Pro"
products: [better-search]
sections: ["02-bs-advanced"]
tags: [better-search, search]
status: publish
order: 0
toc: true
---

[toc]

## What is Fuzzy Search?

Fuzzy search helps users find results even if their query contains typos, misspellings, or partial matches. By loosening the search criteria, fuzzy search improves accuracy and user satisfaction, especially for sites with a diverse audience or complex search terms.

## Why Use Fuzzy Search?

- **Handles errors**: Captures results for common misspellings or typos.
- **Improves flexibility**: Matches variations of terms (e.g., `color` and `colour`).
- **Boosts engagement**: Users find what they need even with imperfect queries.

This is ideal for e-commerce sites, educational resources, or content-heavy platforms where users might not always type exact keywords.

## How to Enable Fuzzy Search

[Better Search Pro](https://webberzone.com/plugins/better-search/pro/) includes a setting to enable and customize fuzzy search levels:

1. Go to **Better Search → Settings** in the WordPress admin.
2. Under the **Search** tab, locate the setting **Fuzzy search level**.
3. Select the desired level of weightage that fuzzy matches add to the Better Search algorithm:
    - **Off**: Disables fuzzy search.
    - **Low**: Slightly relaxed matching criteria.
    - **Medium**: Moderately relaxed criteria for broader matches.
    - **High**: Most flexible, fuzzy searches are given the highest weightage.
4. If this is the first time that you’ve enabled this feature, then hit the button **‘Create fuzzy search indexes’** to add the necessary functions to your WordPress database. Without these, the fuzzy searching will fail!
5. Save your changes.

## Important Considerations

- **Searches titles only**: To maintain speed and performance, the fuzzy search only checks the words against the post title.
- **Resource-intensive in some cases**: Scoring every post for similarity is computationally intensive, especially at higher levels. Better Search avoids this for most searches (see [How fuzzy search stays fast](#how-fuzzy-search-stays-fast)), but searches it cannot shortcut still run the full scoring.
- **Enable caching**: To mitigate load, ensure caching is enabled on your server, via a WordPress plugin, or through Better Search’s built-in options.
- **Note on Boolean Operators**: Fuzzy search is automatically disabled when your query contains Boolean operators (`+`, `-`, `~`, `>`, `<`, or `*`) and BOOLEAN mode is turned on. These operators express explicit search intent: for example, `+wordpress +plugin` requires both terms. Enabling fuzzy/phonetic matching would undermine that specificity, so fuzzy search doesn’t apply to such queries.

## How Fuzzy Search Stays Fast

Scoring every post for similarity is slow, so Better Search Pro only does it when it has to. Each search takes one of three paths:

- **Correctly spelled words**: When every word in the query is already a word in at least one post title, fuzzy scoring is skipped and the search runs as a normal indexed search. These searches are several times faster, and loosely similar posts are no longer mixed into the results.
- **Misspelled words**: Each word not found in any title is paired with its closest word in the [spelling dictionary](https://webberzone.com/support/knowledgebase/did-you-mean-spelling-suggestions/), within one edit for words of up to eight characters and two edits for longer ones. The search matches both the typed word and the correction, and ranks the typed word first. For example, `wordpres` also finds posts containing `wordpress`.
- **Everything else**: If a misspelled word has no close dictionary match, or the spelling dictionary has not been built, Better Search falls back to scoring every post. These searches are the slowest, so keep caching enabled.

The spelling dictionary is built when **"Did you mean" suggestions** is turned on in the [Feature Manager](https://webberzone.com/support/knowledgebase/better-search-feature-manager/). Without it, misspelled words use the slower fallback.

Developers can turn either shortcut off to restore the previous behavior:

```php
// Always score every post, even when all words are spelled correctly.
add_filter( 'bsearch_fuzzy_skip_known_words', '__return_false' );

// Do not correct misspelled words from the spelling dictionary.
add_filter( 'bsearch_fuzzy_expand_typos', '__return_false' );
```

## Fuzzy Match Threshold (Custom Tables)

> **Removed in v4.5.0.** Custom table searches no longer apply a fuzzy similarity threshold, and the `better_search_custom_tables_fuzzy_where_threshold` filter no longer exists. See [How Fuzzy Search Stays Fast](#how-fuzzy-search-stays-fast) for how misspelled words are matched. Multisite searches do not fall back to scoring every post: with FULLTEXT searching on, a misspelled word gets fuzzy matches only when the spelling dictionary has a correction for it.
