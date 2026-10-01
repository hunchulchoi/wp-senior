/**
 * SeniorStay main.js — 모바일 드로어 + 카카오 안내 모달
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

	/* ── 카카오 상담 안내 모달 ── */
	var notice = window.SS_KAKAO_NOTICE || '';
	var modal = null;

	function buildModal() {
		if (modal) return modal;
		modal = document.createElement('div');
		modal.className = 'kakao-modal';
		modal.setAttribute('role', 'dialog');
		modal.setAttribute('aria-modal', 'true');
		modal.innerHTML =
			'<div class="kakao-modal__dim"></div>' +
			'<div class="kakao-modal__card">' +
				'<div class="kakao-modal__icon"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3C6.98 3 3 6.24 3 10.29c0 2.58 1.7 4.85 4.27 6.16l-1.1 3.99c-.07.27.21.5.46.36l4.44-2.83c.3.02.61.04.93.04 5.02 0 9-3.24 9-7.29S17.02 3 12 3z"/></svg></div>' +
				'<p class="kakao-modal__txt">' + notice + '</p>' +
				'<div class="kakao-modal__btns">' +
					'<a class="btn btn--kakao kakao-modal__go" href="#" target="_blank" rel="noopener">카카오톡 열기</a>' +
					'<button type="button" class="btn btn--ghost kakao-modal__cancel">닫기</button>' +
				'</div>' +
			'</div>';
		document.body.appendChild(modal);
		modal.querySelector('.kakao-modal__dim').addEventListener('click', hide);
		modal.querySelector('.kakao-modal__cancel').addEventListener('click', hide);
		modal.querySelector('.kakao-modal__go').addEventListener('click', hide);
		function hide() { modal.classList.remove('open'); }
		return modal;
	}

	document.addEventListener('click', function (e) {
		var link = e.target.closest('a[data-kakao]');
		if (!link || !link.href || link.href === '#' ) return;
		if (!notice) return; /* 안내문구 미설정 시 즉시 이동 */
		e.preventDefault();
		var m = buildModal();
		var product = link.getAttribute('data-kakao-product');
		var txt = notice;
		if (product) {
			txt = '[' + product + '] 문의\n' + notice;
		}
		m.querySelector('.kakao-modal__txt').textContent = txt;
		m.querySelector('.kakao-modal__go').href = link.href;
		m.classList.add('open');
	});
})();
