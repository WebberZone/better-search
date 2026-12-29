---
slug: installing-better-search
title: "Installing Better Search"
products: [better-search]
sections: ["01-bs-getting-started"]
tags: [better-search, installation]
status: publish
order: 0
featured_image: "https://webberzone.com/wp-content/uploads/2015/12/better-search-install-1.png"
---

[Better Search](https://wordpress.org/plugins/better-search/) core plugin is hosted on WordPress.org. This makes installing it on your site just like any other plugin.

## WordPress install (The easy way)

1. Navigate to “Plugins” within your WordPress Admin Area
2. Click “Add new” and in the search box enter “Better Search”
3. Find the plugin in the list (usually the first result) and click “Install Now”
4. Activate or Network activate the Plugin in WP-Admin under the Plugins screen

![Installing Better Search](https://webberzone.com/wp-content/uploads/2015/12/better-search-install-1.png)

## Manual install

1. Download the plugin
2. Extract the contents of better-search.zip to wp-content/plugins/ folder. You should get a folder called better-search.
3. Activate or Network activate the Plugin in WP-Admin under the Plugins screen

## Installing via WP CLI

If you’re using [WP CLI](http://wp-cli.org/), you can install and activate this plugin by running:

`wp plugin install better-search --activate`

This plugin can also be network activated using:

`wp plugin install better-search --activate-network`


## Configure Better Search

Open the Setup Wizard when prompted after activation, or click **Start Settings Wizard** on the Better Search settings page to return later.

1. In **Choose How Search Works**, keep seamless integration enabled to use your theme's search results layout. With a classic theme, turn it off to use Better Search's dedicated results layout. Block themes always use their native search template.
2. In **Choose Searchable Content**, select the post types to search. Password-protected posts are excluded by default. Better Search Pro also offers the dedicated WooCommerce product search option here when WooCommerce is active.
3. In Better Search Pro, choose whether to use the optional ECSI custom index. If you choose it, you can start indexing on the following step or index later from **Better Search → Tools**.
4. Finish setup and enter a word from your published content in the **Try Your Search** form to try your chosen workflow.

You can skip the wizard and use Better Search's settings at any time. The wizard changes only the settings it presents. Advanced search, relevance, performance, and feature options remain in **Better Search → Settings**.
