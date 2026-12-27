---
slug: better-search-woocommerce-search
title: "WooCommerce Search in Better Search Pro"
products: [better-search]
sections: ["02-bs-advanced"]
tags: [better-search, search, woocommerce]
status: publish
order: 0
toc: true
---

[toc]

WooCommerce Search is an optional product-only search form in [Better Search Pro](https://webberzone.com/plugins/better-search/pro/). It matches exact product and variation SKUs and uses the existing Better Search index for product names and attributes. Regular site search keeps its current settings and results.

## Set up WooCommerce Search

1. Activate WooCommerce and Better Search Pro.
2. Turn on **WooCommerce Search mode** under **Better Search → Settings → Search**. This setting appears only while WooCommerce is active.
3. Make sure **Shortcodes** is on in the [Feature Manager](https://webberzone.com/support/knowledgebase/better-search-feature-manager/). It is on by default.
4. Add <code>&#91;bsearch_woocommerce_search&#93;</code> to a page with a Shortcode block or the classic editor.
5. Open the page and search by product name, attribute or exact SKU.

![WooCommerce Search mode turned on in the Search tab of Better Search Pro.](https://webberzone.com/wp-content/uploads/2026/12/better-search-woocommerce-search-mode-setting.webp)

With **Live search** turned on, the form also shows live suggestions.

## &#91;bsearch_woocommerce_search&#93; (Pro only)

The shortcode renders a search box with the results below it. Results are paginated, and nothing is shown when **WooCommerce Search mode** is off. The shortcode is registered only while WooCommerce is active and **Shortcodes** is on.

| Attribute | Type | Description |
| --- | --- | --- |
| `limit` | Integer | Products per page. Default: `12`. Values are limited to `1` through `100`. |
| `placeholder` | String | Placeholder text in the search box. Default: `Search products`. |
| `label` | String | Screen reader label for the search box. Default: `Search products`. |

<pre><code>&#91;bsearch_woocommerce_search limit="8" placeholder="Search the shop"&#93;</code></pre>

## How products are matched

- An exact SKU match appears before text matches. A variation SKU opens the parent product with that variation's attributes selected. When WooCommerce finds an exact SKU, fuzzy matching is skipped for that query.
- Product names and attributes use the Better Search index, so searches follow your Search tab settings and the custom table index (ECSI) when it is active.
- Exact SKU matching uses WooCommerce's own SKU lookup and does not depend on ECSI.
- Products hidden from search in WooCommerce, password-protected products and unpublished products stay out of results. Out-of-stock products are removed when WooCommerce is set to hide them. A variation must pass WooCommerce’s visibility check to match by SKU.

Product search and live suggestion caches are cleared when a product, variation, stock level, product status or the WooCommerce stock visibility setting changes. You may also need to clear your site’s page cache.

## Troubleshooting

- If the form is missing, confirm that WooCommerce and Better Search Pro are active, **Shortcodes** is on and **WooCommerce Search mode** is checked.
- If a product is found by SKU but not by name or attribute and you use ECSI, check the index status and reindex product content from [Tools](https://webberzone.com/support/knowledgebase/better-search-tools/). If both Pro plugins use ECSI, review the selected shared configuration and its product attribute settings before rebuilding.
- If an exact SKU returns nothing, check that the product is published and visible in search. For a variation, confirm it is enabled and in stock when out-of-stock items are hidden.
- To undo the setup, remove the shortcode and turn off **WooCommerce Search mode**. Other search settings stay as they were.
