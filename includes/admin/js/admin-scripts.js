jQuery(document).ready(
	function ($) {
		function showDialogMessage(title, message, returnFocusTo) {
			if (!window.wzDialogV1?.message) {
				console.error(message);
				return;
			}
			window.wzDialogV1.message({
				title: title,
				message: message,
				closeLabel: bsearch_admin_data.strings.close_label,
				returnFocusTo: returnFocusTo
			}).catch(function (error) {
				console.error(error);
			});
		}

		// Auto-initialize copy buttons for all code blocks.
		document.querySelectorAll('.bsearch-code-wrapper pre[id]').forEach(function (pre) {
			bsearchAddCopyButton(pre.id);
		});

		$('button[name="bsearch_cache_clear"]').on('click', function () {
			var button = this;
			if (!window.wzDialogV1?.confirm) return;
			window.wzDialogV1.confirm({
				title: bsearch_admin_data.strings.confirm_title,
				message: bsearch_admin_data.strings.confirm_message,
				confirmLabel: bsearch_admin_data.strings.confirm_label,
				cancelLabel: bsearch_admin_data.strings.cancel_label,
				destructive: true,
				returnFocusTo: button
			}).then(function (confirmed) {
				if (!confirmed) return;
				var $button = $(button);
				$button.prop('disabled', true).append(' <span class="spinner is-active"></span>');
				clearCache($button);
			});
		});

		// Function to clear the cache.
		function clearCache($button) {
			$.post(ajaxurl, {
				action: 'bsearch_clear_cache',
				security: bsearch_admin_data.security
			}, function (response) {
				if (response.success) {
					showDialogMessage(bsearch_admin_data.strings.result_title, response.data.message, $button[0]);
				} else {
					showDialogMessage(bsearch_admin_data.strings.error_title, bsearch_admin_data.strings.fail_message, $button[0]);
				}
			}).fail(function (jqXHR, textStatus) {
				showDialogMessage(bsearch_admin_data.strings.error_title, bsearch_admin_data.strings.request_fail_message + textStatus, $button[0]);
			}).always(function () {
				$button.prop('disabled', false).find('.spinner').remove();
			});
		}


		// Collation fix AJAX handler
		$(document).on('click', '.bsearch-run-collation-fix', function (e) {
			e.preventDefault();
			var $button = $(this);
			if (!window.wzDialogV1?.confirm) return;
			window.wzDialogV1.confirm({
				title: bsearch_admin_data.strings.collation_confirm_title,
				message: bsearch_admin_data.strings.collation_confirm_message,
				confirmLabel: bsearch_admin_data.strings.collation_confirm_label,
				cancelLabel: bsearch_admin_data.strings.cancel_label,
				destructive: true,
				returnFocusTo: $button[0]
			}).then(function (confirmed) {
				if (!confirmed) return;
				var originalText = $button.text();
				$button.prop('disabled', true)
					.text(bsearch_admin_data.strings.running_label)
					.append(' <span class="spinner is-active" style="float: none; margin: 0 0 0 5px;"></span>');

				$.post(ajaxurl, {
					action: 'bsearch_run_collation_fix',
					blog_id: $button.data('blog-id'),
					collation: $button.data('collation'),
					security: bsearch_admin_data.security
				}, function (response) {
					if (response.success) {
						showDialogMessage(bsearch_admin_data.strings.result_title, response.data || bsearch_admin_data.strings.collation_success, $button[0]);
						$button.text(bsearch_admin_data.strings.fixed_label).removeClass('button-danger').addClass('button-secondary');
					} else {
						showDialogMessage(bsearch_admin_data.strings.error_title, response.data || bsearch_admin_data.strings.collation_fail, $button[0]);
					}
				}).fail(function (jqXHR, textStatus) {
					showDialogMessage(bsearch_admin_data.strings.error_title, bsearch_admin_data.strings.request_fail_message + textStatus, $button[0]);
				}).always(function () {
					$button.find('.spinner').remove();
					if ($button.text() !== bsearch_admin_data.strings.fixed_label) {
						$button.prop('disabled', false).text(originalText);
					}
				});
			});
		});

		$(
			function () {
				const $dashboard = $("#post-body-content");
				// The Settings API initializes its own tabs, including the URL fragment.
				if ($dashboard.find("#bsearch-settings-form").length) {
					return;
				}
				const $historyTabs = $dashboard.find("> .bsearch-history-tabs > li");
				const $firstVisible = $historyTabs.find("a:visible").first().parent();
				const initialTab = !window.location.hash && $firstVisible.length
					? $historyTabs.index($firstVisible)
					: null;

				$dashboard.tabs(
					{
						active: initialTab,
						create: function (event, ui) {
							$(ui.tab.find("a")).addClass("nav-tab-active");
						},
						activate: function (event, ui) {
							$(ui.oldTab.find("a")).removeClass("nav-tab-active");
							$(ui.newTab.find("a")).addClass("nav-tab-active");
						}
					}
				);
			}
		);

		// Datepicker.
		$(
			function () {
				var dateFormat = 'dd M yy',
					from = $("#datepicker-from")
						.datepicker(
							{
								changeMonth: true,
								changeYear: true,
								maxDate: 0,
								dateFormat: dateFormat
							}
						)
						.on(
							"change",
							function () {
								to.datepicker("option", "minDate", getDate(this));
							}
						),
					to = $("#datepicker-to")
						.datepicker(
							{
								changeMonth: true,
								changeYear: true,
								maxDate: 0,
								dateFormat: dateFormat
							}
						)
						.on(
							"change",
							function () {
								from.datepicker("option", "maxDate", getDate(this));
							}
						);

				function getDate(element) {
					var date;
					try {
						date = $.datepicker.parseDate(dateFormat, element.value);
					} catch (error) {
						date = null;
					}

					return date;
				}
			}
		);
	}
);

