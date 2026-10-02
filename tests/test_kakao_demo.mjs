import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';

const source = fs.readFileSync(new URL('../wp-content/themes/seniorstay/assets/js/main.js', import.meta.url), 'utf8');
const message = '데모 버전에서는 카카오톡 상담을 지원하지 않습니다.';
function setup() {
  const listeners = {}, elements = [], timers = new Map();
  let time = 0, id = 0;
  const document = {
    querySelector() { return null; }, getElementById() { return null; }, querySelectorAll() { return []; },
    addEventListener(name, callback) { listeners[name] = callback; },
    createElement(tag) {
      const attrs = {};
      const el = { tag, attrs, textContent: '', hidden: false,
        setAttribute(key, value) { attrs[key] = value; },
        focus() { assert.fail('Toast must not steal focus'); },
      };
      Object.defineProperty(el, 'innerHTML', { set() { assert.fail('Notice must use textContent'); } });
      return el;
    },
    body: { style: {}, appendChild(el) { elements.push(el); } },
  };
  vm.runInNewContext(source, { document, window: {},
    setTimeout(callback, ms) { const key = ++id; timers.set(key, { at: time + ms, callback }); return key; },
    clearTimeout(key) { timers.delete(key); },
  });
  return { elements, timers,
    click(isKakao = true) {
      let prevented = false;
      // The click target represents a nested span/SVG within the anchor.
      const link = { href: 'https://open.kakao.com/example' };
      listeners.click({ target: { closest(selector) { assert.equal(selector, 'a[data-kakao]'); return isKakao ? link : null; } },
        preventDefault() { prevented = true; } });
      return prevented;
    },
    advance(ms) { time += ms; for (const [key, timer] of timers) if (timer.at <= time) { timers.delete(key); timer.callback(); } },
  };
}

test('nested Kakao target blocks navigation and shows exact accessible notice', () => {
  const app = setup();
  assert.equal(app.click(), true);
  assert.equal(app.elements.length, 1);
  const toast = app.elements[0];
  assert.equal(toast.textContent, message);
  assert.equal(toast.attrs.role, 'status');
  assert.equal(toast.attrs['aria-live'], 'polite');
  assert.equal(toast.attrs['aria-atomic'], 'true');
  assert.equal(toast.hidden, false);
});
test('repeated clicks reuse one notice and restart the full five second dismissal', () => {
  const app = setup();
  app.click(); app.advance(4000); app.click();
  assert.equal(app.elements.length, 1);
  assert.equal(app.timers.size, 1);
  app.advance(1000); assert.equal(app.elements[0].hidden, false);
  app.advance(3999); assert.equal(app.elements[0].hidden, false);
  app.advance(1); assert.equal(app.elements[0].hidden, true);
  app.click(); assert.equal(app.elements[0].hidden, false);
  assert.equal(app.elements[0].textContent, message);
});
test('ordinary links keep their default behavior and create no notice', () => {
  const app = setup();
  assert.equal(app.click(false), false);
  assert.equal(app.elements.length, 0);
  assert.equal(app.timers.size, 0);
});
