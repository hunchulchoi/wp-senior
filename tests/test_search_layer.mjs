import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const scriptURL = new URL('../wp-content/themes/seniorstay/assets/js/search-layer.js', import.meta.url);
const mainSource = fs.readFileSync(new URL('../wp-content/themes/seniorstay/assets/js/main.js', import.meta.url), 'utf8');
// Missing production script still exercises the fixture, giving behavioral Red failures.
const source = fs.existsSync(scriptURL) ? fs.readFileSync(scriptURL, 'utf8') : '';
const flush = async () => { for (let i = 0; i < 12; i++) await Promise.resolve(); };

// Dependency-free DOM fixture. Native dialog defaults (cancel/close, background
// inertness), bubbling, real AbortSignals, HTML parsing and deferred fetch bodies
// are modeled separately from the controller under test.
function setup({ overflow = 'auto', action = 'https://senior.test/site/?ignored=1#old', missingDialog = false, queuedClose = false } = {}) {
  const listeners = new Map(), timers = new Map(), requests = [], modalCalls = [];
  let timerID = 0, clock = 0;
  const location = { href: 'https://senior.test/site/programs/?country=pt', origin: 'https://senior.test' };
  const document = { activeElement: null };
  class Element {
    constructor(tag, attrs = {}) {
      this.tagName = tag.toUpperCase(); this.attrs = { ...attrs }; this.children = [];
      this.parentElement = null; this.style = {}; this.value = ''; this.open = false;
      this.disabled = false; this.hidden = false; this.isConnected = true; this._text = '';
      this.classList = {
        contains: (name) => (this.attrs.class || '').split(/\s+/).includes(name),
        add: (name) => { if (!this.classList.contains(name)) this.attrs.class = `${this.attrs.class || ''} ${name}`.trim(); },
        remove: (name) => { this.attrs.class = (this.attrs.class || '').split(/\s+/).filter((c) => c !== name).join(' '); },
      };
    }
    setAttribute(name, value) { this.attrs[name] = String(value); }
    getAttribute(name) { return this.attrs[name] ?? null; }
    hasAttribute(name) { return Object.hasOwn(this.attrs, name); }
    removeAttribute(name) { delete this.attrs[name]; }
    get id() { return this.attrs.id || ''; }
    get href() { return new URL(this.attrs.href || '', location.href).href; }
    get action() { return new URL(this.attrs.action || '', location.href).href; }
    get textContent() { return this._text + this.children.map((child) => child.textContent).join(''); }
    set textContent(value) { this.children = []; this._text = String(value); }
    get innerHTML() { return this._text + this.children.map((child) => child.outerHTML).join(''); }
    set innerHTML(html) { this.children = []; this._text = ''; parseInto(this, html); }
    get outerHTML() {
      if (this.tagName === '#TEXT') return this._text;
      const attrs = Object.entries(this.attrs).map(([key, value]) => ` ${key}="${value}"`).join('');
      return `<${this.tagName.toLowerCase()}${attrs}>${this.innerHTML}</${this.tagName.toLowerCase()}>`;
    }
    matches(selector) {
      return selector.split(',').some((part) => {
        part = part.trim();
        if (part === ':disabled') return this.disabled || this.hasAttribute('disabled');
        const pieces = part.match(/(?:^[\w-]+|#[\w-]+|\.[\w-]+|\[[^\]]+\])/g) || [];
        return pieces.length > 0 && pieces.every((piece) => {
          if (piece[0] === '#') return this.id === piece.slice(1);
          if (piece[0] === '.') return this.classList.contains(piece.slice(1));
          if (piece[0] === '[') {
            const [, key, value] = piece.match(/^\[([\w-]+)(?:=["']?([^"'\]]+)["']?)?\]$/);
            return this.hasAttribute(key) && (value === undefined || this.attrs[key] === value);
          }
          return this.tagName === piece.toUpperCase();
        });
      });
    }
    closest(selector) { for (let node = this; node; node = node.parentElement) if (node.matches(selector)) return node; return null; }
    contains(other) { return other === this || this.children.some((child) => child.contains(other)); }
    appendChild(child) { child.parentElement = this; this.children.push(child); return child; }
    querySelectorAll(selector) {
      return this.children.flatMap((child) => [...(child.matches(selector) ? [child] : []), ...child.querySelectorAll(selector)]);
    }
    querySelector(selector) { return this.querySelectorAll(selector)[0] || null; }
    addEventListener(type, callback) {
      if (!listeners.has(this)) listeners.set(this, {});
      (listeners.get(this)[type] ||= []).push(callback);
    }
    get tabIndex() { return this.hasAttribute('tabindex') ? Number(this.attrs.tabindex) : /^(BUTTON|INPUT)$/.test(this.tagName) || this.hasAttribute('href') ? 0 : -1; }
    getClientRects() { return this.closest('[hidden]') || (this.closest('#drawer') && !drawer.classList.contains('open')) ? [] : [this.getBoundingClientRect()]; }
    getBoundingClientRect() { return { left: 100, right: 900, top: 80, bottom: 700 }; }
    focus() { if (!dialog?.open || dialog.contains(this)) document.activeElement = this; }
    click() { return dispatch(this, 'click'); }
    showModal() { modalCalls.push('showModal'); this.open = true; }
    close() { if (!this.open) return; modalCalls.push('close'); this.open = false; if (!queuedClose) dispatch(this, 'close'); }
  }
  function parseInto(root, html) {
    const stack = [root];
    for (const token of html.match(/<!--[\s\S]*?-->|<[^>]+>|[^<]+/g) || []) {
      if (token.startsWith('<!--') || token.startsWith('<!')) continue;
      if (token.startsWith('</')) { if (stack.length > 1) stack.pop(); continue; }
      if (token.startsWith('<')) {
        const [, tag] = token.match(/^<([\w-]+)/); const attrs = {};
        for (const match of token.slice(tag.length + 1, -1).matchAll(/([\w-]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+)))?/g)) attrs[match[1]] = match[2] ?? match[3] ?? match[4] ?? '';
        const child = stack.at(-1).appendChild(new Element(tag, attrs));
        if (!/^(input|img|br|meta|link|hr)$/i.test(tag)) stack.push(child);
      } else { const child = new Element('#text'); child._text = token; stack.at(-1).appendChild(child); }
    }
  }
  class DOMParser { parseFromString(html, type) { assert.equal(type, 'text/html'); const root = new Element('html'); parseInto(root, html); return root; } }
  const body = new Element('body'); body.style.overflow = overflow;
  const add = (tag, attrs = {}, parent = body) => parent.appendChild(new Element(tag, attrs));
  const opener = add('button', { class: 'gnb__search', 'data-search-open': '', 'aria-expanded': 'false' });
  const secondOpener = add('button', { 'data-search-open': '', 'aria-expanded': 'false' });
  const outside = add('a', { href: '/about/' });
  const burger = add('button', { class: 'gnb__burger' });
  const drawer = add('div', { id: 'drawer' });
  const drawerClose = add('button', { class: 'drawer__close', 'data-drawer-close': '' }, drawer);
  const drawerOpener = add('button', { 'data-search-open': '' }, drawer);
  const dialog = missingDialog ? null : add('dialog', { id: 'search-layer' });
  const panel = dialog ? add('div', { class: 'search-layer__panel' }, dialog) : null;
  const closeButton = panel ? add('button', { 'data-search-close': '' }, panel) : null;
  const form = panel ? add('form', { class: 'search-layer__form', action, method: 'get' }, panel) : null;
  const input = form ? add('input', { id: 'search-layer-input', name: 's' }, form) : null;
  const status = panel ? add('p', { class: 'search-layer__status', role: 'status', 'aria-live': 'polite' }, panel) : null;
  const results = panel ? add('div', { class: 'search-layer__results', 'aria-busy': 'false' }, panel) : null;
  Object.assign(document, {
    body, activeElement: opener,
    querySelector: (selector) => body.querySelector(selector), querySelectorAll: (selector) => body.querySelectorAll(selector),
    getElementById: (id) => body.querySelector(`#${id}`), createElement: (tag) => new Element(tag),
    addEventListener: Element.prototype.addEventListener,
  });
  function dispatch(target, type, detail = {}) {
    const event = { target, button: 0, clientX: 200, clientY: 200, ...detail, defaultPrevented: false,
      preventDefault() { this.defaultPrevented = true; } };
    for (let node = target; node; node = node.parentElement) for (const callback of listeners.get(node)?.[type] || []) callback(event);
    for (const callback of listeners.get(document)?.[type] || []) callback(event);
    return event;
  }
  function fetch(url, options) {
    const request = { url: new URL(url), options };
    const promise = new Promise((resolve, reject) => Object.assign(request, { resolve, reject }));
    // Deliberately allow late completion after abort, testing the controller's race guard.
    requests.push(request); return promise;
  }
  const context = {
    document, window: { location, getComputedStyle: () => ({ visibility: 'visible' }) }, location,
    URL, AbortController, DOMParser, fetch,
    setTimeout(callback, ms) { const id = ++timerID; timers.set(id, { at: clock + ms, callback }); return id; },
    clearTimeout(id) { timers.delete(id); },
  };
  vm.runInNewContext(mainSource, context);
  vm.runInNewContext(source, context);
  return { document, location, body, opener, secondOpener, outside, burger, drawer, drawerClose, drawerOpener,
    dialog, panel, closeButton, form, input, status, results, requests, timers, modalCalls, add,
    click: (element, detail) => dispatch(element, 'click', detail),
    open: (element = opener) => dispatch(element, 'click'),
    submit(term) { input.value = term; return dispatch(form, 'submit'); },
    cancel() { const event = dispatch(dialog, 'cancel'); if (!event.defaultPrevented) dialog.close(); return event; },
    dispatchClose() { dispatch(dialog, 'close'); },
    advance(ms) { clock += ms; for (const [id, timer] of timers) if (timer.at <= clock) { timers.delete(id); timer.callback(); } },
  };
}

