---
slug: better-search-settings-output
title: "Better Search Settings: Output"
products: [better-search]
sections: ["01-bs-getting-started"]
tags: [better-search, search, settings]
status: publish
order: 0
toc: true
featured_image: "https://webberzone.com/wp-content/uploads/2024/11/Better-Search-Output-Settings.webp"
---

[toc]

The **Output** tab of the [Better Search](https://webberzone.com/plugins/better-search/) settings page lets you fine-tune how search results are displayed and styled.

## Display options

These settings customize the output of the search results page. Highlighting and the search hint work with Seamless mode on or off. The other display options apply only when Seamless mode is off.

### Highlight search terms

If enabled, search terms are wrapped with the class `bsearch_highlight` on the search results page.

### Highlight followed links

If enabled, highlights search terms on posts/pages when visited from the search results page.

### Display thumbnail

Show post thumbnails in search results.

### Display relevance

Show the relevance score for each result.

### Display post type

Show the post type for each result.

### Display author

Show the author for each result.

### Display date

Show the date for each result.

### Display taxonomies

Show taxonomies for each result.

### Search hint

Enter plain text to show below the `[[bsearch_form]]` search box and the Search Box widget. For example, try "Search by title, name, or topic." The field is blank by default. Better Search removes HTML when you save.

Better Search links the hint to the search box with `aria-describedby` and puts it in a paragraph with the class `bsearch-search-hint`. To hide it on one form, add `show_search_hint="0"` to the [shortcode](https://webberzone.com/support/knowledgebase/better-search-shortcodes/). If you call `get_bsearch_form()` directly, set `show_search_hint` to `true` to display the hint.

## Styles options

These settings only apply when Seamless mode is off.

### Length of excerpt (in words)

Set the length of post excerpts shown in search results.

### Include inbuilt styles

Uncheck this to disable this plugin from adding the inbuilt styles. You will need to add your own CSS styles if you disable this option

### Custom CSS

You can add your own CSS here to style the output. Do not include `style` tags. The plugin will not fix your CSS code, so please ensure you include accurate code only.
