#!/usr/bin/env bash
# 배포 산출물 스모크 테스트 — compose.yaml/Dockerfile/.dockerignore/entrypoint 검증.
# 사용법: ./tests/deploy.sh  (프로젝트 루트에서)
set -uo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

pass=0; fail=0
check() { # check <desc> <cmd...>
	local desc="$1"; shift
	if "$@" >/dev/null 2>&1; then
		echo "PASS  $desc"; pass=$((pass+1))
	else
		echo "FAIL  $desc"; fail=$((fail+1))
	fi
}

echo "== 배포 산출물 존재 여부"
check "compose.yaml 존재"              test -f compose.yaml
check "Dockerfile 존재"               test -f Dockerfile
check ".dockerignore 존재"            test -f .dockerignore
check "docker/wordpress/entrypoint.sh 존재" test -f docker/wordpress/entrypoint.sh
check "docker/apache/hardening.conf 존재"   test -f docker/apache/hardening.conf

echo "== Dockerfile"
check "wordpress 베이스 이미지"        grep -q '^FROM wordpress:' Dockerfile
check "entrypoint 등록"               grep -q 'ENTRYPOINT' Dockerfile
check "테마 베이크(COPY)"             grep -q 'wp-content/themes/seniorstay' Dockerfile

echo "== .dockerignore (시크릿 유출 차단)"
check ".env 제외"                     grep -qx '\.env' .dockerignore

echo "== compose.yaml — 필수 변수 강제"
# 필수 변수 없이 렌더링하면 반드시 실패해야 한다
if env -u WORDPRESS_DB_PASSWORD docker compose -f compose.yaml --env-file /dev/null config >/dev/null 2>&1; then
	echo "FAIL  WORDPRESS_DB_PASSWORD 미설정 시 배포 실패"; fail=$((fail+1))
else
	echo "PASS  WORDPRESS_DB_PASSWORD 미설정 시 배포 실패"; pass=$((pass+1))
fi

RENDERED="$(WORDPRESS_DB_PASSWORD=test-pw docker compose -f compose.yaml --env-file /dev/null config 2>/dev/null || true)"

check_cfg() { # check_cfg <desc> <pattern>
	local desc="$1" pat="$2"
	if printf '%s' "$RENDERED" | grep -q "$pat"; then
		echo "PASS  $desc"; pass=$((pass+1))
	else
		echo "FAIL  $desc"; fail=$((fail+1)); fi
}

echo "== compose.yaml — Traefik/Sablier 라벨"
check_cfg "sablier.enable"              'sablier\.enable.*true'
check_cfg "sablier.group=wp-senior"     'sablier\.group.*wp-senior'
check_cfg "traefik Host 룰"             'Host(`wp-senior\.devfor\.link`)'
check_cfg "tls certresolver"            'letsencrypt'
check_cfg "sablier 미들웨어 참조"        'sablier-wp-senior@file'

echo "== compose.yaml — 구조"
check_cfg "git 빌드 컨텍스트"            'dockerfile: Dockerfile'
check_cfg "restart no (sablier 관리)"    'restart: "no"'
check_cfg "외부 mariadb 네트워크"        'mariadb_default'
check_cfg "외부 traefik 네트워크"        'traefik_default'
check_cfg "업로드 영속 볼륨"             'wp-content/uploads'
check_cfg "healthcheck 존재"            'healthcheck:'
check_cfg "wp-cli 운영 서비스"           'wordpress:cli'

echo
echo "결과: ${pass} passed / ${fail} failed"
[ "$fail" -eq 0 ]