function respond(request, { html = '<main><section data-search-response><p>결과 2건</p></section></main>', ok = true, type = 'text/html; charset=UTF-8', body } = {}) {
  request.resolve({ ok, url: request.url.href, headers: { get: () => type }, text: () => body || Promise.resolve(html) });
}
const busy = (app) => app.results.getAttribute('aria-busy');
const retry = (app) => assert.match(app.status.textContent, /다시|재시도/);

test('all search openers show a native modal, focus input, synchronize expanded and preserve scroll', () => {
  const app = setup();
  assert.equal(app.open(app.add('span', {}, app.secondOpener)).defaultPrevented, true);
  assert.deepEqual(app.modalCalls, ['showModal']); assert.equal(app.dialog.open, true);
  assert.equal(app.document.activeElement, app.input); assert.equal(app.body.style.overflow, 'hidden');
  for (const button of [app.opener, app.secondOpener, app.drawerOpener]) assert.equal(button.getAttribute('aria-expanded'), 'true');
  app.outside.focus(); assert.equal(app.document.activeElement, app.input, 'native modal keeps background inert');
  app.open(app.opener); assert.equal(app.modalCalls.length, 1, 'repeated open does not recapture overflow or opener');
  app.click(app.closeButton); assert.equal(app.body.style.overflow, 'auto'); assert.equal(app.document.activeElement, app.secondOpener);
  for (const button of [app.opener, app.secondOpener, app.drawerOpener]) assert.equal(button.getAttribute('aria-expanded'), 'false');
});

