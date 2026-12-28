---
slug: better-search-tools
title: "Better Search Tools"
products: [better-search]
sections: ["01-bs-getting-started"]
tags: [better-search, tools]
status: publish
order: 0
toc: true
---

[toc]

The [Better Search](https://webberzone.com/plugins/better-search/) Tools page provides database diagnostics, cache controls, and maintenance utilities. Open **Better Search → Tools** to view it.

## Status

The Status section reports the installed and current database versions, whether the popular-search tables exist, their estimated row counts and sizes, and whether the required FULLTEXT indexes are installed. It does not change the database.

Better Search Pro also shows the custom search index and AI question-log tables when those modules are available. Use this information when troubleshooting search, indexing, or recorded-question problems.

## Reindex Custom Tables *(Pro only)*

Use this section to rebuild the ECSI index. When Contextual Related Posts Pro and Better Search Pro both enable ECSI on a site, this section and **Tools → Related Posts Tools → Custom Tables** show the same **Shared ECSI indexing configuration**. Review the configured fields and any mismatch warning, stop any running reindex, select a plugin, and save. Run a normal reindex afterwards; saving alone does not rewrite existing rows. Indexed custom-field text can affect matches in either plugin, and the field lists are not automatically combined.

On multisite, choose a configuration on each site's Tools page. Network Admin provides guidance, and a network reindex uses each site's selection. For default behavior and upgrade guidance, see [Efficient Content Storage and Indexing](https://webberzone.com/support/knowledgebase/efficient-content-storage-and-indexing/).

## Custom table maintenance *(Pro only)*

These tools appear when **Custom index tables (ECSI)** is on in the [Feature Manager](https://webberzone.com/support/knowledgebase/better-search-feature-manager/). Back up the database before changing the tables.

- **Clean Up Orphaned Records** is a button under **Reindex Custom Tables**. It removes index rows for posts that no longer exist.
- **Recency Ranking Backfill** fills in the publish dates that older index rows lack. Click **Run Backfill** once after upgrading an existing index. Recency boost stays off for custom table searches until the backfill finishes. On multisite, only a network administrator can run it. See [Recency ranking backfill](https://webberzone.com/support/knowledgebase/efficient-content-storage-and-indexing/#recency-ranking-backfill).
- **Recreate Custom Table FULLTEXT Indexes** drops and recreates the indexes on the custom tables. Use it if you suspect the indexes are corrupted or performing poorly. The page also shows the SQL to run manually if the button fails.
- **Convert Custom Table to InnoDB** shows the storage engine of the custom table. If it is not InnoDB, click **Convert to InnoDB & Regenerate Indexes**. This can take some time on large tables.

## Rebuild spelling dictionary *(Pro only)*

This tool appears when **"Did you mean" suggestions** is on in the [Feature Manager](https://webberzone.com/support/knowledgebase/better-search-feature-manager/). The spelling dictionary powers [“Did you mean” suggestions](https://webberzone.com/support/knowledgebase/did-you-mean-spelling-suggestions/) and typo correction in fuzzy search. It is built from your published post titles and public taxonomy terms, and rebuilt automatically twice a day. Click **Rebuild dictionary** to rebuild it now, or to create its table if it is missing.

## Clear cache

Click **Clear cache** to remove cached Better Search results. Saving the settings page also clears this cache.

## Recreate FULLTEXT index

Use **Recreate Index** when the Status section reports missing FULLTEXT indexes or search relevance appears incorrect. Large sites may take time to rebuild the indexes. The page also displays SQL statements you can run through a database administration tool if the button fails.

Back up the database before running schema changes manually.

## Create and recreate tables

**Create tables** creates the overall and daily popular-search tables when they are missing.

**Recreate Tables** rebuilds either table. Better Search renames the existing table as a backup before creating the replacement. Recreating a table is a database maintenance operation; back up the database first.

## Reset database

The reset controls delete the recorded popular-search data from the selected table while leaving the table structure intact. Use them when you want to restart overall or daily search statistics.

## Backup tables

When backup tables exist, you can restore the overall or daily popular-search table. After verifying the restored data, you can delete the backup tables from the same section.

## Export and import settings

The **Tools** page does not currently have controls to export or import settings.

In Better Search Pro, you can use `wp bsearch settings export` and `wp bsearch settings import <file>` with [WP-CLI](https://webberzone.com/support/knowledgebase/better-search-wp-cli/). On multisite, the **Copy Settings** tool in Network Admin copies settings between sites in the same network.
