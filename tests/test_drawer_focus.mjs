import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const source = fs.readFileSync(new URL('../wp-content/themes/seniorstay/assets/js/main.js', import.meta.url), 'utf8');

// A small DOM fixture: bubbling, multiple listeners, rendered visibility and
// native Tab defaults matter here. Every test executes the actual theme script.
function setup({ close = true, links = 2, overflow = '' } = {}) {
  const listeners = new Map();
  const timers = new Map();
  let timerId = 0;
  const document = { activeElement: null };
  function listen(target, name, callback) {
    if (!listeners.has(target)) listeners.set(target, {});
    const events = listeners.get(target);
    (events[name] ||= []).push(callback);
  }
  class Element {
    constructor(tag, attrs = {}) {
      this.tagName = tag.toUpperCase();
      this.attrs = { ...attrs };
      this.children = [];
      this.parentElement = null;
      this.style = {};
      this.hidden = false;
      this.disabled = false;
      this.textContent = '';
      const classes = new Set((attrs.class || '').split(' ').filter(Boolean));
      this.classList = {
        add: (name) => classes.add(name), remove: (name) => classes.delete(name),
        contains: (name) => classes.has(name),
      };
    }
    setAttribute(name, value) { this.attrs[name] = String(value); }
    getAttribute(name) { return this.attrs[name] ?? null; }
    hasAttribute(name) { return Object.hasOwn(this.attrs, name); }
    removeAttribute(name) { delete this.attrs[name]; }
    get tabIndex() {
      if (this.hasAttribute('tabindex')) return Number(this.attrs.tabindex);
      return /^(BUTTON|INPUT|SELECT|TEXTAREA|IFRAME)$/.test(this.tagName) ||
        (this.tagName === 'A' && this.hasAttribute('href')) ||
        this.attrs.contenteditable === 'true' ? 0 : -1;
    }
    matches(selector) {
      return selector.split(',').some((part) => {
        part = part.trim();
        if (part === ':disabled') {
          return this.disabled || this.hasAttribute('disabled') ||
            (this.parentElement?.tagName === 'FIELDSET' && this.parentElement.disabled);
        }
        if (part.startsWith('.')) return this.classList.contains(part.slice(1));
        const match = part.match(/^([a-z]+)?(?:\[([\w-]+)(?:="?([^"\]]+)"?)?\])?$/i);
        return !!match && (!match[1] || this.tagName === match[1].toUpperCase()) &&
          (!match[2] || (this.hasAttribute(match[2]) && (!match[3] || this.attrs[match[2]] === match[3])));
      });
    }
    closest(selector) {
      for (let node = this; node; node = node.parentElement) if (node.matches(selector)) return node;
      return null;
    }
    contains(other) { return other === this || this.children.some((child) => child.contains(other)); }
    appendChild(child) { child.parentElement = this; this.children.push(child); return child; }
    querySelectorAll(selector) {
      return this.children.flatMap((child) => [...(child.matches(selector) ? [child] : []), ...child.querySelectorAll(selector)]);
    }
    querySelector(selector) { return this.querySelectorAll(selector)[0] || null; }
    addEventListener(name, callback) { listen(this, name, callback); }
    getClientRects() {
      for (let node = this; node; node = node.parentElement) {
        if (node.hidden || node.hasAttribute('hidden') || node.style.display === 'none' ||
          (node.attrs.id === 'drawer' && !node.classList.contains('open'))) return [];
      }
      return [{}];
    }
    focus() {
      if (!this.matches(':disabled') && this.getClientRects().length &&
        getComputedStyle(this).visibility !== 'hidden') document.activeElement = this;
    }
  }
  function getComputedStyle(element) {
    let visibility = 'visible';
    for (let node = element; node; node = node.parentElement) {
      if (node.style.visibility) { visibility = node.style.visibility; break; }
    }
    return { visibility, display: element.style.display || 'block' };
  }
  const body = new Element('body');
  body.style.overflow = overflow;
  const burger = body.appendChild(new Element('button', { class: 'gnb__burger', 'aria-expanded': 'false' }));
  const logo = body.appendChild(new Element('div', { class: 'gnb__logo' })).appendChild(new Element('a', { href: '/' }));
  const outside = body.appendChild(new Element('a', { href: '/outside' }));
  const drawer = body.appendChild(new Element('div', { id: 'drawer', role: 'dialog', 'aria-modal': 'true' }));
  const dim = drawer.appendChild(new Element('div', { class: 'drawer__dim', 'data-drawer-close': '' }));
  const panel = drawer.appendChild(new Element('div', { class: 'drawer__panel' }));
  const closeButton = close ? panel.appendChild(new Element('button', { class: 'drawer__close', 'data-drawer-close': '' })) : null;
  const items = Array.from({ length: links }, (_, i) => panel.appendChild(new Element('a', { href: `/item-${i}` })));
  Object.assign(document, {
    body, activeElement: burger,
    querySelector: (selector) => body.querySelector(selector),
    querySelectorAll: (selector) => body.querySelectorAll(selector),
    getElementById: (id) => id === 'drawer' ? drawer : null,
    addEventListener: (name, callback) => listen(document, name, callback),
    createElement: (tag) => new Element(tag),
  });
  vm.runInNewContext(source, {
    document, window: { getComputedStyle }, getComputedStyle,
    setTimeout(callback) { const id = ++timerId; timers.set(id, callback); return id; },
    clearTimeout(id) { timers.delete(id); },
  });
  function dispatch(target, type, detail = {}) {
    const event = { target, ...detail, defaultPrevented: false,
      preventDefault() { this.defaultPrevented = true; } };
    for (let node = target; node; node = node.parentElement) {
      for (const callback of listeners.get(node)?.[type] || []) callback(event);
    }
    if (target !== document) for (const callback of listeners.get(document)?.[type] || []) callback(event);
    return event;
  }
  function key(key, shiftKey = false) {
    const event = dispatch(document.activeElement, 'keydown', { key, shiftKey });
    if (key === 'Tab' && !event.defaultPrevented) {
      const order = body.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')
        .filter((el) => el.tabIndex >= 0 && !el.matches(':disabled') && el.getClientRects().length &&
          getComputedStyle(el).visibility === 'visible' && !el.closest('[inert], [aria-hidden="true"]'));
      const index = order.indexOf(document.activeElement);
      order[(index + (shiftKey ? -1 : 1) + order.length) % order.length]?.focus();
    }
    return event;
  }
  return { document, burger, logo, drawer, panel, closeButton, dim, items, outside, timers,
    click: (el) => dispatch(el, 'click'), key,
    add: (tag, attrs, parent = panel) => parent.appendChild(new Element(tag, attrs)),
  };
}

test('opening focuses the close button and updates expanded/scroll state', () => {
  const app = setup();
  app.click(app.burger);
  assert.equal(app.document.activeElement, app.closeButton);
  assert.equal(app.burger.getAttribute('aria-expanded'), 'true');
  assert.equal(app.drawer.classList.contains('open'), true);
  assert.equal(app.document.body.style.overflow, 'hidden');
});

test('opening without a close button focuses the first menu item', () => {
  const app = setup({ close: false });
  app.click(app.burger);
  assert.equal(app.document.activeElement, app.items[0]);
});

test('Tab and Shift+Tab traverse items and wrap inside the drawer', () => {
  const app = setup();
  app.click(app.burger);
  app.key('Tab'); assert.equal(app.document.activeElement, app.items[0]);
  app.key('Tab'); assert.equal(app.document.activeElement, app.items[1]);
  assert.equal(app.key('Tab').defaultPrevented, true);
  assert.equal(app.document.activeElement, app.closeButton);
  assert.equal(app.key('Tab', true).defaultPrevented, true);
  assert.equal(app.document.activeElement, app.items[1]);
  app.key('Tab', true); assert.equal(app.document.activeElement, app.items[0]);
});

test('Tab recovers focus that is outside the open drawer', () => {
  const app = setup();
  app.click(app.burger);
  app.outside.focus();
  app.key('Tab'); assert.equal(app.document.activeElement, app.closeButton);
  app.outside.focus();
  app.key('Tab', true); assert.equal(app.document.activeElement, app.items[1]);
});

for (const method of ['Escape', 'close', 'nested close', 'backdrop', 'burger']) {
  test(`${method} closes the drawer, restores overflow and returns focus to burger`, () => {
    const app = setup({ overflow: 'auto' });
    app.click(app.burger);
    app.items[0].focus();
    if (method === 'Escape') assert.equal(app.key('Escape').defaultPrevented, true);
    else app.click(method === 'close' ? app.closeButton : method === 'nested close' ?
      app.add('span', {}, app.closeButton) : method === 'backdrop' ? app.dim : app.burger);
    assert.equal(app.drawer.classList.contains('open'), false);
    assert.equal(app.burger.getAttribute('aria-expanded'), 'false');
    assert.equal(app.document.body.style.overflow, 'auto');
    assert.equal(app.document.activeElement, app.burger);
  });
}

test('hidden, disabled, negative tabindex and inert elements are excluded', () => {
  const app = setup();
  app.closeButton.disabled = true;
  app.items[0].hidden = true;
  app.add('button', { disabled: '' });
  app.add('input', { type: 'hidden' });
  app.add('a', { href: '/negative', tabindex: '-1' });
  app.add('a', { href: '/hidden' }).style.display = 'none';
  app.add('a', { href: '/invisible' }).style.visibility = 'hidden';
  app.add('a', { href: '/collapsed' }).style.visibility = 'collapse';
  for (const attrs of [{ hidden: '' }, { inert: '' }, { 'aria-hidden': 'true' }]) {
    app.add('a', { href: '/hidden-parent' }, app.add('div', attrs));
  }
  const hiddenParent = app.add('div', {});
  hiddenParent.style.display = 'none';
  app.add('a', { href: '/css-hidden-parent' }, hiddenParent);
  const fieldset = app.add('fieldset', {}); fieldset.disabled = true;
  app.add('button', {}, fieldset);
  app.click(app.burger);
  assert.equal(app.document.activeElement, app.items[1]);
  for (const reverse of [false, true]) {
    assert.equal(app.key('Tab', reverse).defaultPrevented, true);
    assert.equal(app.document.activeElement, app.items[1]);
  }
});

test('focusable items are recalculated when an open menu changes', () => {
  const app = setup();
  app.click(app.burger);
  app.items[1].hidden = true;
  app.items[0].focus();
  app.key('Tab'); assert.equal(app.document.activeElement, app.closeButton);
  const added = app.add('button', {});
  app.key('Tab', true); assert.equal(app.document.activeElement, added);
});

test('empty menu falls back to focusable dialog and traps both Tab directions', () => {
  const app = setup({ close: false, links: 0 });
  app.click(app.burger);
  assert.equal(app.drawer.getAttribute('tabindex'), '-1');
  assert.equal(app.document.activeElement, app.drawer);
  for (const reverse of [false, true]) {
    assert.equal(app.key('Tab', reverse).defaultPrevented, true);
    assert.equal(app.document.activeElement, app.drawer);
  }
  app.key('Escape'); assert.equal(app.document.activeElement, app.burger);
});

test('closed drawer leaves keyboard and scroll state alone; reopening captures current overflow', () => {
  const app = setup({ overflow: 'scroll' });
  app.outside.focus();
  assert.equal(app.key('Escape').defaultPrevented, false);
  assert.equal(app.key('Tab').defaultPrevented, false);
  assert.equal(app.document.body.style.overflow, 'scroll');
  for (const overflow of ['scroll', '', 'clip', 'hidden']) {
    app.document.body.style.overflow = overflow;
    app.click(app.burger); app.key('Escape');
    assert.equal(app.document.body.style.overflow, overflow);
  }
});

test('ordinary drawer clicks do not close; nested Kakao clicks keep the toast and menu focus', () => {
  const app = setup();
  const link = app.add('a', { href: 'https://open.kakao.com/demo', 'data-kakao': '' });
  const icon = app.add('span', {}, link);
  app.click(app.burger);
  app.click(app.panel);
  assert.equal(app.drawer.classList.contains('open'), true);
  link.focus();
  assert.equal(app.click(icon).defaultPrevented, true);
  assert.equal(app.document.activeElement, link);
  assert.equal(app.drawer.classList.contains('open'), true);
  const toast = app.document.body.children.find((el) => el.className === 'demo-toast');
  assert.equal(toast.textContent, '데모 버전에서는 카카오톡 상담을 지원하지 않습니다.');
  assert.equal(toast.getAttribute('role'), 'status');
  app.click(icon); assert.equal(app.timers.size, 1);
  app.key('Tab'); assert.equal(app.document.activeElement, app.closeButton);
  for (const dismiss of app.timers.values()) dismiss();
  assert.equal(toast.hidden, true);
  assert.equal(app.document.activeElement, app.closeButton);
});

for (const method of ['Escape', 'close']) {
  test(`resizing to desktop then ${method} restores focus to the visible home logo`, () => {
    const app = setup();
    app.click(app.burger);
    // The desktop media query hides the trigger after a device rotation.
    app.burger.style.display = 'none';
    if (method === 'Escape') app.key('Escape');
    else app.click(app.closeButton);
    assert.equal(app.document.activeElement, app.logo);
    assert.equal(app.document.body.style.overflow, '');
    assert.equal(app.drawer.classList.contains('open'), false);
  });
}