for (const method of ['cancel', 'close button', 'backdrop', 'native close']) {
  test(`${method} closes, aborts pending fetch and restores scroll, status and focus`, async () => {
    const app = setup({ overflow: 'clip' }); app.open(); app.submit('포르투갈');
    assert.equal(busy(app), 'true'); const request = app.requests[0];
    if (method === 'cancel') app.cancel();
    else if (method === 'close button') app.click(app.add('span', {}, app.closeButton));
    else if (method === 'backdrop') app.click(app.dialog, { clientX: 20, clientY: 20 });
    else app.dialog.close();
    assert.equal(app.dialog.open, false); assert.equal(request.options.signal.aborted, true);
    assert.equal(app.body.style.overflow, 'clip'); assert.equal(app.document.activeElement, app.opener);
    assert.equal(busy(app), 'false'); assert.equal(app.status.textContent, ''); assert.equal(app.timers.size, 0);
    respond(request); await flush(); assert.equal(app.results.textContent, '', 'closed layer ignores late response');
  });
}

test('clicks inside the panel or inside dialog bounds keep the modal open', () => {
  const app = setup(); app.open(); app.click(app.panel); app.click(app.dialog);
  assert.equal(app.dialog.open, true);
});

test('drawer search closes existing drawer first and returns focus to header search', () => {
  const app = setup({ overflow: 'scroll' }); app.click(app.burger);
  assert.equal(app.drawer.classList.contains('open'), true); assert.equal(app.body.style.overflow, 'hidden');
  app.open(app.drawerOpener);
  assert.equal(app.drawer.classList.contains('open'), false); assert.equal(app.burger.getAttribute('aria-expanded'), 'false');
  assert.equal(app.document.activeElement, app.input); assert.equal(app.dialog.open, true);
  app.cancel(); assert.equal(app.body.style.overflow, 'scroll'); assert.equal(app.document.activeElement, app.opener);
});

