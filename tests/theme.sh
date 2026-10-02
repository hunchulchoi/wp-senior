#!/usr/bin/env bash
# seniorstay 테마 정적 검증 — PHP 문법 + ss_* 헬퍼 정의 여부 + CPT 등록.
# 사용법: ./tests/theme.sh
set -uo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

pass=0; fail=0
ok()   { echo "PASS  $1"; pass=$((pass+1)); }
bad()  { echo "FAIL  $1"; fail=$((fail+1)); }

if command -v php >/dev/null 2>&1; then
	PHPLINT=(php -l)
else
	PHPLINT=(docker run --rm -v "$ROOT:/app" -w /app wordpress:cli-php8.3 php -l)
fi

echo "== PHP 문법 (php -l)"
while IFS= read -r f; do
	if "${PHPLINT[@]}" "$f" >/dev/null 2>&1; then ok "php -l $f"; else bad "php -l $f"; fi
done < <(find wp-content/themes/seniorstay -name '*.php')

echo "== ss_*() 호출 ↔ 정의"
grep -rhoP 'ss_[a-z_]+\(' wp-content/ | sort -u > /tmp/ss_calls.$$
grep -rhoP 'function\s+ss_[a-z_]+\s*\(' wp-content/ | grep -oP 'ss_[a-z_]+' | sed 's/$/(/' | sort -u > /tmp/ss_defs.$$
missing="$(comm -23 /tmp/ss_calls.$$ /tmp/ss_defs.$$)"
if [ -z "$missing" ]; then ok "모든 ss_*() 정의됨"; else bad "미정의: $missing"; fi
rm -f /tmp/ss_calls.$$ /tmp/ss_defs.$$

echo "== CPT/taxonomy 등록"
grep -q "register_post_type( *'product'" wp-content/themes/seniorstay/functions.php \
	&& ok "product CPT 등록" || bad "product CPT 미등록"
grep -q "register_taxonomy( *'country'" wp-content/themes/seniorstay/functions.php \
	&& ok "country taxonomy 등록" || bad "country taxonomy 미등록"

echo
echo "결과: ${pass} passed / ${fail} failed"
[ "$fail" -eq 0 ]