/**
 * Copy text to clipboard
 * 
 * @param {string} elementId - ID of the element containing text to copy
 * @returns {void}
 */
function bsearchCopyToClipboard(elementId) {
	const element = document.getElementById(elementId);
	if (!element) return;

	const button = element.parentElement.querySelector('.bsearch-copy-button');
	if (!button) return;

	navigator.clipboard.writeText(element.textContent).then(() => {
		const icon = button.querySelector('.dashicons');
		icon.classList.remove('dashicons-clipboard');
		icon.classList.add('dashicons-yes');
		button.classList.add('copied');
		button.title = better_search_admin.copied;

		setTimeout(() => {
			icon.classList.remove('dashicons-yes');
			icon.classList.add('dashicons-clipboard');
			button.classList.remove('copied');
			button.title = better_search_admin.copyToClipboard;
		}, 2000);
	}).catch(() => {
		const icon = button.querySelector('.dashicons');
		icon.classList.remove('dashicons-clipboard');
		icon.classList.add('dashicons-warning');
		button.classList.add('error');
		button.title = better_search_admin.copyError;

		setTimeout(() => {
			icon.classList.remove('dashicons-warning');
			icon.classList.add('dashicons-clipboard');
			button.classList.remove('error');
			button.title = better_search_admin.copyToClipboard;
		}, 2000);
	});
}

/**
 * Add copy button to code blocks
 * 
 * @param {string} elementId - ID of the element to add copy button to
 * @returns {void}
 */
function bsearchAddCopyButton(elementId) {
	const element = document.getElementById(elementId);
	if (!element) return;

	const button = document.createElement('button');
	button.type = 'button';
	button.className = 'bsearch-copy-button';
	button.setAttribute('aria-label', better_search_admin.copyToClipboard);
	button.title = better_search_admin.copyToClipboard;
	button.onclick = () => bsearchCopyToClipboard(elementId);

	const screenReaderText = document.createElement('span');
	screenReaderText.className = 'screen-reader-text';
	screenReaderText.textContent = better_search_admin.copyToClipboard;

	const icon = document.createElement('span');
	icon.className = 'dashicons dashicons-clipboard';
	icon.setAttribute('aria-hidden', 'true');

	button.appendChild(screenReaderText);
	button.appendChild(icon);

	const wrapper = element.parentElement;
	if (wrapper && wrapper.classList.contains('bsearch-code-wrapper')) {
		wrapper.appendChild(button);
	}
}
