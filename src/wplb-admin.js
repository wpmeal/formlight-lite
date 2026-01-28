(function ($) {
	const container = $('#wplb-submissions-container');

	/**
	 * -----------------------------
	 * Helpers
	 * -----------------------------
	 */
	function showSpinner(el, big = false) {
		const spinnerClass = big ? 'wplb-spinner' : 'wplb-spinner wplb-spinner-small';
		if (el.find(spinnerClass).length) {
			return;
		}
		el.addClass('wplb-loading').append('<div class="' + spinnerClass + '"></div>');
	}

	function hideSpinner(el) {
		el.removeClass('wplb-loading').find('.wplb-spinner').remove();
	}

	/**
	 * -----------------------------
	 * Load posts page (outer level)
	 * -----------------------------
	 */
	function loadPostsPage(paged) {
		paged = typeof paged === 'undefined' ? 1 : paged;
		showSpinner(container);

		$.post(WPLB.ajaxUrl, {
			action: 'wplb_get_submissions_page',
			paged: paged,
			nonce: WPLB.nonce
		}, function (res) {
			if (res.success === true) {
				container.html(res.data.posts_html + res.data.pagination_html);

				if (Array.isArray(res.data.autoLoadForms)) {
				//	setTimeout(() => 
					res.data.autoLoadForms.forEach(function (f) {
						loadFormSubmissions(f.post_id, f.form_id, 1);
					}
				);
				//, 0);

				}
			} else {
				container.html('<p class="wplb-error">' + (res.data && res.data.message ? res.data.message : WPLB.loadingError) + '</p>');
			}
		}, 'json').always(function () {
			hideSpinner(container);
		});
	}

	/**
	 * -----------------------------
	 * Load form submissions (inner level)
	 * -----------------------------
	 */
	function loadFormSubmissions(postId, formId, paged) {
		setTimeout(() => {
	       const searchTerm = $('#wplb-search-input-' + formId).val();
		paged = typeof paged === 'undefined' ? 1 : paged;
		const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
		const target = $(selector);

		showSpinner(target);

		$.post(WPLB.ajaxUrl, {
			action: 'wplb_get_form_submissions',
			post_id: postId,
			form_id: formId,
			paged: paged,
			search: searchTerm,
			nonce: WPLB.nonce
		}, function (res) {
			if (res.success === true) {
				target.html(res.data.html);
			} else {
				target.html('<p class="wplb-error">' + (res.data && res.data.message ? res.data.message : WPLB.loadingError) + '</p>');
			}
		}, 'json').always(function () {
			hideSpinner(target);
		});
		}, 0);
	}

	/**
	 * -----------------------------
	 * Event Handlers
	 * -----------------------------
	 */
	function handlePostsPaginationClick(e) {
		e.preventDefault();
		const page = $(this).data('page') || 1;
		//showSpinner(container, true);
		loadPostsPage(page);
	}

	function handleFormPaginationClick(e) {
		e.preventDefault();
		loadFormSubmissions(
			$(this).data('post-id'),
			$(this).data('form-id'),
			$(this).data('page') || 1
		);
	}

	function handleDeleteFormSubmit(e) {
		e.preventDefault();
		// if (!confirm(WPLB.confirmDelete)) {
		// 	return;
		// }

		const form = $(this);
		const postId = form.find('input[name="post_id"]').val();
		const formId = form.find('input[name="form_id"]').val();
		const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
		const target = $(selector);

		showSpinner(target);
		const data = form.serializeArray();
		data.push({ name: 'action', value: 'wplb_delete_submission' });
		data.push({ name: 'nonce', value: WPLB.nonce });

		$.post(WPLB.ajaxUrl, $.param(data), function (res) {
			if (res.success === true) {
				loadFormSubmissions(postId, formId, 1);
			} else {
				alert(res.data && res.data.message ? res.data.message : WPLB.failedDelete);
			}
		}, 'json').always(function () {
			hideSpinner(target);
		});
	}

	function handleExportCsvClick(e) {
		e.preventDefault();
		const btn = $(this);
		const postId = btn.data('post-id');
		const formId = btn.data('form-id');
		const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
		const target = $(selector);

		showSpinner(target);
		$.post(WPLB.ajaxUrl, {
			action: 'wplb_export_csv',
			post_id: postId,
			form_id: formId,
			nonce: WPLB.nonce
		}, function (res) {
			if (res.success === true && res.data.csv) {
				const blob = new Blob([res.data.csv], { type: 'text/csv;charset=utf-8;' });
				const a = document.createElement('a');
				a.href = URL.createObjectURL(blob);
				a.download = res.data.filename;
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
			} else {
				alert(res.data && res.data.message ? res.data.message : WPLB.failedExport);
			}
		}, 'json').always(function () {
			hideSpinner(target);
		});
	}

	function handleSelectAllChange() {
		const table = $(this).closest('table');
		table.find('.wplb-row-checkbox').prop('checked', this.checked);
	}

	function handleDeleteSelectedClick() {
		// if (!confirm(WPLB.confirmDelete)) {
		// 	return;
		// }

		const postId = $(this).data('post-id');
		const formId = $(this).data('form-id');
		const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
		const target = $(selector);
		const keys = [];

		$('#wplb-table-' + postId + '-' + formId).find('.wplb-row-checkbox:checked').each(function () {
			keys.push($(this).val());
		});

		if (keys.length === 0) {
			alert(WPLB.noRowsSelected);
			return;
		}

		showSpinner(target);
		$.post(WPLB.ajaxUrl, {
			action: 'wplb_delete_multiple_submissions',
			post_id: postId,
			db_meta_keys: keys,
			nonce: WPLB.nonce
		}, function (res) {
			if (res.success === true) {
				loadFormSubmissions(postId, formId, 1);
			} else {
				alert(res.data && res.data.message ? res.data.message : WPLB.failedDelete);
			}
		}, 'json').always(function () {
			hideSpinner(target);
		});
	}

	function handleDeleteAllClick() {
		if (!confirm(WPLB.confirmDeleteAll)) {
			return;
		}

		const postId = $(this).data('post-id');
		const formId = $(this).data('form-id');
		const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
		const target = $(selector);

		showSpinner(target);
		$.post(WPLB.ajaxUrl, {
			action: 'wplb_delete_all_submissions',
			post_id: postId,
			form_id: formId,
			nonce: WPLB.nonce
		}, function (res) {
			if (res.success === true) {
				loadFormSubmissions(postId, formId, 1);
			} else {
				alert(res.data && res.data.message ? res.data.message : WPLB.failedDeleteAll);
			}
		}, 'json').always(function () {
			hideSpinner(target);
		});
	}
	// Load submissions for a single post
	function loadFormSubmissionsForPost(postId) {
		if (!postId) {
			container.html('');
			return;
		}
		showSpinner(container);

		$.post(WPLB.ajaxUrl, {
			action: 'wplb_get_submissions_page',
			paged: 1,
			nonce: WPLB.nonce,
			post_id: postId // pass selected postId to fetch only that post
		}, function (res) {
			if (res.success === true) {
				container.html(res.data.posts_html + res.data.pagination_html);

				if (Array.isArray(res.data.autoLoadForms)) {
					res.data.autoLoadForms.forEach(function (f) {
						loadFormSubmissions(f.post_id, f.form_id, 1);
					});
				}
			} else {
				container.html('<p class="wplb-error">' + (res.data && res.data.message ? res.data.message : WPLB.loadingError) + '</p>');
			}
		}, 'json').always(function () {
			hideSpinner(container);
		});
	}

	// Listen to post selector
	$('#wplb-post-selector').on('change', function () {
		const postId = $(this).val();
		if (!postId) {
			//showSpinner(container);
			loadPostsPage(1);
			return;
		}
		//showSpinner(container);
		loadFormSubmissionsForPost(postId);
	});
	function handleRefreshTableClick(e) {
		e.preventDefault();
		const btn = $(this);
		const postId = btn.data('post-id');
		const formId = btn.data('form-id');
		const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
		const target = $(selector);
		//showSpinner(target);
		// Call existing function to reload the table
		loadFormSubmissions(postId, formId, 1);
	}
   function searchSubmissions(e) {
  e.preventDefault();
      const postId = $(this).data('post-id');
  const formId = $(this).data('form-id');
  const selector = '#wplb-form-' + postId + '-' + encodeURIComponent(formId);
  const target = $(selector);
  //showSpinner(target);
    //  const search = $('#wplb-search-input').val();
  loadFormSubmissions(postId, formId, 1);
   }
	// Event delegate


	/**
	 * -----------------------------
	 * Event Delegates
	 * -----------------------------
	 */
	$(document).off('click', '.wplb-posts-pagination a').on('click', '.wplb-posts-pagination a', handlePostsPaginationClick);
	$(document).off('click', '.wplb-form-pagination a').on('click', '.wplb-form-pagination a', handleFormPaginationClick);
	$(document).off('submit', '.wplb-delete-form').on('submit', '.wplb-delete-form', handleDeleteFormSubmit);
	$(document).off('click', '.wplb-export-csv').on('click', '.wplb-export-csv', handleExportCsvClick);
	$(document).off('change', '.wplb-select-all').on('change', '.wplb-select-all', handleSelectAllChange);
	$(document).off('click', '.wplb-delete-selected').on('click', '.wplb-delete-selected', handleDeleteSelectedClick);
	$(document).off('click', '.wplb-delete-all').on('click', '.wplb-delete-all', handleDeleteAllClick);
	$(document).off('click', '.wplb-refresh-table').on('click', '.wplb-refresh-table', handleRefreshTableClick);
    $(document).off('click', '#wplb-search-btn').on('click', '#wplb-search-btn', searchSubmissions);
    $('#wplb-search-input').off('keyup').on('keyup', e => e.key === 'Enter' && searchSubmissions());

    // Toggle API result visibility
    $(document).off('click', '.wplb-toggle-api-result').on('click', '.wplb-toggle-api-result', function(e) {
        e.preventDefault();
        const targetId = $(this).data('target');
        const $target = $('#' + targetId);
        const $icon = $(this).find('.dashicons');
        $target.toggleClass('d-none');
        if ($target.hasClass('d-none')) {
            $icon.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
        } else {
            $icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
        }
    });

    $(document).off('click', '.wplb-toggle-api-result-mobile').on('click', '.wplb-toggle-api-result-mobile', function(e) {
        e.preventDefault();
        const targetId = $(this).data('target');
        const $target = $('#' + targetId);
        const $icon = $(this).find('.dashicons');
        $target.toggleClass('d-none');
        if ($target.hasClass('d-none')) {
            $icon.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
        } else {
            $icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
        }
    });

	/**
	 * -----------------------------
	 * Init (auto-load)
	 * -----------------------------
	 */

	// -----------------------------
    // Export for Jest testing
    // -----------------------------
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        showSpinner,
        hideSpinner,
        loadPostsPage,
        loadFormSubmissions,
        handleDeleteFormSubmit,
        handleSelectAllChange,
        loadFormSubmissionsForPost,
        handleDeleteSelectedClick,
        handleDeleteAllClick,
        handleRefreshTableClick,
		searchSubmissions
    };
}
 
loadPostsPage(1);


})(typeof jQuery !== 'undefined' ? jQuery : require('jquery'));
