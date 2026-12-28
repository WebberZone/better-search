---
slug: better-search-ai-answers-developer-reference
title: "AI Answers Developer Reference"
products: [better-search]
sections: ["03-bs-developer-docs"]
tags: [ai, better-search, developer, pro]
status: publish
order: 0
toc: true
---

[toc]

[Better Search Pro](https://webberzone.com/plugins/better-search/pro/) 4.5.0 exposes AI answers through `POST /wp-json/bsearch/v1/ask` and the `better-search/ask` WordPress ability. Both use the same retrieval, limits, cache, and answer validation. The module must be enabled and a compatible WordPress AI Client provider configured.

## REST request

Send a JSON body with `question`, a plain-language question of 3 to 300 characters. The frontend may also send its signed `context` token and a `post_types` array limited to the site's configured searchable types. The browser endpoint checks the request origin and client before handling it; it is intended for the site's visitor interface.

The response contains `answered`, `answer`, `sources`, `sources_title`, `related`, `related_title`, `cached`, `message`, `search_url`, and `reason`. An unanswered response has `answered: false` and a fallback or unavailable message. Source and related entries contain an ID, title, and URL. `reason` can be `daily_cap`, `provider_error`, `provider_paused`, `provider_unavailable`, `provider_busy`, or `invalid_response`. `provider_busy` means another request for the same uncached question was still waiting on the provider; concurrent identical questions share one provider call instead of paying twice. Clients should display linked sources and preserve ordinary search as a fallback.

From 4.7.1, a question that matches a known vulnerability scanner payload returns a `bsearch_ai_blocked_question` error with HTTP status 400, before any provider request. The same applies to the ability described below. Change the patterns with the `bsearch_attack_string_patterns` filter.

## WordPress ability

`better-search/ask` accepts an object with a required `question` string and returns the same answer structure. It requires a logged-in user with the `read` capability. It does not accept the browser context token or post-type override. Use it through the WordPress Abilities API when an authenticated integration needs a grounded answer.

## Extension hooks

The module provides these filters:

| Filter | Purpose |
| --- | --- |
| [`bsearch_ai_retriever`](https://webberzone.dev/better-search/hooks/bsearch_ai_retriever/) | Replace the retrieval implementation with an object implementing the AI retriever interface. |
| [`bsearch_ai_retrieved_articles`](https://webberzone.dev/better-search/hooks/bsearch_ai_retrieved_articles/) | Adjust retrieved article selection; article IDs are revalidated before sending context. |
| [`bsearch_ai_system_instruction`](https://webberzone.dev/better-search/hooks/bsearch_ai_system_instruction/) | Adjust the system instruction sent with the question and excerpts. |
| [`bsearch_ai_prompt_builder`](https://webberzone.dev/better-search/hooks/bsearch_ai_prompt_builder/) | Adjust the WordPress AI Client prompt builder. |
| [`bsearch_ai_provider_cooldown`](https://webberzone.dev/better-search/hooks/bsearch_ai_provider_cooldown/) | Adjust how long a provider is paused after a qualifying error. |
| [`bsearch_ai_provider_options`](https://webberzone.dev/better-search/hooks/bsearch_ai_provider_options/) | Adjust the providers offered in the primary and fallback settings. |
| [`bsearch_ai_configured_providers`](https://webberzone.dev/better-search/hooks/bsearch_ai_configured_providers/) | Adjust the providers considered configured for fallback selection. |
| [`bsearch_ai_model_options`](https://webberzone.dev/better-search/hooks/bsearch_ai_model_options/) | Adjust the models offered for a provider. Receives the options and the provider ID. |
| [`bsearch_ai_model`](https://webberzone.dev/better-search/hooks/bsearch_ai_model/) | Adjust the model used for a provider. Receives the model ID (empty for the provider default) and the provider ID. |
| [`bsearch_ai_request_timeout`](https://webberzone.dev/better-search/hooks/bsearch_ai_request_timeout/) | Adjust how many seconds each provider is given to answer. Default `20`. The answer lock, the wait for a concurrent request and the browser's timeout follow from it. |
| [`bsearch_ai_canonical_question`](https://webberzone.dev/better-search/hooks/bsearch_ai_canonical_question/) | Adjust the canonical form of a question. Questions with the same canonical form share a cached answer. |
| [`bsearch_ai_answer_cache_ttl`](https://webberzone.dev/better-search/hooks/bsearch_ai_answer_cache_ttl/) | Adjust how long answers are cached, in seconds. Default one week. |
| [`bsearch_ai_lock_wait`](https://webberzone.dev/better-search/hooks/bsearch_ai_lock_wait/) | Adjust how long a request waits for a concurrent request to answer the same question. |
| [`bsearch_ai_answer`](https://webberzone.dev/better-search/hooks/bsearch_ai_answer/) | Inspect or adjust the validated answer result. |
| `bsearch_ai_hourly_share` | Adjust the fraction of the daily request cap that anonymous visitors can use in one clock hour. Default `0.25`; accepts 0 to 1. |
| `bsearch_ai_anonymous_daily_cap` | Adjust the daily cap for anonymous visitors. Receives the saved cap and the site-wide daily cap. |
| [`bsearch_ai_is_bot`](https://webberzone.dev/better-search/hooks/bsearch_ai_is_bot/) | Adjust browser-client detection for the public REST route. |
| [`bsearch_ai_allowed_origins`](https://webberzone.dev/better-search/hooks/bsearch_ai_allowed_origins/) | Extend the allowed browser origins for the REST route. |
| `bsearch_ai_pre_ask` | Return a `WP_Error` to block a question before any provider request, for example after a CAPTCHA check. Receives `null` and the validated question. |
| `bsearch_ai_response` | Adjust the response data returned to the caller. Receives the response and the question. |
| `bsearch_ai_retriever_query_args` | Add query arguments to the local search that finds articles. Receives an empty array and the search terms. |
| `bsearch_ai_stop_words` | Adjust the words dropped from a question before searching. |
| `bsearch_ai_skipped_blocks` | Adjust the blocks left out of the article text sent to the provider. |
| `bsearch_ai_post_is_public` | Exclude a post from being sent to the provider by returning `false`. It cannot make a non-public post eligible. |
| `bsearch_ai_content_meta_keys` | Adjust the meta keys whose changes retire cached answers. Receives the keys and the post ID. |
| `bsearch_ai_visitor_ip` | Change the IP address used for rate limiting, for example to read a trusted header behind a proxy or CDN. |
| `bsearch_ai_log_question` | Decide whether a question is recorded for Content gaps. Receives the current choice, the question and the result. |
| `bsearch_ai_ability_permission` | Change who can run the `better-search/ask` ability. Default: users with the `read` capability. |
| `bsearch_ai_content_gaps_capability` | Change the capability needed to view the Content gaps report. Default: `manage_options`. |

Use [`bsearch_ai_pre_prompt`](https://webberzone.dev/better-search/hooks/bsearch_ai_pre_prompt/) only for integrations that intentionally replace the provider response. It receives the provider ID after the prompt arguments. Returned answers still pass the module's source validation. Keep custom retrieval scoped to public, published content; the plugin rechecks article IDs, but custom integrations remain responsible for the content they send to a provider.

## Provider chain and cooldowns

The provider chain contains the selected primary provider followed by the configured fallback provider. When neither is explicitly selected, WordPress chooses from the configured providers. Better Search skips a provider while its cooldown transient is active.

Qualifying failures increase the cooldown from five minutes up to one hour. Network failures, rate limits, authentication or quota errors, and server errors trigger a cooldown; other client errors do not. A successful request clears the provider's failure count and cooldown. The `bsearch_ai_provider_cooldown` filter can adjust the calculated duration.

## Cache operations

AI answers use transients prefixed with `bsearch_ai_answer_`, keyed by the canonical question ([`Ask_Handler::canonical_question()`](https://webberzone.dev/better-search/classes/WebberZone-Better_Search-Pro-AI-Ask_Handler/)), the settings that affect answers, the provider and model, the locale and the search context. Clearing the AI cache also removes keyword-count caches, the provider availability result, and every provider cooldown and failure counter.

Each cached answer stores a fingerprint of every post sent to the provider: its modified date plus the `_bsearch_ai_rev` post meta, which changes when the post is updated or its terms, indexed meta keys or approved comments change. The answer is a cache miss once a fingerprint differs or a post is no longer public. The fingerprints are taken before the provider request, so an edit made while the provider answers still retires the answer. Two options act as versions: `bsearch_ai_content_version` retires every answer, and `bsearch_ai_publish_version`, changed when a searched post is published or updated, retires only unanswered results. [`Answer_Cache::touch_post()`](https://webberzone.dev/better-search/classes/WebberZone-Better_Search-Pro-AI-Answer_Cache/) retires the answers built from a post when it changes in a way the plugin cannot see.
