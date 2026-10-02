/**
 * SeniorStay main.js — 모바일 드로어 + 데모 상담 안내
 */
(function () {
	'use strict';

	/* ── 모바일 드로어 ── */
	var burger = document.querySelector('.gnb__burger');
	var drawer = document.getElementById('drawer');
	var previousOverflow = '';

	function drawerItems() {
		return Array.prototype.filter.call(drawer.querySelectorAll(
			'a[href], button, input, select, textarea, [contenteditable="true"], [tabindex]'
		), function (el) {
			var visibility = window.getComputedStyle(el).visibility;
			return el.tabIndex >= 0 && !el.matches(':disabled') &&
				el.getAttribute('type') !== 'hidden' &&
				!el.closest('[hidden], [inert], [aria-hidden="true"]') &&
				el.getClientRects().length > 0 && visibility !== 'hidden' && visibility !== 'collapse';
		});
	}
	function focusDrawerFallback() {
		drawer.setAttribute('tabindex', '-1');
		drawer.focus();
	}

	function openDrawer() {
		if (drawer.classList.contains('open')) return;
		previousOverflow = document.body.style.overflow;
		drawer.classList.add('open');
		burger.setAttribute('aria-expanded', 'true');
		document.body.style.overflow = 'hidden';
		var items = drawerItems();
		var closeButton = drawer.querySelector('.drawer__close');
		var initial = items.indexOf(closeButton) !== -1 ? closeButton : items[0];
		if (initial) initial.focus();
		else focusDrawerFallback();
	}
	function closeDrawer() {
		if (!drawer.classList.contains('open')) return;
		drawer.classList.remove('open');
		burger.setAttribute('aria-expanded', 'false');
		document.body.style.overflow = previousOverflow;
		var returnTarget = burger;
		if (!burger.getClientRects().length) {
			var logo = document.querySelector('.gnb__logo');
			returnTarget = logo && logo.querySelector('a[href]');
		}
		if (returnTarget) returnTarget.focus();
	}
	if (burger && drawer) {
		burger.addEventListener('click', function () {
			drawer.classList.contains('open') ? closeDrawer() : openDrawer();
		});
		drawer.addEventListener('click', function (e) {
			var control = e.target.closest('[data-drawer-close]');
			if (control && drawer.contains(control)) closeDrawer();
		});
		document.addEventListener('keydown', function (e) {
			if (!drawer.classList.contains('open')) return;
			if (e.key === 'Escape') {
				e.preventDefault();
				closeDrawer();
			} else if (e.key === 'Tab') {
				e.preventDefault();
				var items = drawerItems();
				if (!items.length) {
					focusDrawerFallback();
					return;
				}
				var index = items.indexOf(document.activeElement);
				var next = index === -1 ? (e.shiftKey ? items.length - 1 : 0) :
					(index + (e.shiftKey ? -1 : 1) + items.length) % items.length;
				items[next].focus();
			}
		});
	}

	/* ── 국가별 탭 큐레이션 필터 ── */
	document.querySelectorAll('[data-tab-group]').forEach(function (group) {
		var scope = group.closest('section') || document;
		var cards = scope.querySelectorAll('[data-country]');
		group.querySelectorAll('.tab').forEach(function (tab) {
			tab.addEventListener('click', function () {
				group.querySelectorAll('.tab').forEach(function (t) { t.setAttribute('aria-selected', 'false'); });
				tab.setAttribute('aria-selected', 'true');
				var f = tab.dataset.filter;
				cards.forEach(function (card) {
					var show = f === 'all' || (card.dataset.country || '').split(',').indexOf(f) !== -1;
					card.classList.toggle('is-hidden', !show);
				});
			});
		});
	});

	/* ── 스크롤 리빌 (IntersectionObserver) ── */
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) {
					en.target.classList.add('in');
					io.unobserve(en.target);
				}
			});
		}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
		document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
	} else {
		document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
	}

	/* ── 타임라인 아코디언 ── */
	document.querySelectorAll('[data-accordion]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var item = btn.closest('.tl__item');
			var open = item.getAttribute('data-open') === 'true';
			item.setAttribute('data-open', open ? 'false' : 'true');
			btn.setAttribute('aria-expanded', open ? 'false' : 'true');
		});
	});

	/* ── 데모 카카오 상담 안내 ── */
	var toast = null;
	var dismissTimer = null;

	document.addEventListener('click', function (e) {
		var link = e.target.closest('a[data-kakao]');
		if (!link) return;
		e.preventDefault();

		if (!toast) {
			toast = document.createElement('div');
			toast.className = 'demo-toast';
			toast.setAttribute('role', 'status');
			toast.setAttribute('aria-live', 'polite');
			toast.setAttribute('aria-atomic', 'true');
			document.body.appendChild(toast);
		}
		clearTimeout(dismissTimer);
		toast.hidden = false;
		toast.textContent = '데모 버전에서는 카카오톡 상담을 지원하지 않습니다.';
		dismissTimer = setTimeout(function () {
			toast.hidden = true;
			toast.textContent = '';
		}, 5000);
	});
})();