test('empty or whitespace-only search stays in layer, aborts previous fetch and announces input guidance', async () => {
  const app = setup(); app.open(); app.submit('숙소'); const request = app.requests[0];
  assert.equal(app.submit('  \n ').defaultPrevented, true); assert.equal(app.requests.length, 1);
  assert.equal(request.options.signal.aborted, true); assert.equal(busy(app), 'false');
  assert.match(app.status.textContent, /검색어.*입력/); assert.equal(app.document.activeElement, app.input);
  respond(request); await flush(); assert.equal(app.results.textContent, '');
});

test('search builds only s/paged on form action, trims to 100 Unicode characters and requests same-origin HTML', async () => {
  const app = setup(); app.open(); const originalURL = app.location.href;
  assert.equal(app.submit(`  ${'😀'.repeat(101)}  `).defaultPrevented, true);
  const request = app.requests[0]; assert.ok(request);
  assert.equal(request.url.pathname, '/site/'); assert.equal(request.url.hash, '');
  assert.deepEqual([...request.url.searchParams.keys()].sort(), ['paged', 's']);
  assert.equal(request.url.searchParams.get('s'), '😀'.repeat(100)); assert.equal(request.url.searchParams.get('paged'), '1');
  assert.equal(request.options.credentials, 'same-origin'); assert.equal(request.options.method, 'GET');
  assert.ok(request.options.signal instanceof AbortSignal); assert.equal(busy(app), 'true'); assert.match(app.status.textContent, /검색|불러/);
  respond(request, { html: '<header>HEADER</header><section data-search-response><p>서버 요약</p><article>상품</article><nav class="pagination">페이지</nav></section><footer>FOOTER</footer>' });
  await flush(); assert.equal(app.results.textContent, '서버 요약상품페이지');
  assert.equal(app.results.querySelector('[data-search-response]'), null, 'only marker content is rendered');
  assert.equal(busy(app), 'false'); assert.equal(app.timers.size, 0); assert.equal(app.location.href, originalURL);
});

test('zero results use server block rather than a fabricated client-side result', async () => {
  const app = setup(); app.open(); app.submit('없는검색');
  respond(app.requests[0], { html: '<div data-search-response><p class="search-page__notice">검색 결과가 없습니다. 다른 검색어를 입력하세요.</p></div>' });
  await flush(); assert.match(app.results.textContent, /검색 결과가 없습니다/); assert.equal(busy(app), 'false');
});

test('completed result announcement is visually distinct from loading and error messages', async () => {
  const app = setup(); app.open(); app.submit('숙소');
  assert.equal(app.status.getAttribute('data-state'), 'message');
  respond(app.requests[0], { html: '<section data-search-response><p class="search-page__summary">숙소 검색 결과 1건</p></section>' });
  await flush(); assert.equal(app.status.textContent, '숙소 검색 결과 1건');
  assert.equal(app.status.getAttribute('data-state'), 'complete');
  app.submit('다시'); assert.equal(app.status.getAttribute('data-state'), 'message');
  app.requests[1].reject(new Error('offline')); await flush(); retry(app);
  assert.equal(app.status.getAttribute('data-state'), 'message');
});

