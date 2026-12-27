---
slug: better-search-settings-performance
title: "Better Search Settings: Performance"
products: [better-search]
sections: ["01-bs-getting-started"]
tags: [better-search, search, settings]
status: publish
order: 0
toc: true
featured_image: "https://webberzone.com/wp-content/uploads/2025/08/Better-Search-Performance-Settings.webp"
---

[toc]

The **Performance** tab in [Better Search](https://webberzone.com/plugins/better-search/) includes options designed to optimize how the search results are queried and displayed, especially for high-traffic or large sites. This section provides options for using custom database tables, caching, and fine-tuning query performance.

## Efficient Content Storage and Indexing (ECSI)

Efficient Content Storage and Indexing (ECSI) is a [Better Search Pro](https://webberzone.com/plugins/better-search/pro/) feature that creates a dedicated database table optimized for search queries. This enhances performance, particularly on sites with a large number of posts or high traffic.

To create the ECSI tables, visit the **Tools** page.

If your database does not support the required features, a compatibility message will be displayed here.

### Use Custom Tables *(Pro only)*

Use dedicated custom tables for search queries. This can significantly improve performance on large sites with many posts.

When both Pro plugins enable ECSI, choose their shared indexing configuration on either plugin’s Tools page. See [Efficient Content Storage and Indexing](https://webberzone.com/support/knowledgebase/efficient-content-storage-and-indexing/) before rebuilding the shared index.

## Optimization

### Enable cache

Caching helps improve search performance by storing results temporarily. When enabled, Better Search uses the WordPress Transients API to cache search results for faster retrieval. It is highly recommended to have this turned on if you have enabled [Fuzzy searches](https://webberzone.com/support/knowledgebase/fuzzy-matches/) or [Multisite Search](https://webberzone.com/support/knowledgebase/multisite-search/).

When recency weighting is active, Better Search caps result-cache lifetimes at one hour for half-lives below 7 days and one day for half-lives of 7 days or more. Saving the Search settings clears the cache so ranking changes take effect immediately.

### Time to cache

This setting allows you to specify the duration (in seconds) for caching search results. By default, it is set to 1 hour (`3600 seconds`). Adjust the time as needed based on your site’s traffic and content update frequency.

### Max Execution Time *(Pro only)*

Maximum time (in milliseconds) allowed for MySQL queries to execute. Setting to 0 disables this limit. Default is 3000 (3 seconds). If a query exceeds this time, Better Search will terminate it and display no results. Setting this value too low may prevent legitimate searches from completing.
