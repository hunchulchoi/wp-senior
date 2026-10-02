/**
 * SeniorStay main.js — 모바일 드로어 + 데모 상담 안내
 */
(function () {
	'use strict';

	/* ── 모바일 드로어 ── */
	var burger = document.querySelector('.gnb__burger');
	var drawer = document.getElementById('drawer');

	function openDrawer() {
		drawer.classList.add('open');
		burger.setAttribute('aria-expanded', 'true');
		document.body.style.overflow = 'hidden';
	}
	function closeDrawer() {
		drawer.classList.remove('open');
		burger.setAttribute('aria-expanded', 'false');
		document.body.style.overflow = '';
	}
	if (burger && drawer) {
		burger.addEventListener('click', function () {
			drawer.classList.contains('open') ? closeDrawer() : openDrawer();
		});
		drawer.addEventListener('click', function (e) {
			if (e.target.hasAttribute('data-drawer-close')) closeDrawer();
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drawer.classList.contains('open')) closeDrawer();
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