for (const error of ['network', 'HTTP', 'non-HTML', 'missing marker', 'body read']) {
  test(`${error} failure announces retry, clears busy and allows successful resubmission`, async () => {
    const app = setup(); app.open(); app.submit('예약'); const request = app.requests[0];
    if (error === 'network') request.reject(new TypeError('offline'));
    else if (error === 'HTTP') respond(request, { ok: false });
    else if (error === 'non-HTML') respond(request, { type: 'application/json' });
    else if (error === 'missing marker') respond(request, { html: '<main>서버를 깨우는 중입니다</main>' });
    else respond(request, { body: Promise.reject(new Error('body interrupted')) });
    await flush(); retry(app); assert.equal(busy(app), 'false'); assert.equal(app.timers.size, 0); assert.equal(app.results.textContent, '');
    app.submit('예약'); respond(app.requests[1]); await flush(); assert.equal(app.results.textContent, '결과 2건'); assert.equal(busy(app), 'false');
  });
}

test('10 second timeout aborts even an unresponsive fetch and ignores its late success', async () => {
  const app = setup(); app.open(); app.submit('언어'); const request = app.requests[0];
  app.advance(9999); assert.equal(request.options.signal.aborted, false); assert.equal(busy(app), 'true');
  app.advance(1); await flush(); assert.equal(request.options.signal.aborted, true); retry(app); assert.equal(busy(app), 'false');
  respond(request); await flush(); assert.equal(app.results.textContent, ''); retry(app);
  app.submit('언어'); respond(app.requests[1]); await flush(); assert.equal(app.results.textContent, '결과 2건');
});

for (const late of ['success', 'failure', 'body']) {
  test(`new search aborts previous one and ignores stale ${late} without resetting new busy state`, async () => {
    const app = setup(); app.open(); app.submit('이전'); const previous = app.requests[0];
    let resolveBody;
    if (late === 'body') { respond(previous, { body: new Promise((resolve) => { resolveBody = resolve; }) }); await flush(); }
    app.submit('최신'); assert.equal(previous.options.signal.aborted, true);
    if (late === 'failure') previous.reject(new Error('old error'));
    else if (late === 'body') resolveBody('<section data-search-response>오래된 본문</section>');
    else respond(previous, { html: '<section data-search-response>오래된 결과</section>' });
    await flush(); assert.equal(busy(app), 'true'); assert.equal(app.results.textContent, ''); assert.equal(app.timers.size, 1);
    respond(app.requests[1], { html: '<section data-search-response>최신 결과</section>' });
    await flush(); assert.equal(app.results.textContent, '최신 결과'); assert.equal(busy(app), 'false');
  });
}

test('close/reopen invalidates old pending body without interfering with new request', async () => {
  const app = setup(); app.open(); app.submit('이전'); let resolveBody;
  respond(app.requests[0], { body: new Promise((resolve) => { resolveBody = resolve; }) }); await flush();
  app.cancel(); app.open(); app.submit('새검색');
  resolveBody('<section data-search-response>old</section>'); await flush(); assert.equal(busy(app), 'true');
  respond(app.requests[1]); await flush(); assert.equal(app.results.textContent, '결과 2건');
});

test('queued native close event cannot unlock or abort a layer that reopened immediately', async () => {
  const app = setup({ queuedClose: true }); app.open(); app.submit('이전'); app.cancel();
  assert.equal(app.body.style.overflow, 'auto'); assert.equal(app.document.activeElement, app.opener);
  app.open(app.secondOpener); app.submit('최신'); app.dispatchClose();
  assert.equal(app.body.style.overflow, 'hidden'); assert.equal(app.dialog.open, true); assert.equal(busy(app), 'true');
  assert.equal(app.requests[1].options.signal.aborted, false); assert.equal(app.document.activeElement, app.input);
  respond(app.requests[1]); await flush(); assert.equal(app.results.textContent, '결과 2건');
  app.cancel(); assert.equal(app.document.activeElement, app.secondOpener); assert.equal(app.body.style.overflow, 'auto');
});

