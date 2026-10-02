/** Header search: native modal, server-rendered results and in-layer pagination. */
(function () {
	'use strict';

	var dialog = document.getElementById('search-layer');
	if (!dialog || typeof dialog.showModal !== 'function') return;
	var input = document.getElementById('search-layer-input');
	var form = dialog.querySelector('.search-layer__form');
	var status = dialog.querySelector('.search-layer__status');
	var results = dialog.querySelector('.search-layer__results');
	if (!input || !form || !status || !results) return;

	var opened = false;
	var opener = null;
	var previousOverflow = '';
	var pending = null;
	var renderedTerm = '';
	var retryMessage = '검색 결과를 불러오지 못했습니다. 잠시 후 다시 검색해 주세요.';

	function announce(message, complete) {
		status.textContent = message;
		status.setAttribute('data-state', complete ? 'complete' : 'message');
	}
	function expanded(value) {
		document.querySelectorAll('[data-search-open]').forEach(function (button) {
			button.setAttribute('aria-expanded', value ? 'true' : 'false');
		});
	}
	function stopRequest() {
		if (!pending) return;
		var request = pending;
		pending = null;
		clearTimeout(request.timer);
		request.controller.abort();
	}
	function restore() {
		if (!opened) return;
		opened = false;
		stopRequest();
		results.setAttribute('aria-busy', 'false');
		announce('');
		document.body.style.overflow = previousOverflow;
		expanded(false);
		if (opener && opener.isConnected) opener.focus();
	}
	function close() {
		if (dialog.open) dialog.close();
		// Native close events are queued; restore immediately, before another open.
		restore();
	}
	function open(button) {
		if (dialog.open) return;
		var drawer = document.getElementById('drawer');
		var fromDrawer = drawer && drawer.contains(button);
		if (drawer && drawer.classList.contains('open')) {
			var drawerClose = drawer.querySelector('.drawer__close');
			if (drawerClose) drawerClose.click();
		}
		opener = fromDrawer ? document.querySelector('.gnb__search') : button;
		previousOverflow = document.body.style.overflow;
		dialog.showModal();
		opened = true;
		document.body.style.overflow = 'hidden';
		expanded(true);
		if (!results.textContent.trim()) announce('검색어를 입력해 주세요.');
		input.focus();
	}

	function normalizeTerm(term) {
		return Array.from(term.trim()).slice(0, 100).join('');
	}
	function searchURL(term, page) {
		var url = new URL(form.action, window.location.href);
		if (url.origin !== window.location.origin) throw new Error('Search must be same-origin');
		url.search = '';
		url.hash = '';
		url.searchParams.set('s', term);
		url.searchParams.set('paged', String(page));
		return url;
	}
	async function search(term, page) {
		stopRequest();
		results.textContent = '';
		results.setAttribute('aria-busy', 'false');
		if (!term) {
			renderedTerm = '';
			announce('검색어를 입력해 주세요. 프로그램 이름이나 궁금한 내용을 검색할 수 있습니다.');
			input.focus();
			return;
		}

		var url;
		try {
			url = searchURL(term, page);
		} catch (error) {
			announce(retryMessage);
			return;
		}
		var request = { controller: new AbortController(), timer: null };
		pending = request;
		try {
			results.setAttribute('aria-busy', 'true');
			announce('검색 결과를 불러오는 중입니다.');
			request.timer = setTimeout(function () {
				if (pending !== request) return;
				stopRequest();
				results.setAttribute('aria-busy', 'false');
				announce(retryMessage);
			}, 10000);
			var response = await fetch(url.href, {
				method: 'GET', credentials: 'same-origin', signal: request.controller.signal,
				headers: { Accept: 'text/html' }
			});
			if (pending !== request || !dialog.open) return;
			if (!response.ok || !/^text\/html(?:\s*;|\s*$)/i.test(response.headers.get('content-type') || '') ||
				(response.url && new URL(response.url, url).origin !== window.location.origin)) {
				throw new Error('Invalid search response');
			}
			var html = await response.text();
			if (pending !== request || !dialog.open) return;
			var pageDocument = new DOMParser().parseFromString(html, 'text/html');
			var block = pageDocument.querySelector('[data-search-response]');
			if (!block) throw new Error('Search response is not ready');
			results.innerHTML = block.innerHTML;
			renderedTerm = term;
			var summary = results.querySelector('.search-page__summary, .search-page__notice');
			announce(summary ? summary.textContent : '검색 결과를 확인해 주세요.', true);
		} catch (error) {
			if (pending === request) announce(retryMessage);
		} finally {
			if (pending === request) {
				clearTimeout(request.timer);
				pending = null;
				results.setAttribute('aria-busy', 'false');
			}
		}
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		if (!dialog.open) return;
		var term = normalizeTerm(input.value);
		input.value = term;
		search(term, 1);
	});
	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-search-open]');
		if (!button) return;
		event.preventDefault();
		open(button);
	});
	dialog.addEventListener('cancel', function (event) {
		event.preventDefault();
		close();
	});
	dialog.addEventListener('close', function () {
		// Ignore an old queued close event if the layer has already reopened.
		if (!dialog.open) restore();
	});
	dialog.addEventListener('click', function (event) {
		var button = event.target.closest('[data-search-close]');
		if (button && dialog.contains(button)) {
			close();
		} else if (event.target === dialog) {
			var rect = dialog.getBoundingClientRect();
			if (event.clientX < rect.left || event.clientX > rect.right ||
				event.clientY < rect.top || event.clientY > rect.bottom) close();
		}
	});
	results.addEventListener('click', function (event) {
		var link = event.target.closest('a[href]');
		if (!link || !results.contains(link) ||
			(!link.closest('.pagination') && !link.classList.contains('page-numbers'))) return;
		event.preventDefault();
		if (!dialog.open) return;
		try {
			var url = new URL(link.getAttribute('href'), window.location.href);
			if (url.origin !== window.location.origin) throw new Error('Pagination must be same-origin');
			var prettyPage = url.pathname.match(/\/page\/(\d+)\/?$/);
			var value = url.searchParams.get('paged') || (prettyPage ? prettyPage[1] : '1');
			var page = Number(value);
			if (!Number.isSafeInteger(page) || page < 1) throw new Error('Invalid page');
			search(renderedTerm, page);
		} catch (error) {
			announce(retryMessage);
		}
	});
})();
