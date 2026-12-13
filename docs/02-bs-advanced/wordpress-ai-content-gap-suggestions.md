---
slug: wordpress-ai-content-gap-suggestions
title: "Use Better Search data for WordPress AI Content Gap Suggestions"
products: [better-search]
sections: ["02-bs-advanced"]
tags: [ai, better-search, search]
status: publish
order: 0
---

[Better Search](https://webberzone.com/plugins/better-search/) 4.7.0 can provide on-site search statistics to the WordPress AI plugin's Content Gap Suggestions experiment. The integration is available in Free and Pro and is off by default.

## Enable the integration

1. Activate WordPress AI 1.6.0 or later and connect a provider that supports text generation under **Settings → Connectors**.
2. In WordPress AI's experiment settings, enable **Content Gap Suggestions**.
3. Under **Better Search → Settings → Features**, leave **Content gaps** enabled. It is on by default.
4. Under **General**, turn on **Enable search tracking** and **Share search statistics with WordPress AI**, then save your changes.
5. Open the main WordPress dashboard and click **Generate suggestions** in **Content Opportunities**.

![Enable search tracking and Share search statistics with WordPress AI turned on in Better Search settings.](https://webberzone.com/wp-content/uploads/2026/12/better-search-wordpress-ai-sharing-setting.webp)

WordPress AI 1.6.0 may still describe the experiment as Jetpack-only. The widget can use Better Search as its stats provider.

## Which searches inform suggestions

| Edition | Data from Better Search |
| --- | --- |
| Free | The terms people searched for on your site and how often they searched for them. The Free no-result report stores counts only, so these terms can include searches that returned results. |
| Pro | The terms that returned no results, with their counts. If the requested period has no recorded no-result terms, Pro uses the regular on-site search log. |

When Content gaps, sharing, and search tracking are enabled, WordPress AI prefers Better Search over Jetpack Stats. Jetpack Stats can take over when connected if you turn off any of these settings. Better Search works with search data already recorded for the requested period, so a site that recently enabled tracking may need time to accumulate data.

The experiment in WordPress AI 1.6.0 requests up to 50 terms from the last 30 days. WordPress AI filters the terms before generation, including excluding terms seen once and terms that look like personal information. When you click **Generate suggestions**, it can send up to 20 of the remaining terms and their counts to the configured AI provider. Review the provider's data handling policies before enabling sharing.

## Better Search Pro's Content gaps report

**Better Search → Content gaps** is a separate Pro report. It lists no-result searches and unanswered Ask AI questions under one date filter. Its **Generate** button uses recurring no-result searches and the AI provider configured for Better Search Pro. The **Content gaps** switch under **Features** controls both integrations. The **Share search statistics with WordPress AI** checkbox opts in to the WordPress AI widget. [AI Answers in Better Search Pro](https://webberzone.com/support/knowledgebase/better-search-ai-answers/)