test('timeout covers response body loading and its late rejection never replaces a new result', async () => {
  const app = setup(); app.open(); app.submit('이전'); let rejectBody;
  respond(app.requests[0], { body: new Promise((resolve, reject) => { rejectBody = reject; }) }); await flush();
  app.advance(10000); assert.equal(app.requests[0].options.signal.aborted, true); assert.equal(busy(app), 'false'); retry(app);
  app.submit('최신'); respond(app.requests[1]); await flush(); const successStatus = app.status.textContent;
  rejectBody(new Error('late aborted body')); await flush();
  assert.equal(app.results.textContent, '결과 2건'); assert.equal(app.status.textContent, successStatus); assert.equal(busy(app), 'false');
});

test('closing ignores a late fetch failure and reopening captures the current overflow', async () => {
  const app = setup(); app.open(); app.submit('숙소'); app.cancel();
  app.requests[0].reject(new Error('aborted after close')); await flush(); assert.equal(app.status.textContent, '');
  app.body.style.overflow = 'scroll'; app.open(); app.cancel(); assert.equal(app.body.style.overflow, 'scroll');
});

for (const href of ['/?s=숙소&paged=2&untrusted=1', '/site/page/2/?s=숙소', '?paged=2&s=숙소']) {
  test(`pagination ${href} fetches page 2 on original action and preserves rendered query/current page URL`, async () => {
    const app = setup(); app.open(); app.submit('숙소');
    respond(app.requests[0], { html: '<section data-search-response><p>첫 페이지</p><nav class="navigation pagination"><a class="page-numbers" href="' + href + '"><span>2</span></a></nav><a href="/product/lisbon/">상세</a></section>' });
    await flush(); const currentURL = app.location.href; app.input.value = '아직 제출하지 않은 입력';
    const pageLink = app.results.querySelector('.page-numbers');
    assert.equal(app.click(pageLink.querySelector('span')).defaultPrevented, true);
    assert.equal(app.requests.length, 2); assert.equal(app.requests[1].url.searchParams.get('paged'), '2');
    assert.equal(app.requests[1].url.searchParams.get('s'), '숙소'); assert.equal(app.requests[1].url.pathname, '/site/');
    assert.deepEqual([...app.requests[1].url.searchParams.keys()].sort(), ['paged', 's']);
    respond(app.requests[1], { html: '<section data-search-response>두 번째 페이지</section>' }); await flush();
    assert.equal(app.results.textContent, '두 번째 페이지'); assert.equal(app.location.href, currentURL);
  });
}

test('detail links retain normal navigation while foreign pagination cannot fetch or navigate', async () => {
  const app = setup(); app.open(); app.submit('숙소');
  respond(app.requests[0], { html: '<section data-search-response><a href="/product/lisbon/">상세</a><nav class="pagination"><a href="https://other.test/?s=숙소&paged=2">2</a></nav></section>' }); await flush();
  const [detail, foreign] = app.results.querySelectorAll('a');
  assert.equal(app.click(detail).defaultPrevented, false); assert.equal(app.requests.length, 1);
  assert.equal(app.click(foreign).defaultPrevented, true); assert.equal(app.requests.length, 1); retry(app);
});

for (const page of ['0', '-1', 'abc', '1.5', '9007199254740992']) {
  test(`invalid pagination ${page} cannot issue a request`, async () => {
    const app = setup(); app.open(); app.submit('숙소');
    respond(app.requests[0], { html: `<section data-search-response><a class="page-numbers" href="/?s=숙소&paged=${page}">다음</a></section>` }); await flush();
    assert.equal(app.click(app.results.querySelector('a')).defaultPrevented, true);
    assert.equal(app.requests.length, 1); retry(app); assert.equal(busy(app), 'false');
  });
}

test('cross-origin form action is rejected without fetching or navigating', () => {
  const app = setup({ action: 'https://other.test/' }); app.open();
  assert.equal(app.submit('숙소').defaultPrevented, true); assert.equal(app.requests.length, 0); retry(app); assert.equal(busy(app), 'false');
});

test('pages without the layer are a safe no-op', () => {
  const app = setup({ missingDialog: true }); assert.equal(app.open().defaultPrevented, false); assert.equal(app.requests.length, 0);
});
