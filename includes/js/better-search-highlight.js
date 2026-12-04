/**
 * Client-side search term highlighting for Better Search.
 *
 * Covers full-page-cache scenarios where the PHP <mark>-wrapping filters never run, by
 * mirroring the same logic client-side via a TreeWalker.
 */
(function () {
	'use strict';

	/**
	 * Extract terms to highlight from a raw search query string.
	 *
	 * Mirrors PHP Display::extract_highlight_terms(): keeps quoted phrases intact, excludes
	 * "-"-prefixed terms, strips boolean-mode operators.
	 *
	 * @param {string} searchQuery Raw search query.
	 * @return {string[]} Unique, non-empty terms/phrases.
	 */
	function extractHighlightTerms(searchQuery, quotedTerms) {
		if (!searchQuery) {
			return [];
		}

		// Decode URL-encoded characters. Guard against malformed sequences (e.g. lone %).
		searchQuery = searchQuery.replace(/\+/g, ' ');
		try {
			searchQuery = decodeURIComponent(searchQuery);
		} catch (e) {
			// Leave the partially-decoded string as-is.
		}

		var keys = [];
		// Same tokeniser pattern as the PHP version.
		// Built via new RegExp() so that engines without lookbehind support
		// throw at runtime (catchable) instead of at parse time (fatal).
		var simplePattern = /"[^"]*(?:"|$)|[^\t ",+]+/g;
		var tokens = [];
		var m;

		try {
			var tokenPattern = new RegExp('".*?(?:"|$)|((?:^|(?<=[\\t ",+]))[^\\t ",+]+)', 'g');
			while ((m = tokenPattern.exec(searchQuery)) !== null) {
				tokens.push(m[0]);
			}
		} catch (e) {
			// Lookbehind not supported — use the simplified pattern.
			tokens = [];
			while ((m = simplePattern.exec(searchQuery)) !== null) {
				tokens.push(m[0]);
			}
		}

		var seen = {};
		for (var i = 0; i < tokens.length; i++) {
			var token = tokens[i].replace(/^\s+|\s+$/g, '');
			if (token === '') {
				continue;
			}

			// Quoted phrase — keep as a single term.
			if (token.charAt(0) === '"') {
				var phrase = token.replace(/^"+|"+$/g, '').replace(/^\s+|\s+$/g, '');
				if (phrase !== '') {
					quotedTerms.push(phrase);
				}
				if (phrase !== '' && !seen[phrase]) {
					seen[phrase] = true;
					keys.push(phrase);
				}
				continue;
			}

			// Excluded term (boolean NOT) — skip.
			if (token.charAt(0) === '-') {
				continue;
			}

			// Strip boolean mode operators.
			token = token.replace(/^[+\-~<>()*!]+|[+\-~<>()*!]+$/g, '');

			// Split on whitespace / dots (same as PHP preg_split '/[\s\.]+/').
			var words = token.split(/[\s.]+/);
			for (var j = 0; j < words.length; j++) {
				var word = words[j];
				if (word !== '' && !seen[word]) {
					seen[word] = true;
					keys.push(word);
				}
			}
		}

		return keys;
	}

	/**
	 * Parse the search query from a URL string.
	 *
	 * Supports both query-string format (?s=term) and pretty-permalink
	 * format (/search/term/).
	 *
	 * @param {string} url URL to parse.
	 * @return {string} Raw search query, or empty string.
	 */
	function parseSearchQuery(url) {
		if (!url) {
			return '';
		}

		// Try ?s= or &s= query parameter.
		var paramMatch = url.match(/[?&]s=([^&]+)/);
		if (paramMatch) {
			return paramMatch[1];
		}

		// Try pretty permalink /search/term/.
		var pathMatch = url.match(/\/search\/([^/?#]+)/i);
		if (pathMatch) {
			return pathMatch[1];
		}

		return '';
	}

	/**
	 * Escape a string for use in a RegExp.
	 *
	 * @param {string} str String to escape.
	 * @return {string} Escaped string.
	 */
	function escapeRegExp(str) {
		return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	/**
	 * Highlight terms inside a single text node by splitting it and inserting
	 * <mark> elements around each match.
	 *
	 * @param {Text}   textNode Text node to process.
	 * @param {RegExp} pattern  Compiled highlight pattern.
	 * @param {string} tag      HTML tag to use for highlight wrapper.
	 * @param {string} cls      CSS class to apply to the wrapper.
	 */
	function highlightTextNode(textNode, pattern, tag, cls, useBoundaries) {
		var text = textNode.nodeValue;
		if (!pattern.test(text)) {
			return;
		}
		// Reset lastIndex since the pattern is /g.
		pattern.lastIndex = 0;

		var frag = document.createDocumentFragment();
		var lastIndex = 0;
		var m;

		while ((m = pattern.exec(text)) !== null) {
			// In boundary mode, group 1 is the (unwrapped) separator and group 2 is the term.
			var matchStart = useBoundaries ? m.index + m[1].length : m.index;
			var matchText = useBoundaries ? m[2] : m[0];

			// Text before the match.
			if (matchStart > lastIndex) {
				frag.appendChild(document.createTextNode(text.slice(lastIndex, matchStart)));
			}

			// Highlighted match.
			var mark = document.createElement(tag);
			mark.className = cls;
			mark.appendChild(document.createTextNode(matchText));
			frag.appendChild(mark);

			lastIndex = matchStart + matchText.length;

			// Prevent infinite loop on zero-width matches.
			if (m[0].length === 0) {
				pattern.lastIndex++;
			}
		}

		// Remaining text after the last match.
		if (lastIndex < text.length) {
			frag.appendChild(document.createTextNode(text.slice(lastIndex)));
		}

		textNode.parentNode.replaceChild(frag, textNode);
	}

	/**
	 * Walk the DOM within a root element and highlight all text nodes.
	 *
	 * Skips script, style, and already-highlighted elements.
	 *
	 * @param {Element} root    Root element to search within.
	 * @param {RegExp}  pattern Compiled highlight pattern.
	 * @param {string}  tag     HTML tag to use for highlight wrapper.
	 * @param {string}  cls     CSS class to apply to the wrapper.
	 */
	function highlightInElement(root, pattern, tag, cls, useBoundaries) {
		var skipTags = { SCRIPT: true, STYLE: true, NOSCRIPT: true, TEXTAREA: true, SELECT: true };
		var walker = document.createTreeWalker(
			root,
			NodeFilter.SHOW_TEXT,
			{
				acceptNode: function (node) {
					var parent = node.parentNode;
					// Skip nodes inside skip tags.
					while (parent && parent !== root) {
						if (skipTags[parent.nodeName]) {
							return NodeFilter.FILTER_REJECT;
						}
						// Skip text already inside a highlight wrapper.
						if (
							parent.nodeName === tag.toUpperCase() &&
							parent.classList &&
							parent.classList.contains(cls)
						) {
							return NodeFilter.FILTER_REJECT;
						}
						parent = parent.parentNode;
					}
					return NodeFilter.FILTER_ACCEPT;
				},
			}
		);

		// Collect text nodes first (modifying the DOM mid-walk breaks the walker).
		var textNodes = [];
		var node;
		while ((node = walker.nextNode())) {
			textNodes.push(node);
		}

		for (var i = 0; i < textNodes.length; i++) {
			highlightTextNode(textNodes[i], pattern, tag, cls, useBoundaries);
		}
	}

	function highlightInlinePhrases(root, pattern, tag, cls, useBoundaries) {
		var inline = { A: 1, ABBR: 1, B: 1, BDI: 1, BDO: 1, CITE: 1, CODE: 1, DEL: 1, DFN: 1, EM: 1, I: 1, INS: 1, KBD: 1, MARK: 1, Q: 1, S: 1, SAMP: 1, SMALL: 1, SPAN: 1, STRONG: 1, SUB: 1, SUP: 1, TIME: 1, U: 1, VAR: 1 };
		var excluded = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, TEXTAREA: 1, SELECT: 1, OPTION: 1, SVG: 1, MATH: 1 };
		var groups = [];
		var current = [];
		function flush() {
			if (current.length) {
				groups.push(current);
				current = [];
			}
		}
		function visit(node) {
			if (node.nodeType === 3) {
				current.push(node);
				return;
			}
			if (node.nodeType !== 1) {
				return;
			}
			if (excluded[node.nodeName] || (node.nodeName === tag.toUpperCase() && node.classList.contains(cls))) {
				flush();
				return;
			}
			var boundary = node !== root && !inline[node.nodeName];
			if (boundary) { flush(); }
			Array.prototype.forEach.call(node.childNodes, visit);
			if (boundary) { flush(); }
		}
		visit(root);
		flush();
		groups.forEach(function (nodes) {
			if (nodes.length < 2) { return; }
			var text = '';
			var offsets = nodes.map(function (node) {
				var start = text.length;
				text += node.nodeValue;
				return start;
			});
			var ranges = nodes.map(function () { return []; });
			pattern.lastIndex = 0;
			var match;
			var cursor = 0;
			while ((match = pattern.exec(text)) !== null) {
				var start = useBoundaries ? match.index + match[1].length : match.index;
				var end = start + (useBoundaries ? match[2].length : match[0].length);
				var touched = [];
				while (cursor < nodes.length && offsets[cursor] + nodes[cursor].nodeValue.length <= start) { cursor++; }
				for (var i = cursor; i < nodes.length && offsets[i] < end; i++) {
					var from = Math.max(start, offsets[i]);
					var to = Math.min(end, offsets[i] + nodes[i].nodeValue.length);
					if (from < to) { touched.push([i, from - offsets[i], to - offsets[i]]); }
				}
				if (touched.length > 1) {
					touched.forEach(function (part) { ranges[part[0]].push([part[1], part[2]]); });
				}
				if (!match[0].length) { pattern.lastIndex++; }
			}
			nodes.forEach(function (node, i) {
				ranges[i].reverse().forEach(function (range) {
					var matched = node.splitText(range[0]);
					matched.splitText(range[1] - range[0]);
					var wrapper = document.createElement(tag);
					wrapper.className = cls;
					matched.parentNode.replaceChild(wrapper, matched);
					wrapper.appendChild(matched);
				});
			});
		});
	}

	/**
	 * Main entry point.
	 *
	 * Runs after the DOM is ready.  Reads configuration from the
	 * bsearch_highlight global injected via wp_localize_script(), then
	 * detects the search query and applies highlighting.
	 */
	function init() {
		var config = (typeof bsearch_highlight !== 'undefined') ? bsearch_highlight : {};
		var tag = config.tag || 'mark';
		var cls = config.cls || 'bsearch_highlight';
		var siteUrl = (config.site_url || '').replace(/^https?:\/\//i, '');
		var maxTerms = parseInt(config.max_terms, 10) || 50;
		var useBoundaries = !!config.use_boundaries;

		// Selectors for elements to highlight within (content area only).
		var selectors = config.selectors || '.entry-content, .entry-title, .entry-summary';

		// 1. Try to get the query from document.referrer.
		var rawQuery = '';
		var referrer = document.referrer || '';

		if (referrer) {
			var schemelessReferrer = referrer.replace(/^https?:\/\//i, '');
			if (siteUrl && schemelessReferrer.toLowerCase().indexOf(siteUrl.toLowerCase()) === 0) {
				rawQuery = parseSearchQuery(referrer);
			}
		}

		// 2. Nothing from referrer — bail (we do not add URL params by design).
		if (!rawQuery) {
			return;
		}

		// 3. Extract individual terms.
		var quotedTerms = [];
		var terms = extractHighlightTerms(rawQuery, quotedTerms);
		if (terms.length === 0) {
			return;
		}

		// Cap the number of terms.
		if (terms.length > maxTerms) {
			terms = terms.slice(0, maxTerms);
		}

		// 4. Sort longest-first (mirrors PHP: longer phrases matched before subwords).
		terms.sort(function (a, b) {
			return b.length - a.length;
		});

		// 5. Build a combined RegExp (case-insensitive, global).
		// Multi-word phrases allow flexible whitespace between words.
		var escapedTerms = terms.map(function (term) {
			return escapeRegExp(term).replace(/\s+/g, '\\s+');
		});
		var pattern;
		try {
			if (useBoundaries) {
				// Mirrors PHP Helpers::highlight(): group 1 is the separator (not wrapped),
				// group 2 is the term (wrapped). Requires Unicode property escape support.
				pattern = new RegExp(
					'(^|[\\s\\p{P}\\p{Z}])(' + escapedTerms.join('|') + ')(?=[\\s\\p{P}\\p{Z}]|$)',
					'giu'
				);
			} else {
				pattern = new RegExp(escapedTerms.join('|'), 'gi');
			}
		} catch (e) {
			// Unicode property escapes unsupported (old engines) — fall back to unbounded matching.
			useBoundaries = false;
			try {
				pattern = new RegExp(escapedTerms.join('|'), 'gi');
			} catch (e2) {
				return;
			}
		}

		// 6. Apply highlighting to each matching element.
		// Filter out any root that is contained within another root to avoid double-walking.
		var roots;
		try {
			roots = Array.prototype.slice.call(document.querySelectorAll(selectors));
		} catch (e) {
			// Invalid selector — fall back to the safe default, not document.body.
			try {
				roots = Array.prototype.slice.call(
					document.querySelectorAll('.entry-content, .entry-title, .entry-summary')
				);
			} catch (e2) {
				return;
			}
		}
		roots = roots.filter(function (el) {
			return !roots.some(function (other) {
				return other !== el && other.contains(el);
			});
		});
		var phraseTerms = terms.filter(function (term) { return /\s/.test(term) || quotedTerms.indexOf(term) !== -1; });
		var phrasePattern = null;
		if (phraseTerms.length) {
			var phrases = phraseTerms.map(function (term) { return escapeRegExp(term).replace(/\s+/g, '\\s+'); });
			phrasePattern = useBoundaries
				? new RegExp('(^|[\\s\\p{P}\\p{Z}])(' + phrases.join('|') + ')(?=[\\s\\p{P}\\p{Z}]|$)', 'giu')
				: new RegExp(phrases.join('|'), 'gi');
		}
		for (var i = 0; i < roots.length; i++) {
			if (phrasePattern) { highlightInlinePhrases(roots[i], phrasePattern, tag, cls, useBoundaries); }
			highlightInElement(roots[i], pattern, tag, cls, useBoundaries);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		// DOM already ready (script is deferred or in footer).
		init();
	}
})();
